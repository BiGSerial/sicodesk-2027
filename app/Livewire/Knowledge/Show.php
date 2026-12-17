<?php

namespace App\Livewire\Knowledge;

use App\Models\{Article, Ticket};
use App\Services\Knowledge\ArticleService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Show extends Component
{
    #[Locked]
    public Article $article;

    public function mount(Article $article): void
    {
        $this->authorize('view', $article);
    }

    public function rate(bool $helpful, ArticleService $articles): void
    {
        $articles->rate($this->article, auth()->user(), $helpful);
        $this->dispatch('desk-toast', message: 'Obrigado pela resposta!', icon: 'success');
    }

    public function publish(ArticleService $articles): void
    {
        $articles->publish($this->article, auth()->user());
        $this->dispatch('desk-toast', message: 'Artigo publicado.', icon: 'success');
    }

    public function unpublish(ArticleService $articles): void
    {
        $articles->unpublish($this->article, auth()->user());
        $this->dispatch('desk-toast', message: 'Artigo voltou a ser rascunho.', icon: 'success');
    }

    public function render(): View
    {
        $this->authorize('view', $this->article);
        $this->article->load(['category', 'subcategory', 'author', 'reviewer']);

        return view('livewire.knowledge.show', [
            'rating'   => $this->article->feedback()->where('user_id', auth()->id())->value('helpful'),
            'versions' => $this->article->versions()->count(),
            'tickets'  => auth()->user()->isTeam() ? Ticket::visibleTo(auth()->user())->whereHas('articles', fn ($q) => $q->whereKey($this->article->id))->get() : collect(),
        ])->title($this->article->title);
    }
}
