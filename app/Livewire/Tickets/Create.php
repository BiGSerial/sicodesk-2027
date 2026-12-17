<?php

namespace App\Livewire\Tickets;

use App\Enums\Impact;
use App\Livewire\Concerns\CollectsFiles;
use App\Models\{Category, Ticket, Unit};
use App\Services\Knowledge\ArticleService;
use App\Services\Tickets\TicketDesk;
use App\Support\{ErrorRef, SearchTerms};
use Illuminate\Contracts\View\View;
use Illuminate\Validation\{Rule, ValidationException};
use Livewire\Component;

class Create extends Component
{
    use CollectsFiles;

    public string $title = '';

    public string $description = '';

    public string $categoryId = '';

    public string $subcategoryId = '';

    public string $topicId = '';

    public string $impact = '';

    public string $region = '';

    /** @var array<int, string> respostas às perguntas da categoria, pela posição */
    public array $details = [];

    public string $screen = '';

    public string $errorRef = '';

    /**
     * Outros sistemas podem abrir esta tela já preenchida: `titulo`, `categoria`, `sub`, `unidade`, `tela`, `erro`.
     * São só textos: nada aqui identifica a pessoa nem autentica.
     */
    public function mount(): void
    {
        $text         = fn (string $key, int $max) => mb_substr(is_string(request()->query($key)) ? request()->query($key) : '', 0, $max);
        $this->title  = $text('titulo', 160);
        $this->screen = $text('tela', 190);
        $units        = Unit::codes();
        $own          = array_values(array_intersect(auth()->user()->regions, $units));
        $this->region = in_array(mb_strtoupper($text('unidade', 10)), $units, true) ? mb_strtoupper($text('unidade', 10)) : (count($own) === 1 ? $own[0] : (count($units) === 1 ? $units[0] : ''));

        if ($name = $text('categoria', 80)) {
            $category         = Category::roots()->where('active', true)->where('name', $name)->first();
            $this->categoryId = (string) $category?->id;

            if ($category && ($sub = $text('sub', 80))) {
                $this->subcategoryId = (string) $category->children()->where('active', true)->where('name', $sub)->value('id');
            }
        }

        $this->errorRef = $text('erro', 60);
        $this->updatedErrorRef();
    }

    public function pick(string $level, int $id): void
    {
        match ($level) {
            'category' => [$this->categoryId, $this->subcategoryId, $this->topicId] = [$this->categoryId === (string) $id ? '' : (string) $id, '', ''],
            'sub'      => [$this->subcategoryId, $this->topicId]                    = [$this->subcategoryId === (string) $id ? '' : (string) $id, ''],
            'topic'    => $this->topicId                                            = $this->topicId === (string) $id ? '' : (string) $id,
        };

        $this->details = [];
        $this->resetValidation(['categoryId', 'subcategoryId', 'topicId', 'details.*', 'files']);
    }

    public function updatedErrorRef(): void
    {
        $ref = ErrorRef::parse($this->errorRef);

        if ($ref) {
            $this->errorRef = $ref->value;

            if (in_array($ref->region, Unit::codes(), true)) {
                $this->region = $ref->region;
            }
        }
    }

    public function save(TicketDesk $desk): void
    {
        $data = $this->validate([
            'title'       => ['required', 'string', 'min:8', 'max:160'],
            'description' => ['required', 'string', 'min:15', 'max:10000'],
            'categoryId'  => ['required'],
            'impact'      => ['required', Rule::enum(Impact::class)],
            'region'      => ['required', Rule::in(Unit::codes())],
            'details.*'   => ['nullable', 'string', 'max:10000'],
            'screen'      => ['nullable', 'string', 'max:190'],
            'errorRef'    => ['nullable', 'string', 'max:60'],
        ], [
            'title.*'       => 'Resuma o pedido em uma frase (mínimo de 8 letras).',
            'description.*' => 'Conte com um pouco mais de detalhe.',
            'categoryId.*'  => 'Escolha sobre o que é o chamado.',
            'impact.*'      => 'Escolha o quanto isso atrapalha.',
            'region.*'      => 'Escolha a unidade afetada.',
        ]);

        try {
            $ticket = $desk->open(auth()->user(), [
                'title'       => $data['title'], 'description' => $data['description'], 'impact' => $data['impact'], 'region' => $data['region'],
                'category_id' => (int) $this->categoryId, 'subcategory_id' => $this->subcategoryId ?: null, 'topic_id' => $this->topicId ?: null,
                'details'     => $this->details, 'screen' => $data['screen'], 'error_ref' => $data['errorRef'],
            ], $this->files);
        } catch (ValidationException $e) {
            // O serviço fala em category_id; a tela, em categoryId.
            $map = ['category_id' => 'categoryId', 'subcategory_id' => 'subcategoryId', 'topic_id' => 'topicId'];

            throw ValidationException::withMessages(collect($e->errors())->mapWithKeys(fn ($m, $f) => [$map[$f] ?? $f => $m])->all());
        }

        session()->flash('flash', "Chamado {$ticket->code} aberto. Você será avisado a cada passo.");
        $this->redirectRoute('tickets.show', $ticket);
    }

    public function render(ArticleService $articles): View
    {
        $text     = trim($this->title . ' ' . mb_substr($this->description, 0, 300));
        $terms    = SearchTerms::from($text);
        $tree     = Category::tree();
        $category = collect($tree)->firstWhere('id', (int) $this->categoryId);
        $sub      = collect($category['children'] ?? [])->firstWhere('id', (int) $this->subcategoryId);
        $leaf     = Category::with('parent.parent')->find($this->topicId ?: ($this->subcategoryId ?: $this->categoryId));

        return view('livewire.tickets.create', [
            'tree'      => $tree,
            'category'  => $category,
            'sub'       => $sub,
            'leaf'      => $leaf,
            'fields'    => $leaf?->effectiveFields() ?? [],
            'needsFile' => $leaf?->requiresFiles() ?? false,
            'system'    => $leaf?->asksSystem() ?? false,
            'units'     => array_intersect_key(Unit::names(), array_flip(Unit::codes())),
            'ref'       => ErrorRef::parse($this->errorRef),
            'articles'  => $articles->suggest($text, auth()->user()),
            'similar'   => $terms === '' ? collect() : Ticket::visibleTo(auth()->user())->open()
                ->whereFullText(['title', 'description'], $terms)->orderByRaw('MATCH (title, description) AGAINST (?) DESC', [$terms])->limit(3)->get(),
        ])->title('Abrir chamado');
    }
}
