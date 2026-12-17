<?php

namespace App\Services\Knowledge;

use App\Models\{Article, ArticleFeedback, Ticket, TicketResolution, User};
use App\Support\SearchTerms;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{DB, Gate};

final class ArticleService
{
    private const REVIEW_MONTHS = 12;

    /** Sempre rascunho: o texto do chamado pode trazer nomes ou dados, então alguém revisa antes. */
    public function draftFrom(Ticket $ticket, TicketResolution $resolution, User $author): Article
    {
        $article = Article::create([
            'title'          => $ticket->title,
            'category_id'    => $ticket->category_id,
            'subcategory_id' => $ticket->subcategory_id,
            'problem'        => $ticket->description,
            'cause'          => $resolution->cause,
            'solution'       => $resolution->solution,
            'prevention'     => $resolution->prevention,
            'visibility'     => 'team',
            'author_id'      => $author->id,
        ]);
        $article->tickets()->attach($ticket->id);

        return $article;
    }

    /** @param array<string, mixed> $data */
    public function save(?Article $article, User $actor, array $data): Article
    {
        $gate = Gate::forUser($actor);
        $article ? $gate->authorize('update', $article) : $gate->authorize('create', Article::class);

        return DB::transaction(function () use ($article, $actor, $data) {
            if ($article) {
                $article->versions()->create(['user_id' => $actor->id, 'data' => $article->only(Article::CONTENT)]);
                $article->update($data);

                return $article;
            }

            return Article::create($data + ['author_id' => $actor->id]);
        });
    }

    public function publish(Article $article, User $actor): void
    {
        Gate::forUser($actor)->authorize('publish', Article::class);
        $article->update([
            'status'       => 'published',
            'reviewer_id'  => $actor->id,
            'published_at' => $article->published_at ?? now(),
            'review_on'    => now()->addMonths(self::REVIEW_MONTHS),
        ]);
    }

    public function unpublish(Article $article, User $actor): void
    {
        Gate::forUser($actor)->authorize('publish', Article::class);
        $article->update(['status' => 'draft']);
    }

    public function rate(Article $article, User $user, bool $helpful): void
    {
        Gate::forUser($user)->authorize('view', $article);
        ArticleFeedback::updateOrCreate(['article_id' => $article->id, 'user_id' => $user->id], ['helpful' => $helpful]);
    }

    /** Artigos publicados que combinam com o que a pessoa está escrevendo. */
    public function suggest(string $text, User $user, int $limit = 3): Collection
    {
        $terms = SearchTerms::from($text);

        return $terms === ''
            ? collect()
            : Article::visibleTo($user)->where('status', 'published')->matching($terms)->limit($limit)->get();
    }
}
