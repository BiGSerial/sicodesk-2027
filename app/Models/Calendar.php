<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Calendar extends Model
{
    /** Segunda a sexta, 8h–12h e 13h–17h. */
    public const DEFAULT_WEEK = [1 => [['08:00', '12:00'], ['13:00', '17:00']], 2 => [['08:00', '12:00'], ['13:00', '17:00']], 3 => [['08:00', '12:00'], ['13:00', '17:00']], 4 => [['08:00', '12:00'], ['13:00', '17:00']], 5 => [['08:00', '12:00'], ['13:00', '17:00']]];

    protected $fillable = ['region', 'week'];

    protected $casts = ['week' => 'array'];

    public function holidays(): HasMany
    {
        return $this->hasMany(CalendarHoliday::class)->orderBy('date');
    }
}
