<?php

namespace App\Services\Tickets;

use App\Enums\{Impact, TicketStatus};
use App\Models\{Category, Ticket, TicketAttachment, TicketComment, Unit, User};
use App\Services\Sla\SlaClock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Abertura, conversa e evidências. As decisões sobre o chamado ficam em `TicketFlow`. */
final class TicketDesk
{
    public const MAX_FILES = 10;

    /** Regras de upload, iguais em todas as telas. O tipo é conferido pelo conteúdo, não pela extensão. */
    public const FILE_RULES = ['file', 'max:20480', 'mimes:png,jpg,jpeg,gif,webp,pdf,txt,log,csv,xlsx,xls,docx,doc,zip,mp4,webm'];

    public function __construct(private readonly SlaClock $clock, private readonly TicketNotifier $notifier)
    {
    }

    /**
     * @param array{title: string, description: string, category_id: int, subcategory_id?: ?int, topic_id?: ?int, region: string, impact: string, details?: array<int, ?string>, screen?: ?string, error_ref?: ?string} $data
     * @param array<int, UploadedFile>                                                                                                         $files
     */
    public function open(User $requester, array $data, array $files = []): Ticket
    {
        // Qualquer pessoa pode apontar qualquer unidade ativa: quem abre nem sempre é da unidade afetada.
        if (!in_array($data['region'], Unit::codes(), true)) {
            throw ValidationException::withMessages(['region' => 'Escolha a unidade afetada.']);
        }

        [$category, $subcategory, $topic] = self::classification($data['category_id'], $data['subcategory_id'] ?? null, $data['topic_id'] ?? null);
        $details                          = self::details($topic ?? $subcategory ?? $category, $data['details'] ?? [], $files);

        return DB::transaction(function () use ($requester, $data, $files, $category, $subcategory, $topic, $details) {
            $now    = now();
            $leaf   = $topic ?? $subcategory ?? $category;
            $impact = Impact::from($data['impact']);
            $ticket = new Ticket([
                'code'           => $this->nextCode(),
                'region'         => $data['region'],
                'title'          => trim($data['title']),
                'description'    => trim($data['description']),
                'category_id'    => $category->id,
                'subcategory_id' => $subcategory?->id,
                'topic_id'       => $topic?->id,
                'team_id'        => $leaf->effectiveTeamId(),
                'screen'         => $leaf->asksSystem() ? (($data['screen'] ?? null) ?: null) : null,
                'error_ref'      => $leaf->asksSystem() ? (($data['error_ref'] ?? null) ?: null) : null,
                'impact'         => $impact,
                'details'        => $details ?: null,
                'priority'       => $impact->priority(),
                'status'         => TicketStatus::New,
                'requester_id'   => $requester->id,
            ]);

            $this->clock->open($ticket, $now);
            $ticket->save();
            $ticket->periods()->create(['status' => TicketStatus::New, 'running' => false, 'started_at' => $now]);
            $this->event($ticket, $requester, 'opened', 'Chamado aberto');
            $this->attach($ticket, $requester, $files);

            $this->notifier->managers($ticket, $requester, 'Novo chamado para triagem', $ticket->title);

            return $ticket;
        });
    }

    /**
     * Confere a escolha no catálogo: cada nível é filho do anterior e está ativo. A subcategoria é obrigatória quando a
     * categoria tem subcategorias; o sub-tópico é sempre opcional.
     *
     * @return array{0: Category, 1: ?Category, 2: ?Category}
     */
    public static function classification(int|string|null $categoryId, int|string|null $subcategoryId, int|string|null $topicId): array
    {
        $find = fn ($id, ?Category $parent) => $id ? Category::where('active', true)->where('parent_id', $parent?->id)->find($id) : null;

        $category = $find($categoryId, null) ?? throw ValidationException::withMessages(['category_id' => 'Escolha a categoria.']);
        $sub      = $find($subcategoryId, $category);

        if (!$sub && ($subcategoryId || $category->children()->where('active', true)->exists())) {
            throw ValidationException::withMessages(['subcategory_id' => 'Escolha a subcategoria.']);
        }

        $topic = $sub ? $find($topicId, $sub) : null;

        if ($topicId && !$topic) {
            throw ValidationException::withMessages(['topic_id' => 'Este sub-tópico não pertence à subcategoria escolhida.']);
        }

        return [$category, $sub, $topic];
    }

    /**
     * Respostas às perguntas próprias da categoria, na ordem delas. Confere as obrigatórias e o anexo exigido.
     *
     * @param  array<int, ?string>       $answers posição da pergunta => resposta
     * @param  array<int, UploadedFile>  $files
     * @return list<array{label: string, value: string}>
     */
    public static function details(Category $leaf, array $answers, array $files): array
    {
        $errors  = [];
        $details = [];

        foreach ($leaf->effectiveFields() as $i => $field) {
            $value = trim((string) ($answers[$i] ?? ''));

            if ($field['required'] && $value === '') {
                $errors["details.{$i}"] = "Preencha \"{$field['label']}\".";
            } elseif ($field['type'] === 'date' && $value !== '' && strtotime($value) === false) {
                $errors["details.{$i}"] = 'Informe uma data válida.';
            } elseif ($value !== '') {
                $details[] = ['label' => $field['label'], 'value' => mb_substr($value, 0, 10000)];
            }
        }

        if ($leaf->requiresFiles() && $files === []) {
            $errors['files'] = 'Esta categoria pede pelo menos um anexo (por exemplo, o fluxo, a tela ou a planilha).';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $details;
    }

    /** @param array<int, UploadedFile> $files */
    public function comment(Ticket $ticket, User $author, string $body, bool $internal = false, array $files = []): TicketComment
    {
        Gate::forUser($author)->authorize('comment', $ticket);

        if ($internal) {
            Gate::forUser($author)->authorize('viewInternal', $ticket);
        }

        return DB::transaction(function () use ($ticket, $author, $body, $internal, $files) {
            $comment = $ticket->comments()->create(['user_id' => $author->id, 'body' => trim($body), 'internal' => $internal]);
            $this->attach($ticket, $author, $files, $comment);
            $ticket->touch();

            // O e-mail ou aviso nunca leva o texto da nota interna, só a existência dela, e só para a equipe.
            $internal
                ? $this->notifier->team($ticket, $author, 'Nova nota interna', 'Há uma nota interna no chamado.')
                : $this->notifier->everyone($ticket, $author, 'Nova mensagem', Str::limit($comment->body, 140));

            return $comment;
        });
    }

    /** @param array<int, UploadedFile> $files */
    public function attach(Ticket $ticket, User $author, array $files, ?TicketComment $comment = null): void
    {
        foreach ($files as $file) {
            TicketAttachment::create([
                'ticket_id'  => $ticket->id,
                'comment_id' => $comment?->id,
                'user_id'    => $author->id,
                'path'       => $file->store('evidencias/' . $ticket->code, 'local'),
                'name'       => Str::limit(basename($file->getClientOriginalName()), 180, ''),
                'mime'       => $file->getMimeType() ?: 'application/octet-stream',
                'size'       => $file->getSize(),
                'internal'   => $comment?->internal ?? false,
            ]);
        }
    }

    /** @param array<string, mixed> $data */
    public function event(Ticket $ticket, ?User $user, string $type, string $text, ?string $reason = null, array $data = [], bool $internal = false): void
    {
        $ticket->events()->create([
            'user_id'  => $user?->id,
            'type'     => $type,
            'text'     => $text,
            'reason'   => $reason ?: null,
            'data'     => $data ?: null,
            'internal' => $internal,
        ]);
    }

    /** Sequencial por ano. O `UPDATE` trava a linha até o fim da transação: dois chamados nunca pegam o mesmo número. */
    private function nextCode(): string
    {
        $year = now()->year;

        DB::table('ticket_counters')->insertOrIgnore(['year' => $year]);
        DB::table('ticket_counters')->where('year', $year)->increment('last_number');

        return sprintf('SD-%s-%05d', substr((string) $year, 2), DB::table('ticket_counters')->where('year', $year)->value('last_number'));
    }
}
