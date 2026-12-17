<?php

namespace App\Enums;

/** O que o solicitante informa. Vira a prioridade sugerida; a definitiva é do gestor. */
enum Impact: string
{
    case Stopped    = 'stopped';
    case Hard       = 'hard';
    case Workaround = 'workaround';
    case Minor      = 'minor';

    public function label(): string
    {
        return match ($this) {
            self::Stopped    => 'Parou o trabalho',
            self::Hard       => 'Atrapalha muito',
            self::Workaround => 'Dá para contornar',
            self::Minor      => 'É um incômodo ou ideia',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Stopped    => 'Ninguém consegue seguir e não há outro jeito.',
            self::Hard       => 'Uma função importante falha ou o contorno é ruim.',
            self::Workaround => 'Há falha, mas o trabalho continua de outro jeito.',
            self::Minor      => 'Visual, dúvida ou sugestão de melhoria.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Stopped    => 'ri-alarm-warning-line',
            self::Hard       => 'ri-error-warning-line',
            self::Workaround => 'ri-route-line',
            self::Minor      => 'ri-lightbulb-line',
        };
    }

    public function priority(): Priority
    {
        return match ($this) {
            self::Stopped    => Priority::Critical,
            self::Hard       => Priority::High,
            self::Workaround => Priority::Medium,
            self::Minor      => Priority::Low,
        };
    }
}
