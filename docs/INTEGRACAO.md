# Integração: central de identidade e SICODE2

Instruções para quem (pessoa ou agente) for ligar o SICODESK à central de identidade e colocar no SICODE2 os atalhos que abrem o SICODESK. Leia inteiro antes de mexer: as regras de segurança do fim valem para as duas partes.

---

## Parte 1 — Acoplar o SICODESK à central de identidade

### O que já existe (não reescrever)

| Peça | Arquivo | Papel |
|---|---|---|
| Contrato | `app/Identity/IdentityProvider.php` | `redirect`, `identify`, `loggedOutSubject`, `logoutUrl`, `name` |
| Driver OIDC | `app/Identity/OidcProvider.php` | Authorization Code + PKCE (S256), valida assinatura (JWKS, RS256), `iss`, `aud`, `azp`, `exp`, `state` e `nonce`; renova a chave uma vez se o `kid` mudar |
| Vínculo | `app/Identity/IdentityLinker.php` | Liga (`provider`, `subject`) a um usuário do desk em `user_identities` |
| O que a central afirma | `app/Identity/Claims.php` | Nome, e-mail, e-mail verificado, matrícula, empresa, unidades |
| Telas e rotas | `app/Http/Controllers/LoginController.php`, `routes/web.php` | `/entrar`, `/entrar/central`, `/entrar/retorno`, `/entrar/encerrar`, `/sair` |
| Configuração | `config/desk.php` (`identity`) e `.env` | Driver e dados do cliente OIDC |
| Testes | `tests/Feature/IdentityTest.php` | Central simulada: PKCE, adulteração, `state`, pendência, desativado, back-channel, demo |

A central diz **quem é** a pessoa. **O que ela pode fazer** (perfis, equipes, unidades atendidas) é decidido no SICODESK, em *Administração → Usuários*. Não leia perfis da central.

### Passo a passo

1. **Cadastrar o SICODESK como cliente na central** (confidencial):

   | Campo | Valor |
   |---|---|
   | Fluxo | Authorization Code com PKCE S256. Sem implicit, sem password grant |
   | Assinatura do `id_token` | RS256, chaves publicadas em `jwks_uri` |
   | Redirect URI | `{APP_URL}/entrar/retorno` (exato, sem curinga) |
   | Post-logout redirect URI | `{APP_URL}/entrar` |
   | Back-channel logout URI | `{APP_URL}/entrar/encerrar` (com `backchannel_logout_session_required` desligado: o desk usa só o `sub`) |
   | Escopos | `openid profile email` (mais o escopo que a central usar para `regions`, se houver; ver `OIDC_SCOPES`) |

2. **Claims no `id_token`:**

   | Claim | Obrigatório | Uso |
   |---|---|---|
   | `sub` | sim | Identidade estável da pessoa naquela central |
   | `name` | sim | Nome mostrado |
   | `email`, `email_verified` | sim | Vínculo automático só com `email_verified === true` (booleano, não string) |
   | `regions` | recomendado | Códigos das unidades, iguais aos de *Catálogos → Unidades* (ex.: `["SP","ES"]`). Códigos desconhecidos são ignorados |
   | `registration`, `company` | opcional | Matrícula e empresa |

3. **`.env` do servidor:**

   ```
   IDENTITY_DRIVER=oidc
   OIDC_ISSUER=https://endereco-da-central        # exatamente o "issuer" do /.well-known/openid-configuration
   OIDC_CLIENT_ID=sicodesk
   OIDC_CLIENT_SECRET=...                          # só no .env do servidor; nunca no repositório
   OIDC_SCOPES="openid profile email"
   ```

   Depois: `php artisan config:clear` (ou `config:cache`) e `php artisan cache:forget oidc:metadata` e `oidc:keys` se a central mudou.

4. **Primeiro administrador** (antes de abrir para todos, senão ninguém libera os pendentes):

   ```sh
   php artisan desk:administrador "Nome" email-que-a-pessoa-usa-na-central@empresa
   ```

5. **Conferir:**
   - `/entrar` mostra o botão da central (com `IDENTITY_DRIVER=oidc` a lista de pessoas fictícias some).
   - Entrar, sair (`/sair` encerra também na central se ela tiver `end_session_endpoint`) e sair pela central (as sessões do desk caem pelo back-channel).
   - Pessoa com e-mail não verificado ou sem unidade aparece em *Administração → Usuários → Acessos esperando liberação*.
   - `php artisan test --compact tests/Feature/IdentityTest.php` passa.

### Regras de reconhecimento (já implementadas)

- E-mail verificado igual ao de um usuário: vincula sozinho.
- E-mail verificado e novo, com unidade conhecida: cria como **Solicitante**.
- Qualquer outro caso: fica pendente para um administrador.
- A mesma pessoa pode ter identidades em mais de uma central (ex.: SP e ES enquanto forem cadastros separados): todas apontam para o mesmo `users.id`, que nunca muda.

### Trocar de central ou de protocolo

Crie outra implementação de `IdentityProvider` e troque o `singleton` em `app/Providers/AppServiceProvider.php` (hoje ele sempre usa `OidcProvider`; escolha pelo valor de `IDENTITY_DRIVER` se houver mais de um). Telas, usuários e vínculos não mudam. Se o `name()` do novo driver for diferente de `central`, as identidades antigas não casam: o vínculo é refeito pelo e-mail verificado no primeiro acesso.

### O que não fazer

- **Não** reaproveitar o SSO do `sicodesk` antigo (token fixo reutilizável e `redirect_to` aberto).
- **Não** criar login por senha local nem "lembrar de mim": a sessão dura o que a central decidir.
- **Não** aceitar token, e-mail ou id de usuário pela URL para autenticar.
- **Não** ligar `IDENTITY_DRIVER=demo` em produção (o sistema já recusa, mas não conte com isso).
- **Não** desligar a checagem de `nonce`, `state`, `aud`/`azp` ou `iss` para "fazer funcionar": corrija a configuração da central.

---

## Parte 2 — Abrir o SICODESK de dentro do SICODE2

O SICODE2 só **monta um link**. Quem autentica é a central: se a pessoa não estiver logada no desk, ela passa pela central e volta para a mesma tela já preenchida (o desk guarda o endereço pedido e retorna para ele).

### Endereço e parâmetros

`{SICODESK_URL}/chamados/novo?…` aceita, todos opcionais e tratados só como texto:

| Parâmetro | Exemplo | Efeito |
|---|---|---|
| `categoria` | `SICODE` | Nome exato da categoria principal ativa |
| `sub` | `Bug` | Nome exato da subcategoria dentro dela |
| `unidade` | `ES` | Código da unidade afetada |
| `erro` | `DES-307-261210143205-K3XQ` | Código de erro do SICODE2; o desk lê região, causa e momento e preenche a unidade |
| `tela` | `Despacho · Levantamento` | Onde a pessoa estava (até 190 caracteres) |
| `titulo` | `Erro ao exportar Excel` | Resumo inicial (até 160 caracteres) |

Outras telas úteis: `/chamados` (meus chamados) e `/` (início).

### No SICODE2 (branch `develop`)

1. **Configuração** — em `config/services.php`:

   ```php
   'sicodesk' => [
       'url' => env('SICODESK_URL'), // ex.: https://sicodesk.empresa; vazio = atalhos escondidos
   ],
   ```

   E `SICODESK_URL=` no `.env.example`. Sem valor, nenhum atalho aparece.

2. **Montar o link em um lugar só** — um helper, por exemplo `App\Support\Sicodesk::newTicketUrl(array $params = []): ?string`, que:
   - devolve `null` se `config('services.sicodesk.url')` estiver vazio;
   - completa `categoria => 'SICODE'` e `unidade => ErrorCode::regionTag()` quando não vierem;
   - usa `http_build_query` (nunca concatenar texto cru);
   - só aceita as chaves da tabela acima.

3. **Item no menu superior** — em `app/Support/Menu/TopbarNav.php` (padrão em `docs/MenuSuperior.md`), um item com `href`, sem `route`:

   ```php
   ['label' => 'Abrir chamado', 'href' => Sicodesk::newTicketUrl(['tela' => …]), 'icon' => 'ri-customer-service-2-line',
    'visible' => Sicodesk::newTicketUrl() !== null]
   ```

   Inclua frase e apelidos no `ScreenCatalog` (busca Ctrl+K: "chamado", "suporte", "helpdesk", "SICODESK") e o caso em `tests/Feature/TopbarMenuTest.php` (aparece com a URL configurada, some sem ela).

4. **Botão no alerta de erro** — em `resources/js/ops/error-alert.js`, dentro de `build()`, ao lado de "Copiar", um link quando houver URL do desk (passe a URL base para o JS por `<meta name="sicodesk-url" content="…">` no `layouts/app.blade.php`, só quando configurada):

   ```js
   const desk = document.querySelector('meta[name="sicodesk-url"]')?.content;
   const params = new URLSearchParams({ erro: found.id, categoria: 'SICODE', sub: 'Bug', tela: document.title });
   // <a class="ops-swal__desk" href="${escapeHtml(`${desk}/chamados/novo?${params}`)}" target="_blank" rel="noopener noreferrer">Abrir chamado</a>
   ```

   Para erros de regra (número abaixo de 900) o atalho pode ficar discreto ou oculto: a própria mensagem já diz o que fazer.

5. **Conferir no navegador:** com e sem `SICODESK_URL`; logado e deslogado no desk (deve passar pela central e cair no formulário preenchido); largura estreita.

### Regras do link

- **O link nunca autentica.** Não colocar token, sessão, id de usuário, e-mail, nome, matrícula ou CPF na URL.
- Só os parâmetros da tabela. Dados de nota, obra ou cliente não vão na URL: a pessoa descreve no chamado e anexa o que precisar.
- Abrir em nova aba com `rel="noopener noreferrer"`.
- Se o desk mudar de endereço, muda só `SICODESK_URL`.
