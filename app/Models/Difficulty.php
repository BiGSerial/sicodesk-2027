<?php

namespace App\Models;

use App\Models\Concerns\IsCatalog;
use Illuminate\Database\Eloquent\Model;

class Difficulty extends Model
{
    use IsCatalog;

    protected $fillable = ['points'];
}
