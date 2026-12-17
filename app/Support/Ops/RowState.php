<?php

namespace App\Support\Ops;

/** Cor da linha nas listas: mesmos cinco estados do SICODE2, com o sentido de chamados. A legenda lê daqui. */
final class RowState
{
    public const FREE     = 'free';
    public const ASSIGNED = 'assigned';
    public const STACK    = 'stack';
    public const DONE     = 'done';
    public const LATE     = 'late';

    /** @return array<string, array{label: string, tone: string, hint: string}> */
    public static function all(): array
    {
        return [
            self::FREE     => ['label' => 'Novo', 'tone' => 'muted', 'hint' => 'Ainda não passou pela triagem.'],
            self::STACK    => ['label' => 'Sem responsável', 'tone' => 'amber', 'hint' => 'Triado, esperando alguém assumir.'],
            self::ASSIGNED => ['label' => 'Com responsável', 'tone' => 'blue', 'hint' => 'Tem desenvolvedor definido.'],
            self::DONE     => ['label' => 'Entregue', 'tone' => 'green', 'hint' => 'Solução entregue, em validação ou concluída.'],
            self::LATE     => ['label' => 'Vencido', 'tone' => 'red', 'hint' => 'Passou do prazo de triagem ou de solução.'],
        ];
    }
}
