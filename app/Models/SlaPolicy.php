<?php

namespace App\Models;

use App\Enums\{Nature, Priority};
use Illuminate\Database\Eloquent\Model;

class SlaPolicy extends Model
{
    protected $fillable = ['priority', 'triage_minutes', 'fix_minutes', 'support_minutes'];

    protected $casts = ['priority' => Priority::class];

    public static function for(Priority $priority): self
    {
        return static::where('priority', $priority)->firstOrFail();
    }

    public function solutionFor(Nature $nature): int
    {
        return $nature === Nature::Fix ? $this->fix_minutes : $this->support_minutes;
    }
}
