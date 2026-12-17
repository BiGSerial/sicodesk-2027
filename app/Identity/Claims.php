<?php

namespace App\Identity;

/** O que a central afirma sobre a pessoa. Perfil de acesso não vem daqui: quem decide é o desk. */
final readonly class Claims
{
    /** @param array<int, string> $regions */
    public function __construct(
        public string $provider,
        public string $subject,
        public string $name,
        public ?string $email,
        public bool $emailVerified,
        public ?string $registration = null,
        public ?string $company = null,
        public array $regions = [],
    ) {
    }
}
