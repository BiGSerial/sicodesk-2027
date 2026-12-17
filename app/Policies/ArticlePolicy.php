<?php

namespace App\Policies;

use App\Models\{Article, User};

class ArticlePolicy
{
    public function view(User $user, Article $article): bool
    {
        return $user->isTeam() || ($article->isPublished() && $article->visibility === 'all');
    }

    public function create(User $user): bool
    {
        return $user->isTeam();
    }

    /** Publicado só o gestor altera: o texto já passou por revisão. */
    public function update(User $user, Article $article): bool
    {
        return $user->isManager() || (!$article->isPublished() && $article->author_id === $user->id);
    }

    public function publish(User $user): bool
    {
        return $user->isManager();
    }
}
