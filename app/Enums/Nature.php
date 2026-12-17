<?php

namespace App\Enums;

enum Nature: string
{
    case Fix         = 'fix';
    case Support     = 'support';
    case Improvement = 'improvement';
    case Question    = 'question';

    public function label(): string
    {
        return match ($this) {
            self::Fix         => 'Correção',
            self::Support     => 'Sustentação',
            self::Improvement => 'Melhoria',
            self::Question    => 'Dúvida/Apoio',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Fix         => 'red',
            self::Support     => 'teal',
            self::Improvement => 'blue',
            self::Question    => 'muted',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Fix         => '#e32c2c',
            self::Support     => '#0f766e',
            self::Improvement => '#263cc8',
            self::Question    => '#94a3b8',
        };
    }
}
