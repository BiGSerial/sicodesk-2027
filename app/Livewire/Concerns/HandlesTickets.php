<?php

namespace App\Livewire\Concerns;

use App\Enums\{Nature, Priority, Role};
use App\Models\{Article, Category, Difficulty, RejectionReason, RootCause, Team, Ticket, User};
use App\Services\Tickets\TicketFlow;
use App\Support\TicketActions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/** Ações do chamado em modal. A view do componente inclui `livewire.tickets.modals`. */
trait HandlesTickets
{
    #[Locked]
    public ?string $modal = null;

    #[Locked]
    public ?int $modalTicketId = null;

    /** @var array<string, mixed> */
    public array $form = [];

    /** Clique numa ação: roda direto ou abre o formulário. */
    public function act(string $action, int $ticketId): void
    {
        $ticket  = $this->ticketFor($ticketId);
        $actions = TicketActions::for(auth()->user(), $ticket);

        if (!isset($actions[$action])) {
            $this->toast('O chamado mudou e esta ação não vale mais.', 'warning');

            return;
        }

        if ($actions[$action]['modal']) {
            $this->resetValidation();
            $this->modal         = $action;
            $this->modalTicketId = $ticketId;
            $this->form          = $this->formFor($action, $ticket);

            return;
        }

        $flow = app(TicketFlow::class);
        $user = auth()->user();

        $this->attempt(fn () => match ($action) {
            'claim'     => $flow->claim($ticket, $user),
            'start'     => $flow->start($ticket, $user),
            'accept'    => $flow->accept($ticket, $user),
            'release'   => $flow->release($ticket, $user),
            'resume'    => $flow->resume($ticket, $user),
            'moveToTop' => $flow->moveToTop($ticket, $user),
        }, match ($action) {
            'claim'     => "{$ticket->code} é seu. Bom trabalho!",
            'start'     => 'Atendimento iniciado.',
            'accept'    => 'Chamado concluído.',
            'moveToTop' => 'Levado ao topo da fila.',
            default     => 'Chamado retomado.',
        });
    }

    public function closeModal(): void
    {
        $this->reset('modal', 'modalTicketId', 'form');
        $this->resetValidation();
    }

    public function submitModal(): void
    {
        $ticket = $this->ticketFor((int) $this->modalTicketId);
        $flow   = app(TicketFlow::class);
        $user   = auth()->user();
        $data   = $this->validate($this->rulesFor($this->modal), $this->messagesFor())['form'] ?? [];

        $done = $this->attempt(fn () => match ($this->modal) {
            'triage'       => $flow->triage($ticket, $user, Nature::from($data['nature']), Priority::from($data['priority']), Difficulty::findOrFail($data['difficulty_id']), $this->team(), $data['agreed_date'] ?? null, $this->classification()),
            'classify'     => $flow->classify($ticket, $user, $this->classification(), $data['reason']),
            'assign'       => $flow->assign($ticket, $user, $this->team()),
            'unassign'     => $flow->unassign($ticket, $user, $data['reason']),
            'priority'     => $flow->changePriority($ticket, $user, Priority::from($data['priority']), $data['reason']),
            'agreedDate'   => $flow->changeAgreedDate($ticket, $user, $data['agreed_date'], $data['reason']),
            'difficulty'   => $flow->changeDifficulty($ticket, $user, Difficulty::findOrFail($data['difficulty_id']), $data['reason']),
            'hold'         => $flow->hold($ticket, $user, $data['reason'], $data['review_on']),
            'askRequester' => $flow->askRequester($ticket, $user, $data['reason']),
            'resolve'      => $flow->resolve($ticket, $user, [
                'root_cause_id' => $data['root_cause_id'], 'cause' => $data['cause'], 'solution' => $data['solution'],
                'prevention'    => ($data['prevention'] ?? null) ?: null, 'article_id' => ($data['article_id'] ?? null) ?: null,
            ], (bool) ($data['draft'] ?? false)),
            'reopen' => $flow->reopen($ticket, $user, $data['reason'], $data['failed'] === '1'),
            'rework' => $flow->setRework($ticket, $user, (int) $data['count'], $data['reason']),
            'reject' => $flow->reject($ticket, $user, RejectionReason::findOrFail($data['rejection_reason_id']), $data['reason'], $this->original($data['duplicate'] ?? null)),
            'cancel' => $flow->cancel($ticket, $user, $data['reason']),
        }, match ($this->modal) {
            'triage'       => 'Chamado triado.',
            'assign'       => 'Responsável definido.',
            'classify'     => 'Classificação corrigida.',
            'resolve'      => ($data['draft'] ?? false) ? 'Solução entregue. O rascunho do artigo está na base de conhecimento.' : 'Solução entregue ao solicitante.',
            'askRequester' => 'Pergunta enviada. O prazo fica parado até a resposta.',
            'reopen'       => 'Chamado reaberto.',
            'reject'       => 'Chamado rejeitado.',
            'cancel'       => 'Chamado cancelado.',
            default        => 'Alteração salva.',
        });

        if ($done) {
            $this->closeModal();
        }
    }

    /** Dados do modal aberto, só quando há um. @return array<string, mixed> */
    protected function modalData(): array
    {
        if (!$this->modal) {
            return [];
        }

        $ticket = $this->ticketFor((int) $this->modalTicketId);

        return [
            'ticket'       => $ticket,
            'developers'   => in_array($this->modal, ['triage', 'assign'], true) ? $this->developers($ticket) : collect(),
            'tree'         => in_array($this->modal, ['triage', 'classify'], true) ? Category::tree() : [],
            'teams'        => in_array($this->modal, ['triage', 'classify'], true) ? Team::options() : collect(),
            'difficulties' => in_array($this->modal, ['triage', 'difficulty'], true) ? Difficulty::active()->get() : collect(),
            'causes'       => $this->modal === 'resolve' ? RootCause::active()->get() : collect(),
            'articles'     => $this->modal === 'resolve' ? Article::where('status', 'published')->where('category_id', $ticket->category_id)->orderBy('title')->pluck('title', 'id') : collect(),
            'reasons'      => $this->modal === 'reject' ? RejectionReason::active()->get() : collect(),
        ];
    }

    protected function toast(string $message, string $icon = 'success'): void
    {
        $this->dispatch('desk-toast', message: $message, icon: $icon);
    }

    /** Roda a ação. Quem perdeu a corrida (o chamado mudou no meio) recebe aviso em vez de erro. */
    protected function attempt(\Closure $action, string $success): bool
    {
        try {
            $action();
        } catch (AuthorizationException) {
            $this->toast('O chamado mudou e esta ação não vale mais.', 'warning');
            $this->closeModal();

            return false;
        } catch (ValidationException $e) {
            // As regras do serviço usam o nome do campo; a tela usa `form.campo`.
            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($messages, $field) => ["form.{$field}" => $messages])->all());
        }

        $this->toast($success);

        return true;
    }

    private function ticketFor(int $id): Ticket
    {
        return Ticket::visibleTo(auth()->user())->with(['assignees', 'difficulty', 'category', 'subcategory', 'topic', 'team', 'requester'])->findOrFail($id);
    }

    /** Ao trocar um nível do catálogo, os de baixo recomeçam e a equipe volta à sugerida pelo item escolhido. */
    public function updatedForm(mixed $value, string $key): void
    {
        if (!in_array($key, ['category_id', 'subcategory_id', 'topic_id'], true)) {
            return;
        }

        if ($key === 'category_id') {
            $this->form['subcategory_id'] = '';
        }

        if ($key !== 'topic_id') {
            $this->form['topic_id'] = '';
        }

        $leaf                  = Category::find($this->form['topic_id'] ?: ($this->form['subcategory_id'] ?: $this->form['category_id']));
        $this->form['team_id'] = (string) ($leaf?->effectiveTeamId() ?? '');
    }

    /**
     * Atendentes que atendem a unidade, com a carga atual em pontos: ajuda a distribuir sem abrir outra tela.
     * Quem é da equipe do chamado vem primeiro; os outros continuam disponíveis (o gestor decide).
     */
    private function developers(Ticket $ticket): \Illuminate\Support\Collection
    {
        $load   = Ticket::open()->whereNotNull('assignee_id')->toBase()->selectRaw('assignee_id, count(*) as total, sum(points) as points')->groupBy('assignee_id')->get()->keyBy('assignee_id');
        $teamId = (int) (($this->form['team_id'] ?? null) ?: $ticket->team_id);

        return User::withRole(Role::Agent)->inRegion($ticket->region)->orderBy('name')
            ->with(['teams:id,name', 'absences' => fn ($q) => $q->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())])->get()
            ->map(fn (User $user) => [
                'id'     => $user->id,
                'name'   => $user->name,
                'teams'  => $user->teams->pluck('name')->implode(', '),
                'match'  => $teamId === 0 || $user->teams->contains('id', $teamId),
                'total'  => (int) ($load[$user->id]->total ?? 0),
                'points' => (int) ($load[$user->id]->points ?? 0),
                'away'   => $user->absences->first()?->ends_on->format('d/m'),
            ])->sortBy([['match', 'desc'], ['points', 'asc']])->values();
    }

    /** @return array{category_id: mixed, subcategory_id: mixed, topic_id: mixed, team_id: mixed} */
    private function classification(): array
    {
        return ['category_id' => $this->form['category_id'] ?? null, 'subcategory_id' => ($this->form['subcategory_id'] ?? null) ?: null,
            'topic_id'        => ($this->form['topic_id'] ?? null) ?: null, 'team_id' => ($this->form['team_id'] ?? null) ?: null];
    }

    /** @return array<string, string> */
    private function classificationOf(Ticket $ticket): array
    {
        return ['category_id' => (string) $ticket->category_id, 'subcategory_id' => (string) $ticket->subcategory_id, 'topic_id' => (string) $ticket->topic_id, 'team_id' => (string) $ticket->team_id];
    }

    /** Participação por pessoa. Uma pessoa = 100%, sem precisar preencher. @return array<string, int> */
    private function team(): array
    {
        $ids = array_keys(array_filter($this->form['team'] ?? []));

        return count($ids) === 1
            ? [$ids[0] => 100]
            : collect($ids)->mapWithKeys(fn ($id) => [$id => (int) ($this->form['share'][$id] ?? 0)])->all();
    }

    private function original(?string $code): ?Ticket
    {
        if (!$code) {
            return null;
        }

        return Ticket::visibleTo(auth()->user())->firstWhere('code', mb_strtoupper(trim($code)))
            ?? throw ValidationException::withMessages(['duplicate' => 'Chamado não encontrado.']);
    }

    /** @return array<string, mixed> */
    private function formFor(string $action, Ticket $ticket): array
    {
        return match ($action) {
            'triage'   => ['nature' => ($ticket->leafCategory()->effectiveNature() ?? Nature::Fix)->value, 'priority' => $ticket->priority->value, 'difficulty_id' => null, 'agreed_date' => null, 'team' => [], 'share' => []] + $this->classificationOf($ticket),
            'classify' => $this->classificationOf($ticket) + ['reason' => ''],
            'assign'   => [
                'team'  => $ticket->assignees->mapWithKeys(fn ($u) => [$u->id => true])->all(),
                'share' => $ticket->assignees->mapWithKeys(fn ($u) => [$u->id => $u->pivot->share])->all(),
            ],
            'priority'   => ['priority' => $ticket->priority->value, 'reason' => ''],
            'agreedDate' => ['agreed_date' => $ticket->agreed_date?->toDateString(), 'reason' => ''],
            'difficulty' => ['difficulty_id' => $ticket->difficulty_id, 'reason' => ''],
            'hold'       => ['reason' => '', 'review_on' => now()->addWeek()->toDateString()],
            'resolve'    => ['root_cause_id' => '', 'cause' => '', 'solution' => '', 'prevention' => '', 'article_id' => '', 'draft' => false],
            'reopen'     => ['reason' => '', 'failed' => '1'],
            'rework'     => ['count' => $ticket->rework_count, 'reason' => ''],
            'reject'     => ['rejection_reason_id' => '', 'reason' => '', 'duplicate' => ''],
            default      => ['reason' => ''],
        };
    }

    /** @return array<string, array<int, mixed>> */
    private function rulesFor(string $action): array
    {
        $reason     = ['form.reason' => ['required', 'string', 'min:3', 'max:2000']];
        $difficulty = ['form.difficulty_id' => ['required', 'integer', 'exists:difficulties,id']];
        $priority   = ['form.priority' => ['required', \Illuminate\Validation\Rule::enum(Priority::class)]];

        return match ($action) {
            'triage' => $difficulty + $priority + ['form.category_id' => ['required']] + [
                'form.nature'      => ['required', \Illuminate\Validation\Rule::enum(Nature::class)],
                'form.agreed_date' => ['nullable', 'required_if:form.nature,improvement', 'date', 'after_or_equal:today'],
            ],
            'assign'     => ['form.team' => ['required', 'array']],
            'priority'   => $priority + $reason,
            'agreedDate' => ['form.agreed_date' => ['required', 'date', 'after_or_equal:today']] + $reason,
            'difficulty' => $difficulty + $reason,
            'hold'       => ['form.review_on' => ['required', 'date', 'after:today']] + $reason,
            'resolve'    => [
                'form.root_cause_id' => ['required', 'integer', 'exists:root_causes,id'],
                'form.cause'         => ['required', 'string', 'min:5', 'max:5000'],
                'form.solution'      => ['required', 'string', 'min:5', 'max:5000'],
                'form.prevention'    => ['nullable', 'string', 'max:5000'],
                'form.article_id'    => ['nullable', 'integer', 'exists:articles,id'],
                'form.draft'         => ['boolean'],
            ],
            'reopen' => $reason + ['form.failed' => ['required', 'in:0,1']],
            'rework' => ['form.count' => ['required', 'integer', 'min:0', 'max:99']] + $reason,
            'reject' => ['form.rejection_reason_id' => ['required', 'integer', 'exists:rejection_reasons,id'], 'form.duplicate' => ['nullable', 'string', 'max:20']] + $reason,
            default  => $reason,
        };
    }

    /** @return array<string, string> */
    private function messagesFor(): array
    {
        return [
            'form.reason.*'              => 'Escreva uma explicação curta.',
            'form.difficulty_id.*'       => 'Escolha a dificuldade.',
            'form.agreed_date.*'         => 'Informe uma data, de hoje em diante.',
            'form.review_on.*'           => 'Informe uma data futura para revisar.',
            'form.root_cause_id.*'       => 'Escolha a causa raiz.',
            'form.cause.*'               => 'Descreva a causa.',
            'form.solution.*'            => 'Descreva o que foi feito.',
            'form.rejection_reason_id.*' => 'Escolha o motivo.',
            'form.team.*'                => 'Escolha ao menos uma pessoa.',
            'form.category_id.*'         => 'Escolha a categoria.',
        ];
    }
}
