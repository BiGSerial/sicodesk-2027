<?php

namespace Database\Seeders;

use App\Enums\{Nature, TicketStatus};
use App\Models\{Absence, Article, Category, Difficulty, RejectionReason, RootCause, Team, Ticket, User};
use App\Services\Knowledge\ArticleService;
use App\Services\Sla\WorkCalendar;
use App\Services\Tickets\{TicketDesk, TicketFlow};
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\{Carbon, Once};
use Illuminate\Support\Facades\Notification;

/**
 * Pessoas e chamados fictícios dos últimos quatro meses. Tudo passa pelo fluxo real, com o relógio adiantado passo a passo,
 * então prazos, histórico e relatórios são coerentes. Nunca roda em produção nem sobre uma base com chamados.
 */
class DemoSeeder extends Seeder
{
    /** [caminho no catálogo, título, descrição, natureza, causa raiz, causa, solução, respostas às perguntas] */
    private const SUBJECTS = [
        ['SICODE/Bug/Exportação e Excel', 'Exportar Excel da Lista para Pagamento dá erro', 'Ao clicar em Exportar Excel a tela fica carregando e aparece erro inesperado.', 'fix', 'Erro de código', 'A consulta carregava relações que já não existem na nota cancelada.', 'Notas canceladas passaram a ser ignoradas na exportação.'],
        ['SICODE/Bug/Cálculo ou valor errado', 'Total da medição não bate com as linhas', 'A soma do rodapé fica R$ 0,40 acima da soma das linhas.', 'fix', 'Erro de código', 'Arredondamento feito linha a linha e de novo no total.', 'O total passou a somar os valores já arredondados.'],
        ['SICODE/Dados/Correção de dado', 'Filtro de município volta vazio', 'Escolho a região e a lista de municípios aparece sem nenhuma opção.', 'support', 'Dado incorreto', 'Municípios novos foram cadastrados sem a regional.', 'Regionais preenchidas e cadastro passou a exigir o campo.'],
        ['SICODE/Bug/Integração com o SAP', 'Data do SAP não atualiza desde ontem', 'A faixa do topo mostra dados atualizados há mais de um dia.', 'support', 'Integração/SAP', 'A rotina noturna parou por falta de resposta do servidor de origem.', 'Rotina reprocessada e criado aviso quando ela falhar.'],
        ['SICODE/Acessos/Liberar permissão', 'Não consigo aprovar informe parcial', 'O botão Aprovar não aparece para mim, só para meu colega.', 'support', 'Permissão', 'O perfil não tinha a permissão de engenharia.', 'Permissão concedida pelo administrador.'],
        ['SICODE/Bug/Lentidão', 'Relatório de produção muito lento', 'Com período de um mês leva mais de dois minutos para abrir.', 'fix', 'Erro de código', 'Faltava índice na coluna de data usada no filtro.', 'Índice criado; a tela abre em poucos segundos.'],
        ['SICODE/Pedido de desenvolvimento/Mudança em tela existente', 'Mostrar valor do contrato na lista de contratação', 'Hoje preciso abrir cada obra para ver o valor contratado.', 'improvement', 'Regra de negócio', 'A coluna não fazia parte da lista.', 'Coluna de valor adicionada, com total no rodapé.', ['Ver o valor sem abrir cada obra.', 'Coluna "Valor contratado" na Lista de Contratação, com total no rodapé e no Excel.', 'Equipe de contratação', null]],
        ['SICODE/Pedido de desenvolvimento/Tela nova', 'Tela para acompanhar devoluções de material', 'Precisamos registrar e acompanhar as devoluções de material das parceiras.', 'improvement', 'Regra de negócio', 'Não havia registro de devolução no sistema.', 'Tela criada com lista, cadastro e exportação.', ['Saber o que cada parceira devolveu e o que falta.', 'Lista com filtros por parceira e período; cadastro com nota, material, quantidade e foto; exportação para Excel.', 'Almoxarifado', null]],
        ['SICODE/Código de erro', 'Prazo da demanda aparece um dia antes', 'A demanda vence no dia 15 e o sistema mostra dia 14. Apareceu o código DES-412-261103101500-A7BQ.', 'fix', 'Erro de código', 'A data era convertida com fuso diferente do servidor.', 'Conversão corrigida para o fuso de São Paulo.'],
        ['Outros sistemas/Portal da parceira', 'Anexo de foto não sobe pelo celular', 'A parceira tenta enviar fotos da obra e recebe mensagem de arquivo inválido.', 'fix', 'Dependência externa', 'O celular envia fotos em formato que não era aceito.', 'Formato passou a ser aceito e convertido no envio.'],
        ['SICODE/Dados/Carga ou reprocessamento', 'Reprocessar ADS de novembro', 'Algumas ADS de novembro ficaram sem valor depois da carga.', 'support', 'Dado incorreto', 'O arquivo de carga veio com a coluna de valor trocada.', 'Carga refeita com o arquivo corrigido.'],
        ['Acessos e contas/Senha e login', 'Usuário novo não recebe acesso', 'Cadastrei a pessoa e ela diz que a senha provisória não funciona.', 'support', 'Uso/treinamento', 'A senha provisória foi digitada com espaço no fim.', 'Pessoa orientada e acesso confirmado.'],
        ['Acessos e contas/Criar acesso', 'Acesso para o novo analista de medição', 'Entrou um analista novo na equipe de medição.', 'support', 'Uso/treinamento', 'Pedido de acesso de rotina.', 'Acessos criados igual aos do colega indicado.', ['Rafael Exemplo', 'SICODE (medição) e pasta da equipe, igual ao do Marcos.', null]],
        ['SICODE/Dados/Dado duplicado', 'Equipamento duplicado na consulta', 'O mesmo equipamento aparece duas vezes com a mesma nota.', 'fix', 'Dado incorreto', 'Duas cargas no mesmo dia criaram registros iguais.', 'Duplicados removidos e carga passou a conferir antes de gravar.'],
        ['Infraestrutura/Servidores e backup', 'E-mail de reclamação chega atrasado', 'Os avisos de reclamação chegam horas depois da abertura.', 'support', 'Infraestrutura', 'A fila de envio estava parada por falta de espaço em disco.', 'Espaço liberado e monitoramento ativado.'],
        ['Infraestrutura/Computador e periféricos/Impressora', 'Impressora do 2º andar não imprime', 'Os documentos ficam na fila e nada sai.', 'support', 'Equipamento', 'Driver corrompido depois de atualização.', 'Driver reinstalado e fila limpa.'],
        ['Infraestrutura/Rede e internet/VPN', 'VPN cai a cada dez minutos', 'Trabalhando de casa, a VPN desconecta sozinha várias vezes por hora.', 'fix', 'Infraestrutura', 'Tempo de sessão configurado curto demais no concentrador.', 'Tempo ajustado e cliente atualizado.'],
        ['Infraestrutura/Computador e periféricos/Notebook', 'Notebook não liga depois de atualização', 'Atualizou ontem à noite e hoje só mostra tela preta.', 'fix', 'Equipamento', 'Falha na atualização do sistema.', 'Sistema restaurado pela imagem padrão.'],
        ['Dados e relatórios/Relatório ou painel novo', 'Painel de produtividade das parceiras', 'Queremos acompanhar a produção semanal de cada parceira.', 'improvement', 'Regra de negócio', 'Não havia painel com esse recorte.', 'Painel publicado com produção por semana e parceira.', ['Comparar as parceiras e cobrar quem está abaixo.', 'Obras concluídas por semana, por parceira e região; filtro por período.']],
        ['Dados e relatórios/Extração de dados', 'Extração de obras concluídas no trimestre', 'Preciso da lista de obras concluídas para a auditoria.', 'support', 'Uso/treinamento', 'Pedido pontual de dados.', 'Planilha enviada pelo chamado.', ['Julho a setembro, SP e ES, só concluídas']],
        ['Dados e relatórios/Ajuste em relatório', 'Relatório de pagamento sem a coluna de parceira', 'A coluna de parceira sumiu do relatório de pagamento.', 'fix', 'Erro de código', 'A coluna foi removida por engano numa mudança.', 'Coluna devolvida e teste incluído.'],
    ];

    private TicketDesk $desk;

    private TicketFlow $flow;

    public function run(): void
    {
        if (app()->isProduction() || Ticket::exists()) {
            $this->command?->warn('Massa de demonstração ignorada: ambiente de produção ou base já com chamados.');

            return;
        }

        $this->call(CatalogSeeder::class);
        $this->desk = app(TicketDesk::class);
        $this->flow = app(TicketFlow::class);
        mt_srand(2027);

        $end   = CarbonImmutable::now();
        $start = $end->subDays(120)->setTime(8, 0);
        Carbon::setTestNow($start->subWeek());

        $make    = fn (string $name, array $roles, array $regions, string $company = 'EDP (fictícia)') => User::create(['name' => $name, 'email' => str($name)->slug('.') . '@example.com', 'roles' => $roles, 'regions' => $regions, 'company' => $company, 'active' => true]);
        $manager = $make('Gabriela Gestora', ['manager'], ['SP', 'ES']);
        $all     = ['SP', 'ES', 'CORP'];
        $manager = $manager->fill(['regions' => $all]);
        $manager->save();
        $developers = [$make('Davi Desenvolvedor', ['agent'], $all), $make('Elisa Engenheira', ['agent'], $all), $make('Fábio Fullstack', ['agent'], ['ES', 'CORP']),
            $make('Igor Infraestrutura', ['agent'], $all), $make('Bianca Dados', ['agent'], $all)];
        $requesters = [$make('Sônia Solicitante', ['requester'], ['SP']), $make('Samuel Solicitante', ['requester'], ['ES']), $make('Carla Corporativo', ['requester'], ['CORP'])];
        $make('Ana Administradora', ['admin'], $all);
        $teams = Team::pluck('id', 'name');
        $developers[0]->teams()->attach([$teams['Desenvolvimento']]);
        $developers[1]->teams()->attach([$teams['Desenvolvimento'], $teams['Dados e BI']]);
        $developers[2]->teams()->attach([$teams['Desenvolvimento'], $teams['Suporte']]);
        $developers[3]->teams()->attach([$teams['Infraestrutura'], $teams['Suporte']]);
        $developers[4]->teams()->attach([$teams['Dados e BI']]);
        array_walk($developers, fn (User $d) => $d->load('teams'));
        Absence::create(['user_id' => $developers[1]->id, 'starts_on' => $start->addDays(40), 'ends_on' => $start->addDays(59), 'reason' => 'Férias']);

        // O sino começa só com os avisos recentes, não com quatro meses de mensagens.
        $real = Notification::getFacadeRoot();
        Notification::fake();

        $paths        = Category::all()->mapWithKeys(fn (Category $c) => [str_replace(' › ', '/', $c->path()) => $c]);
        $causes       = RootCause::pluck('id', 'name');
        $difficulties = Difficulty::orderBy('points')->get();
        $old          = 84;
        // Os recentes param de propósito em cada situação, para todas as telas terem o que mostrar.
        $stages = ['working', 'new', 'alone', 'waiting', 'queued', 'validation', 'working', 'hold', 'new', 'queued', 'alone', 'done'];

        for ($i = 0; $i < $old + 26; $i++) {
            $recent   = $i >= $old;
            $stage    = $recent ? $stages[($i - $old) % count($stages)] : 'done';
            $openedAt = $recent ? $end->subDays(10)->addMinutes(($i - $old) * 510) : $start->addMinutes((int) ($i / $old * 108 * 1440) + mt_rand(0, 400));

            $requester = $requesters[[0, 0, 0, 1, 1, 1, 2][mt_rand(0, 6)]];
            $region    = mt_rand(1, 8) === 1 ? $all[mt_rand(0, 2)] : $requester->regions[0];
            $calendar  = WorkCalendar::for($region);
            $subject   = self::SUBJECTS[mt_rand(0, count(self::SUBJECTS) - 1)];
            $clock     = $calendar->add($openedAt, 5)->min($end->subMinutes(10));
            $step      = function (int $minutes) use (&$clock, $calendar, $end): bool {
                $next = $calendar->add($clock, $minutes);

                if ($next >= $end) {
                    return false;
                }

                $clock = $next;
                Carbon::setTestNow($clock);
                Once::flush();

                return true;
            };
            Carbon::setTestNow($clock);

            $nature = Nature::from($subject[3]);
            $leaf   = $paths[$subject[0]];
            $chain  = $leaf->lineage()->reverse()->values();
            $ticket = $this->desk->open($requester, ['title' => $subject[1], 'description' => $subject[2], 'region' => $region,
                'category_id'                                => $chain[0]->id, 'subcategory_id' => $chain->get(1)?->id, 'topic_id' => $chain->get(2)?->id, 'details' => $subject[7] ?? [],
                'impact'                                     => $nature === Nature::Improvement ? 'minor' : ['stopped', 'hard', 'hard', 'workaround', 'workaround', 'workaround', 'minor'][mt_rand(0, 6)],
            ], $leaf->requiresFiles() ? [UploadedFile::fake()->create('fluxo-do-pedido.pdf', 24, 'application/pdf')] : []);

            if (($stage === 'new' && $openedAt > $end->subDays(6)) || !$step(mt_rand(20, $recent ? 120 : 420))) {
                continue;
            }

            if (!$recent && mt_rand(1, 14) === 1) {
                $this->flow->reject($ticket, $manager, RejectionReason::firstWhere('name', 'Comportamento esperado'), 'O sistema funciona assim de propósito. A orientação está na tela de ajuda.');

                continue;
            }

            $level = [0, 0, 1, 1, 1, 2, 2, 3][mt_rand(0, 7)];
            $able  = array_values(array_filter($developers, fn ($d) => $d->inRegion($region) && $d->inTeam($ticket->team_id)));
            $dev   = $able[mt_rand(0, count($able) - 1)];
            $pair  = $level >= 2 && mt_rand(1, 4) === 1 ? collect($able)->first(fn ($d) => !$d->is($dev)) : null;
            $alone = $stage === 'alone';
            $this->flow->triage(
                $ticket,
                $manager,
                $nature,
                $ticket->priority,
                $difficulties[$level],
                $alone ? [] : ($pair ? [$dev->id => 60, $pair->id => 40] : [$dev->id => 100]),
                $nature === Nature::Improvement ? $calendar->addDays($clock, 12)->toDateString() : null
            );

            if ($alone || $stage === 'queued' || !$step(mt_rand(10, $recent ? 120 : 600))) {
                continue;
            }

            $this->flow->start($ticket, $dev);

            if (($stage === 'waiting' || mt_rand(1, 4) === 1) && $step(mt_rand(15, 60))) {
                $this->flow->askRequester($ticket, $dev, 'Consegue me passar o número da nota e um print da tela?');

                if ($stage === 'waiting' || !$step(mt_rand(60, $recent ? 120 : 900))) {
                    continue;
                }

                $this->desk->comment($ticket, $requester, 'Nota 300012345. O erro aparece logo depois de clicar no botão.');
                $this->flow->requesterAnswered($ticket, $requester);
            }

            if ($stage === 'hold') {
                $this->flow->hold($ticket, $manager, 'Depende da janela de manutenção do banco.', $end->addDays(5)->toDateString());

                continue;
            }

            if ($stage === 'working') {
                continue;
            }

            $solution = ['root_cause_id' => $causes[$subject[4]], 'cause' => $subject[5], 'solution' => $subject[6], 'prevention' => mt_rand(1, 2) === 1 ? 'Teste automático cobrindo o caso.' : null];

            if (!$step((int) (($recent ? 120 : [90, 260, 800, 1500][$level]) * mt_rand(60, 170) / 100))) {
                continue;
            }

            $this->flow->resolve($ticket, $dev, $solution);

            if ($stage === 'validation') {
                continue;
            }

            if (mt_rand(1, 9) === 1 && $step(mt_rand(60, 600))) {
                $this->flow->reopen($ticket, $requester, 'Testei de novo e ainda acontece em uma das notas.', failed: mt_rand(1, 3) > 1);

                if (!$step(mt_rand(60, 400))) {
                    continue;
                }

                $this->flow->resolve($ticket, $dev, $solution);
            }

            if ($step(mt_rand(30, 1200))) {
                $this->flow->accept($ticket, $requester);
            }
        }

        $this->articles($manager, $developers);
        Notification::swap($real);
        Carbon::setTestNow();
        Once::flush();

        // Marca avisos de prazo antigos como já enviados e deixa alguns avisos de verdade no sino.
        Ticket::late()->toBase()->update(['sla_alert' => 100]);
        $this->command?->info(Ticket::count() . ' chamados, ' . Article::count() . ' artigos e ' . User::count() . ' pessoas de demonstração.');
    }

    /** @param array<int, User> $developers */
    private function articles(User $manager, array $developers): void
    {
        $service = app(ArticleService::class);

        foreach (self::SUBJECTS as $i => $subject) {
            $ticket = Ticket::where('title', $subject[1])->where('status', TicketStatus::Done)->with('resolution')->first();

            if (!$ticket || $i % 2) {
                continue;
            }

            Carbon::setTestNow($ticket->closed_at->addHour());
            $article = $service->draftFrom($ticket, $ticket->resolution, $developers[$i % 3]);

            if ($i !== 4) {
                $article->update(['visibility' => $i % 4 === 0 ? 'all' : 'team']);
                $service->publish($article, $manager);
            }
        }
    }
}
