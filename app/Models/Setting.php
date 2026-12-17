<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Once;

class Setting extends Model
{
    public const DEFAULTS = [
        'auto_close_days' => 5,
        'reopen_days'     => 10,
        'self_assign'     => true,
        'min_sample'      => 5,
        'sla_target'      => 90,
    ];

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'json'];

    protected static function booted(): void
    {
        static::saved(fn () => Once::flush());
    }

    public static function value(string $key): int|bool
    {
        return once(fn () => static::all()->pluck('value', 'key')->all())[$key] ?? self::DEFAULTS[$key];
    }
}
