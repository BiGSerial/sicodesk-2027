<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarHoliday extends Model
{
    public $timestamps = false;

    protected $fillable = ['calendar_id', 'date', 'name'];

    protected $casts = ['date' => 'date'];
}
