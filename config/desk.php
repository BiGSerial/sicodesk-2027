<?php

return [
    // Enviar também por e-mail os avisos que aparecem no sino.
    'mail' => (bool) env('DESK_MAIL', false),

    'identity' => [
        // demo = escolher uma pessoa fictícia (só fora de produção) · oidc = central de identidade
        'driver' => env('IDENTITY_DRIVER', 'oidc'),

        'oidc' => [
            // Endereço da central; a configuração sai de {issuer}/.well-known/openid-configuration
            'issuer'        => env('OIDC_ISSUER'),
            'client_id'     => env('OIDC_CLIENT_ID'),
            'client_secret' => env('OIDC_CLIENT_SECRET'),
            'scopes'        => env('OIDC_SCOPES', 'openid profile email'),
        ],
    ],
];
