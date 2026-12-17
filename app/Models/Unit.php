<?php

namespace App\Models;

use App\Models\Concerns\IsCatalog;
use Illuminate\Database\Eloquent\Model;

/**
 * Unidade afetada pelo chamado. O código (SP, ES, MATRIZ…) é o que fica gravado no chamado, no usuário e no calendário;
 * por isso não muda depois de criado.
 */
class Unit extends Model
{
    use IsCatalog;

    protected $fillable = ['code'];

    protected static function booted(): void
    {
        static::saved(fn () => self::$names = null);
        // Toda unidade nasce com a jornada padrão, para o prazo já contar em horas úteis.
        static::created(fn (self $unit) => Calendar::firstOrCreate(['region' => $unit->code], ['week' => Calendar::DEFAULT_WEEK]));
    }

    /** @var array<string, string>|null */
    private static ?array $names = null;

    /** Todas, inclusive inativas (o histórico continua legível). @return array<string, string> código => nome */
    public static function names(): array
    {
        return self::$names ??= self::orderBy('position')->orderBy('name')->pluck('name', 'code')->all();
    }

    /** Códigos das unidades ativas. @return list<string> */
    public static function codes(): array
    {
        return self::where('active', true)->orderBy('position')->pluck('code')->all();
    }

    public static function nameOf(string $code): string
    {
        return self::names()[$code] ?? $code;
    }
}
