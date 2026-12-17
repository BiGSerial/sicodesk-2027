# SICODESK 2027

Central de chamados do ecossistema SICODE, para qualquer assunto e unidade. Laravel 13, PHP 8.4, Livewire 4, MariaDB. O visual vem da branch `develop` do SICODE2.

O que o sistema faz e por quê: [docs/PLANO.md](docs/PLANO.md).

## Ambiente de testes

Precisa só do Docker.

```sh
bin/teste          # monta e sobe em http://localhost:8095 (pode repetir: não apaga nada)
bin/teste parar    # para e guarda os dados
bin/teste zerar    # apaga os dados de teste e recomeça (pede confirmação)
```

A entrada mostra pessoas fictícias: clique em uma para ver o sistema com o perfil dela. Os chamados são inventados. Depois de mudar o código, rode `bin/teste` de novo.

## Desenvolvimento

```sh
docker compose up -d --wait db
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed && php artisan db:seed --class=DemoSeeder
composer dev
```

O banco é o mesmo do ambiente de testes. Os testes usam outro, `sicodesk_testes`: `php artisan test`. Estilo: `vendor/bin/pint`.

## Ligar na central de identidade

Passo a passo completo (central e atalhos no SICODE2): `docs/INTEGRACAO.md`.

Qualquer central que siga OpenID Connect serve. No `.env`:

```
IDENTITY_DRIVER=oidc
OIDC_ISSUER=https://endereco-da-central
OIDC_CLIENT_ID=sicodesk
OIDC_CLIENT_SECRET=...
```

Cadastre na central:

| Campo | Valor |
|---|---|
| Tipo | Authorization Code com PKCE (S256), tokens em RS256 |
| Retorno | `{APP_URL}/entrar/retorno` |
| Depois de sair | `{APP_URL}/entrar` |
| Aviso de saída (*back-channel logout*) | `{APP_URL}/entrar/encerrar` |

A central precisa enviar `sub`, `name`, `email` e `email_verified`. Também são lidos `regions` (códigos das unidades, ex.: `["SP","ES"]`), `registration` e `company`.

Como a pessoa é reconhecida:

- E-mail verificado igual ao de um usuário: vincula sozinho.
- E-mail verificado e novo, com unidade: cria como **Solicitante**.
- Outro caso: fica em *Administração → Usuários → Acessos esperando liberação*.

Os perfis são definidos aqui, não na central. **Antes de ligar, cadastre o primeiro administrador** com o e-mail que ele usa na central; sem isso ninguém consegue liberar os demais:

```sh
php artisan desk:administrador "Nome" email@empresa.com
```

## Produção

- `APP_ENV=production`, `APP_DEBUG=false` e `IDENTITY_DRIVER=oidc`. A entrada de demonstração não funciona em produção, mesmo se ficar ligada por engano.
- Comece com banco vazio e rode só `php artisan migrate --seed --force` (catálogos). Não use o banco de demonstração.
- Mantenha rodando `php artisan queue:work` (avisos) e `php artisan schedule:work` (alertas de prazo e conclusão automática).
- Faça backup do banco e de `storage/app`, onde ficam as evidências.
- `DESK_MAIL=true` envia também por e-mail os avisos do sino.
