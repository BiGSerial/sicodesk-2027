<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArticleFeedback extends Model
{
    protected $table = 'article_feedback';

    protected $fillable = ['article_id', 'user_id', 'helpful'];

    protected $casts = ['helpful' => 'boolean'];
}
