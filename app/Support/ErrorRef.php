<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Lê o código de erro do SICODE2 (ex.: DES-307-261210143205-K3XQ): região, causa e momento. Formato em docs/ERROS.md de lá. */
final readonly class ErrorRef
{
    private function __construct(public string $value, public string $region, public string $number, public Carbon $at)
    {
    }

    public static function parse(?string $text): ?self
    {
        if (!preg_match('/\bD(SP|ES)-(\d{3})-(\d{12})-([A-Z0-9]{4})\b/i', (string) $text, $m)) {
            return null;
        }

        $at = Carbon::createFromFormat('ymdHis', $m[3]);

        return $at && $at->format('ymdHis') === $m[3] ? new self(strtoupper($m[0]), strtoupper($m[1]), $m[2], $at) : null;
    }

    /** 9xx = falha do sistema; abaixo disso, uma regra barrou a ação de propósito. */
    public function isRule(): bool
    {
        return (int) $this->number < 900;
    }
}
