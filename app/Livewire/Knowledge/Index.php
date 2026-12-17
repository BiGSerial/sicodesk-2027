<?php

namespace App\Livewire\Knowledge;

use App\Models\{Article, Category};
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\{Component, WithPagination};

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'cat', except: '')]
    public string $category = '';

    /** '' = publicados · draft = rascunhos · review = a revisar */
    #[Url(as: 'ver', except: '')]
    public string $show = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $user = auth()->user();
        $term = trim($this->search);
        $like = '%' . addcslashes($term, '%_\\') . '%';

        $articles = Article::visibleTo($user)
            ->where('status', $user->isTeam() && $this->show === 'draft' ? 'draft' : 'published')
            ->when($user->isTeam() && $this->show === 'review', fn ($q) => $q->whereDate('review_on', '<=', today()))
            ->when($this->category !== '', fn ($q) => $q->where('category_id', $this->category))
            // LIKE cobre código e palavra curta, que o índice de texto ignora.
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->whereFullText(['title', 'problem', 'solution'], $term)->orWhere('title', 'like', $like)->orWhere('problem', 'like', $like)->orWhere('solution', 'like', $like))
                ->orderByRaw('MATCH (title, problem, solution) AGAINST (?) DESC', [$term]))
            ->with(['category:id,name,icon', 'subcategory:id,name', 'author:id,name'])
            ->withCount(['tickets', 'feedback as helpful_count' => fn ($q) => $q->where('helpful', true), 'feedback'])
            ->latest('updated_at')->paginate(12);

        return view('livewire.knowledge.index', [
            'articles'   => $articles,
            'categories' => Category::roots()->active()->pluck('name', 'id'),
            'drafts'     => $user->isTeam() ? Article::where('status', 'draft')->count() : 0,
            'review'     => $user->isTeam() ? Article::where('status', 'published')->whereDate('review_on', '<=', today())->count() : 0,
        ])->title('Base de conhecimento');
    }
}
