<?php

namespace App\Livewire\Knowledge;

use App\Models\{Article, Category};
use App\Services\Knowledge\ArticleService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Edit extends Component
{
    #[Locked]
    public ?Article $article = null;

    /** @var array<string, mixed> */
    public array $form = ['title' => '', 'category_id' => '', 'subcategory_id' => '', 'problem' => '', 'cause' => '', 'solution' => '', 'prevention' => '', 'visibility' => 'team'];

    public function mount(?Article $article = null): void
    {
        if ($article?->exists) {
            $this->authorize('update', $article);
            $this->form = $article->only(Article::CONTENT);
        } else {
            $this->article = null;
            $this->authorize('create', Article::class);
        }
    }

    public function save(ArticleService $articles): void
    {
        $data = $this->validate([
            'form.title'          => ['required', 'string', 'min:8', 'max:160'],
            'form.category_id'    => ['required', Rule::exists('categories', 'id')->whereNull('parent_id')],
            'form.subcategory_id' => ['nullable', Rule::exists('categories', 'id')->where('parent_id', (int) ($this->form['category_id'] ?? 0))],
            'form.problem'        => ['required', 'string', 'max:10000'],
            'form.cause'          => ['nullable', 'string', 'max:10000'],
            'form.solution'       => ['required', 'string', 'max:10000'],
            'form.prevention'     => ['nullable', 'string', 'max:10000'],
            'form.visibility'     => ['required', Rule::in(['all', 'team'])],
        ], ['form.title.*' => 'Dê um título com pelo menos 8 letras.', 'form.category_id.*' => 'Escolha a categoria.', 'form.subcategory_id.*' => 'Escolha uma subcategoria desta categoria.', 'form.problem.*' => 'Descreva o problema.', 'form.solution.*' => 'Descreva a solução.'])['form'];

        $data['subcategory_id'] = $data['subcategory_id'] ?: null;
        $article                = $articles->save($this->article, auth()->user(), $data);
        session()->flash('flash', 'Artigo salvo.');
        $this->redirectRoute('knowledge.show', $article);
    }

    public function updatedFormCategoryId(): void
    {
        $this->form['subcategory_id'] = '';
    }

    public function render(): View
    {
        $tree = Category::tree();

        return view('livewire.knowledge.edit', ['tree' => $tree, 'subs' => collect($tree)->firstWhere('id', (int) $this->form['category_id'])['children'] ?? []])->title($this->article ? 'Editar artigo' : 'Novo artigo');
    }
}
