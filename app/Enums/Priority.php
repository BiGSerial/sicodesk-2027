<?php

namespace App\Enums;

enum Priority: string
{
    case Critical = 'critical';
    case High     = 'high';
    case Medium   = 'medium';
    case Low      = 'low';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Crítica',
            self::High     => 'Alta',
            self::Medium   => 'Média',
            self::Low      => 'Baixa',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Critical => 'red',
            self::High     => 'amber',
            self::Medium   => 'blue',
            self::Low      => 'muted',
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Critical => 4,
            self::High     => 3,
            self::Medium   => 2,
            self::Low      => 1,
        };
    }
}
