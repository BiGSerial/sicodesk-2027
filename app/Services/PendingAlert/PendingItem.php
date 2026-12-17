<?php

namespace App\Services\PendingAlert;

/** Uma pendência do aviso diário, pronta para a tela (padrão do aviso de pendências da família SICODE). */
final class PendingItem
{
    /**
     * @param string $kind solve | triage | answer
     * @param int $daysLeft dias úteis até vencer: negativo = vencida, 0 = vence hoje, 1 = no próximo dia útil
     * @param ?string $label texto no lugar do prazo, para o que não tem vencimento (ex.: espera a sua resposta)
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $subject,
        public readonly string $note,
        public readonly string $todo,
        public readonly int $daysLeft,
        public readonly string $url,
        public readonly ?string $label = null,
    ) {
    }

    public function isLate(): bool
    {
        return $this->daysLeft < 0;
    }

    public function when(): string
    {
        $days = abs($this->daysLeft);

        return $this->label ?? match (true) {
            $this->daysLeft === 0 => 'Vence hoje',
            $this->daysLeft === 1 => 'Vence no próximo dia útil',
            $this->daysLeft > 1   => "Vence em {$days} dias úteis",
            $days === 1           => 'Venceu há 1 dia útil',
            default               => "Venceu há {$days} dias úteis",
        };
    }
}
