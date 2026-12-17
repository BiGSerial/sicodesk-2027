<?php

namespace App\Enums;

enum Role: string
{
    case Requester = 'requester';
    case Agent     = 'agent';
    case Manager   = 'manager';
    case Admin     = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Requester => 'Solicitante',
            self::Agent     => 'Atendente',
            self::Manager   => 'Gestor',
            self::Admin     => 'Administrador',
        };
    }
}
