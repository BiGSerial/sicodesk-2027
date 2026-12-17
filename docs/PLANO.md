# SICODESK 2027: plano do sistema

Central de chamados do ecossistema SICODE, para qualquer assunto (SICODE, infraestrutura, dados, acessos, outros sistemas) e qualquer unidade: quem precisa abre e acompanha; o gestor decide o que entra, quem faz e em que ordem; a equipe certa resolve e registra; a solução vira conhecimento e a operação vira indicador.

**Base estudada:** SICODE2, branch `develop` (commit `30d85ad0`, 16/12/2026); `sicodesk` (primeira versão, referência de domínio); `sicode-novo` (modelagem de identidade). Itens marcados com são propostas minhas, não regras existentes.

## 1. Princípios

1. **Independente.** Aplicação, banco e deploy próprios. Se o SICODE2 cair, o desk continua no ar, porque é nessa hora que abrem chamado.
2. **Fácil.** Abrir um chamado pede três coisas: o que aconteceu, onde, e qual o impacto. Classificação técnica é trabalho da triagem.
3. **Dinâmico, não engessado.** Um fluxo curto e fixo, sem editor de workflow, aprovações em cadeia ou campos obrigatórios em excesso. O que muda com o tempo (categorias, causas, prazos, pesos, calendário) é cadastro.
4. **Gerenciável.** O gestor faz tudo da fila: atribui, prioriza, rejeita, pausa.
5. **Justo.** Nenhum número de produtividade aparece sem a dificuldade do trabalho.
6. **Rastreável.** Toda mudança gera histórico com quem, quando, de, para e motivo.

## 2. Perfis

| Perfil | O que faz |
|---|---|
| **Solicitante** | Abre, acompanha, comenta, anexa evidências, responde dúvidas, valida ou reabre os próprios chamados; consulta a base publicada |
| **Atendente** (antes "Desenvolvedor") | Vê a fila e a própria pilha, assume (se permitido), atende, pede informação, registra solução e propõe artigo |
| **Gestor** | Tria, define dificuldade e responsável, prioriza, desprioriza, pausa, rejeita, redistribui; vê os relatórios da equipe; publica artigos |
| **Administrador** | Usuários, perfis, catálogos, prazos, calendário, auditoria |

Uma pessoa pode acumular perfis. O acesso tem também as **unidades** que ela atende ou acompanha (cadastro em *Administração → Catálogos → Unidades*) e, para atendentes, as **equipes** em que está: só assume chamado das suas equipes.

## 3. Ciclo do chamado

```
            ┌──────────► Rejeitado (motivo obrigatório)
            │
Novo ──► Na fila ──► Em atendimento ──► Em validação ──► Concluído
                        ▲      │              │              │
                        │      ▼              │              │
                        │  Aguardando         │              │
                        │  solicitante        │              │
                        └──────┴──── reaberto ┴──────────────┘
```

| Situação | Significado | Relógio do SLA |
|---|---|---|
| Novo | Aguarda triagem | Corre o prazo de **triagem** |
| Na fila | Triado; pode ou não ter responsável | Corre o prazo de **solução** |
| Em atendimento | Atendente trabalhando | Corre |
| Aguardando solicitante | Falta informação de quem abriu | **Pausado** |
| Em espera | Pausado pelo gestor, com motivo e data de revisão | **Pausado**, e o tempo aparece no relatório |
| Em validação | Solução entregue; solicitante confere | Parado |
| Concluído | Validado, ou sem resposta em 5 dias úteis | Encerrado |
| Rejeitado / Cancelado | Rejeitado pelo gestor / cancelado por quem abriu | Encerrado, fora do cumprimento |

- **Priorizar/despriorizar** tem dois níveis: a prioridade (Crítica, Alta, Média, Baixa), que muda o prazo, e a **ordem na fila**, que o gestor arrasta e não muda o prazo. Mudança de prioridade exige motivo e avisa o solicitante.
- **Rejeitar** exige motivo de catálogo (duplicado, fora do escopo, sem informação, comportamento esperado) e texto. Duplicado aponta para o original, e o solicitante passa a acompanhá-lo.
- **Reabrir** vale por 10 dias úteis e pede o que ainda falha. Depois disso, abre-se um novo chamado vinculado.
- Vários chamados do mesmo problema: rejeitam-se os repetidos como **duplicados** do principal, e quem abriu passa a acompanhá-lo e é avisado da solução.
- As transições ficam num único lugar do código (`TicketStatus::allows()`, usado por `TicketFlow`); tela nenhuma muda situação direto.

## 4. Classificação

Três eixos independentes, porque respondem a perguntas diferentes:

1. **Natureza** (o que é): Correção, Sustentação, Melhoria, Dúvida/Apoio.
2. **Sobre o que é** (catálogo em até três níveis: **categoria › subcategoria › sub-tópico**, ex.: SICODE › Bug › Lentidão; Infraestrutura › Rede e internet › VPN). Cada item pode definir a **equipe que executa**, a natureza sugerida, se **exige anexo**, se pede tela e código de erro e **perguntas próprias** (ex.: pedido de desenvolvimento pergunta objetivo e escopo e exige o fluxo anexo). O que não define, herda do nível de cima.
2b. **Unidade afetada**: todo chamado escolhe uma, que pode ser diferente da unidade de quem abre. O prazo segue o calendário dela.
3. **Causa raiz** (por que aconteceu): erro de código, regra de negócio, dado incorreto, integração/SAP, infraestrutura, permissão, uso/treinamento, dependência externa. Preenchida **pelo desenvolvedor ao resolver**, pois na abertura ninguém sabe.

O solicitante informa a classificação, a unidade e o impacto. O gestor confere (pode reclassificar com motivo) e define natureza, prioridade, dificuldade e quem atende.

## 5. SLA

Dois relógios por chamado, **triagem** e **solução**, em horas úteis, por calendário com jornada e feriados (um por região).

Valores iniciais, editáveis em tela:

| Prioridade | Quando usar | Triagem | Correção | Sustentação |
|---|---|---|---|---|
| Crítica | Operação parada, sem contorno | 1 h | 8 h | 8 h |
| Alta | Função importante falha ou contorno ruim | 4 h | 2 dias | 3 dias |
| Média | Falha com contorno | 1 dia | 5 dias | 7 dias |
| Baixa | Incômodo, visual | 2 dias | 10 dias | 15 dias |

- **Melhoria não tem SLA de solução**: tem **data combinada**. Misturar projeto com correção distorce o indicador.
- Pausas são trechos gravados (`ticket_sla_segments`), não um contador. Dá para refazer e explicar qualquer conta.
- Ao mudar a prioridade, o prazo é recalculado desde o início original, e o anterior fica no histórico.
- O chamado guarda **cópia** da regra aplicada: alterar o cadastro não reescreve o passado.
- Avisos em 75% e 100% do prazo, ao responsável e ao gestor.

## 6. Produtividade com justiça

**Dificuldade**, em pontos, definida pelo gestor na triagem:

| Grau | Pontos | Referência |
|---|---|---|
| Simples | 1 | Ajuste pontual, causa conhecida |
| Moderada | 2 | Um módulo, alguma investigação |
| Complexa | 5 | Vários módulos, regra de negócio, dados |
| Muito complexa | 8 | Integração, arquitetura, causa desconhecida |

O desenvolvedor pode pedir revisão, com justificativa. Depois de concluído, a dificuldade fica travada; só o gestor altera, com motivo, e fica auditado.

| Indicador | Cálculo |
|---|---|
| Entrega ponderada | Soma dos pontos concluídos × participação de cada pessoa |
| Ritmo | Pontos ÷ dias úteis **disponíveis** (descontadas férias e ausências) |
| Cumprimento ponderado do SLA | Pontos no prazo ÷ pontos com prazo |
| Tempo de atendimento | Tempo útil em atendimento, comparado à mediana **do mesmo grau** |
| Retrabalho | Pontos reabertos por falha da solução ÷ pontos entregues |
| Conhecimento | Artigos publicados e chamados resolvidos com eles |

Regras que protegem a leitura:

- Trabalho em dupla divide os pontos, e a soma é sempre 100%.
- Reabrir não gera ponto novo. Só conta como retrabalho se a solução falhou; pedido novo, não.
- Espera do solicitante e pausa do gestor não pesam contra o desenvolvedor.
- Menos de 5 chamados no recorte mostra "amostra pequena", sem comparação.
- **Não há nota única nem ranking de pessoas.** Os indicadores aparecem lado a lado. Cada desenvolvedor vê os seus e a média da equipe; só o gestor vê todos.

## 7. Telas

Mesmo visual do SICODE2: fonte Mulish, hero em degradê `#0f172a → #0f766e → #0891b2`, tons semânticos fixos, menu lateral `snav`, topo com busca Ctrl+K, sino e ajuda. Seguem os documentos `PADRAO_LISTAS_OPERACIONAIS`, `PADRAO_DASHBOARDS` e `PADRAO_MENU_LATERAL`.

| Tela | Rota | Padrão | Conteúdo |
|---|---|---|---|
| Início | `/` | Dashboard | Muda pelo perfil: meus chamados, minha pilha ou visão da equipe |
| Abrir chamado | `/chamados/novo` | Passos | 1. categoria em cartões e subcategoria/sub-tópico em chips; 2. unidade; 3. resumo, detalhes, perguntas da categoria e anexos; 4. impacto. Enquanto digita: artigos e chamados parecidos |
| Meus chamados | `/chamados` | Lista operacional | Situação, prazo, "precisa da sua resposta" em destaque |
| Chamado | `/chamados/{codigo}` | Ficha | Conversa, evidências, linha do tempo, prazo e ações do perfil |
| Triagem | `/gestao/triagem` | Lista operacional | Novos; um modal resolve natureza, prioridade, dificuldade e responsável |
| Fila | `/gestao/fila` | Lista de controle (hero índigo) | Todos os abertos, cartões de situação como filtro, arrastar a ordem, ações em massa |
| Minha pilha | `/atendimento` | Lista operacional | "Comigo" e "Livres da minha equipe" |
| Quadro | `/gestao/quadro` | Kanban | Mesma consulta da Fila em colunas por situação |
| Base de conhecimento | `/conhecimento` | Busca + artigo | Busca, categoria, "isto resolveu?" |
| Painel analítico | `/relatorios/painel` | Dashboard | Seção 8 |
| Desempenho da equipe | `/relatorios/equipe` | Dashboard | Seção 6 |
| Administração | `/admin/*` | Listas | Usuários, catálogos, SLA, calendário, ausências, auditoria |

**Cor da linha**, com os cinco estados do `RowState`: branca = novo; âmbar = na fila sem responsável; azul = com responsável; verde = em validação; vermelha = prazo vencido.

**Na conversa**, o comentário é público ou **nota interna** (fundo âmbar, só equipe). O campo começa em público para o solicitante e pede escolha explícita para a equipe, evitando vazamento por engano.

## 8. Painel analítico

- **Cartões:** em aberto, abertos, concluídos e cumprimento do SLA, com a variação contra o período anterior de mesmo tamanho. A meta do SLA se edita em *Prazos e regras*.
- **No prazo semana a semana**, com a linha da meta.
- **Por categoria**, clicável: o clique desce para as subcategorias e depois para os sub-tópicos. **Carga das equipes** (no prazo × vencidos) e **unidade afetada** também filtram ao clicar.
- **Quando os chamados chegam**: mapa de calor por dia da semana e hora.
- **Tabela por equipe**: em aberto, vencidos, chegaram, concluídos, pontos, no prazo e tempo mediano.
- Atualiza sozinho a cada minuto.
- **Entrada × saída** por semana, com o saldo acumulado.
- **Natureza ao longo do tempo:** correção × sustentação × melhoria, em quantidade e em pontos.
- **Categoria (ou subcategoria) × causa raiz** em mapa de calor: mostra onde investir.
- **Causas mais frequentes** e problemas recorrentes.
- **Idade da fila** por prioridade e **tempo por situação**, para achar o gargalo.

Filtros na URL (período, unidade, equipe, categoria, subcategoria, sub-tópico, natureza, prioridade, pessoa). Excel por fila, com a aba `Controle Exportacao`. Tela e Excel leem o mesmo service.

## 9. Base de conhecimento

Ao resolver, o desenvolvedor preenche **causa, solução e como evitar**. Com um clique isso vira **rascunho de artigo**; o gestor revisa e publica.

- Visibilidade: **todos** ou **só equipe técnica**.
- A revisão existe porque o texto do chamado pode trazer nomes, dados de obra ou credenciais: nada é publicado automaticamente.
- O artigo mantém o vínculo com os chamados de origem, tem versões e fica "a revisar" após 12 meses.
- Busca por `FULLTEXT` no banco. Busca semântica só se essa se mostrar insuficiente.

## 10. Login e central de identidade

A central ainda não existe; o desk fica pronto para ela sem depender dela.

- **Contrato:** interface `IdentityProvider`, com o driver `oidc` pronto. Enquanto a central não existe, `IDENTITY_DRIVER=demo` deixa escolher uma pessoa fictícia; o sistema recusa esse modo em produção. Não há senha local.
- **Protocolo:** OpenID Connect, *Authorization Code* com PKCE. É padrão aberto: a central pode ser Keycloak, Laravel Passport com camada OIDC ou outro produto.
- **A central diz quem é a pessoa; o desk decide o que ela pode fazer aqui.** Os perfis ficam no desk.
- **Vínculo de contas:** hoje SP e ES são bancos separados, e a mesma pessoa pode ter um UUID em cada um. `user_identities` guarda (`provider`, `subject`) e liga várias identidades a um usuário. O `users.id` do desk nunca muda.
- **Primeiro acesso:** vincula sozinho só se a central afirmar que o e-mail é verificado; senão, um administrador confirma.
- **Pedido à central:** claims `sub`, `name`, `email`, `email_verified`, `registration`, `regions`, `company`; aviso de desligamento para encerrar sessões.

O SSO do `sicodesk` antigo **não será reaproveitado**: autentica com um token fixo do usuário, reutilizável, e redireciona para qualquer endereço recebido em `redirect_to`.

**Integração com o SICODE2 (fase 6):** botão "Abrir chamado" no topo e no alerta de erro, levando tela e código de erro. Os códigos da `develop` (`DES-307-261210143205-K3XQ`) já dizem região, causa e momento, e o desk lê isso e preenche o formulário. O link só preenche campos; nunca autentica.

## 11. Arquitetura

| Item | Escolha | Motivo |
|---|---|---|
| Backend | Laravel 13, PHP 8.4, Livewire 4 | Decidido; 8.4 é também a versão do servidor do SICODE2 |
| Visual | Bootstrap 5 + SCSS e `<x-ops.*>` trazidos da `develop` | Mesma aparência sem redesenhar |
| Gráficos | Chart.js, no contrato do SICODE2 | Reaproveita o padrão |
| Banco | MySQL/MariaDB próprio | Mesma tecnologia já operada |
| Filas e avisos | Driver `database`; sino e e-mail | Sem infraestrutura nova |
| Testes | Pest | Padrão do SICODE2 |

**Uma instalação para SP e ES [confirmar]**, com a região como campo do chamado. O SICODE2 separa por deployment, mas aqui a equipe e a fila são uma só.

```
app/
  Enums/               TicketStatus, Nature, Priority, Impact, Role
  Identity/            IdentityProvider, OidcProvider, IdentityLinker
  Livewire/            telas: só estado e orquestração
  Policies/            autorização
  Services/            Tickets/ (TicketDesk e TicketFlow), Sla/, Reports/, Knowledge/
  Support/             Menu/DeskNav, Ops/ (RowState, Deadline, Tone)
```

Cada ação valida permissão e transição, grava e registra o evento na mesma transação. Telas e futuras APIs usam a mesma classe.

**Cuidado na reutilização:** a `develop` usa Livewire 2. O SCSS e a maior parte do Blade servem; `WithListFilters`, eventos de JS e `wire:model.debounce` precisam de adaptação ao Livewire 4.

### Dados

| Grupo | Tabelas |
|---|---|
| Pessoas | `users` (perfis e regiões em JSON), `user_identities`, `absences` |
| Chamado | `tickets`, `ticket_assignees` (participação), `ticket_comments`, `ticket_attachments`, `ticket_events`, `ticket_watchers`, `ticket_resolutions` |
| SLA | `sla_policies`, `ticket_periods` (tempo útil em cada situação), `calendars`, `calendar_holidays` |
| Catálogo | `modules`, `root_causes`, `rejection_reasons`, `difficulties` |
| Conhecimento | `articles`, `article_versions`, `article_ticket`, `article_feedback` |
| Sistema | `settings`, `audits`, `notifications` |

- Código legível e sequencial por ano: `SD-27-00042`, gerado com trava no banco.
- `ticket_events` só recebe inserção. É a fonte da linha do tempo e dos relatórios.

### Segurança

- Evidências em disco privado, baixadas por rota que confere a policy; tipo real e tamanho validados no servidor.
- Nota interna é filtrada na **consulta**, não só na tela, e nunca entra em e-mail ao solicitante.
- Segredos só no `.env`.

## 12. Entregas

| Fase | Entrega | Pronta quando |
|---|---|---|
| **0. Fundação** | Projeto, visual do SICODE2, menu, entrada de demonstração com o contrato de identidade, perfis, testes | Cada perfil entra e vê o seu menu |
| **1. Chamado** | Abrir, acompanhar, conversar, anexar, histórico, avisos | Um solicitante abre e acompanha sem ajuda |
| **2. Gestão** | Triagem, fila, prioridade, rejeição, pilha, quadro, validação e reabertura | O ciclo completo roda no sistema |
| **3. SLA** | Calendários, regras, pausas, alertas | Prazos conferem com casos calculados à mão |
| **4. Conhecimento** | Solução estruturada, artigos, sugestão na abertura | Um chamado resolvido vira artigo publicado |
| **5. Indicadores** | Painel gerencial, desempenho ponderado, Excel | Tela e Excel batem com a base |
| **6. Ecossistema** | Driver OIDC, botão no SICODE2, tutoriais | Login único de SP e ES |

As fases 0 a 2 já permitem uso real. Os eventos são gravados desde a fase 1, então os indicadores da fase 5 nascem com histórico. O driver OIDC pode ser testado com um provedor de teste; a ativação depende da central.

**Fora do escopo por ora:** editor de workflow, aplicativo móvel, chat em tempo real, integração com GitHub, IA na triagem.

## 13. Decisões tomadas

1. **Uma instalação para todas as unidades**, com a unidade afetada em cada chamado e as unidades de cada pessoa.
2. **Só usuários internos** abrem chamado nesta versão; empreiteiras ficam de fora.
3. **Atendente pode assumir** chamado já triado, sem responsável e da sua equipe. Desliga em *Prazos e regras*.
4. **Prazos e pontos** das seções 5 e 6 são o ponto de partida e se editam na administração.

## 14. Situação em 16/12/2026

Fases 0 a 5 prontas no ambiente de testes (`bin/teste`). Da fase 6, o driver OIDC está pronto e testado com uma central simulada.

Em 17/12/2026: catálogo genérico em três níveis com equipes e unidades, abertura em passos, painel analítico interativo, **tutoriais obrigatórios** no padrão da família SICODE (`App\Support\Tours\TourRegistry`, botão "?" no topo, simulações em `resources/views/tours`, busca Ctrl+K também acha tutoriais; `php artisan tours:reset <email>` faz reaparecer) e **aviso diário de pendências** (prazo de solução para atendentes, de triagem para gestores e respostas esperadas para solicitantes).

Faltam: ligar na central real e o botão "Abrir chamado" dentro do SICODE2.
