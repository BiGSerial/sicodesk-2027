<?php

namespace App\Enums;

/** Situações e transições do chamado. Nenhuma tela muda situação fora de `allows()`. */
enum TicketStatus: string
{
    case New        = 'new';
    case Queued     = 'queued';
    case InProgress = 'in_progress';
    case Waiting    = 'waiting';
    case OnHold     = 'on_hold';
    case Validation = 'validation';
    case Done       = 'done';
    case Rejected   = 'rejected';
    case Canceled   = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::New        => 'Novo',
            self::Queued     => 'Na fila',
            self::InProgress => 'Em atendimento',
            self::Waiting    => 'Aguardando solicitante',
            self::OnHold     => 'Em espera',
            self::Validation => 'Em validação',
            self::Done       => 'Concluído',
            self::Rejected   => 'Rejeitado',
            self::Canceled   => 'Cancelado',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New                    => 'teal',
            self::Queued                 => 'amber',
            self::InProgress             => 'blue',
            self::Waiting                => 'amber',
            self::Validation, self::Done => 'green',
            self::Rejected               => 'red',
            default                      => 'muted',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New        => 'ri-inbox-archive-line',
            self::Queued     => 'ri-stack-line',
            self::InProgress => 'ri-tools-line',
            self::Waiting    => 'ri-question-answer-line',
            self::OnHold     => 'ri-pause-circle-line',
            self::Validation => 'ri-user-search-line',
            self::Done       => 'ri-check-double-line',
            self::Rejected   => 'ri-close-circle-line',
            self::Canceled   => 'ri-forbid-line',
        };
    }

    /** O prazo de solução corre nesta situação? */
    public function running(): bool
    {
        return in_array($this, [self::Queued, self::InProgress], true);
    }

    public function isOpen(): bool
    {
        return !in_array($this, [self::Done, self::Rejected, self::Canceled], true);
    }

    public function allows(self $to): bool
    {
        return in_array($to, match ($this) {
            self::New        => [self::Queued, self::Waiting, self::Rejected, self::Canceled],
            self::Queued     => [self::InProgress, self::Waiting, self::OnHold, self::Rejected, self::Canceled],
            self::InProgress => [self::Queued, self::Waiting, self::OnHold, self::Validation, self::Rejected, self::Canceled],
            self::Waiting    => [self::New, self::Queued, self::InProgress, self::OnHold, self::Rejected, self::Canceled],
            self::OnHold     => [self::Queued, self::InProgress, self::Rejected, self::Canceled],
            self::Validation => [self::Done, self::InProgress, self::Queued],
            self::Done       => [self::InProgress, self::Queued],
            default          => [],
        }, true);
    }

    /** @return array<int, self> */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->isOpen()));
    }
}
