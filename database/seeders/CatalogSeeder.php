<?php

namespace Database\Seeders;

use App\Enums\Priority;
use App\Models\{Calendar, Category, Difficulty, RejectionReason, RootCause, SlaPolicy, Team, Unit};
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** Pode rodar de novo: só cria o que falta, nunca desfaz ajuste feito nas telas. */
class CatalogSeeder extends Seeder
{
    /** Equipes iniciais: nome => [ícone, tom, explicação]. */
    private const TEAMS = [
        'Desenvolvimento' => ['ri-code-s-slash-line', 'blue', 'Correções e melhorias nos sistemas'],
        'Infraestrutura'  => ['ri-server-line', 'amber', 'Computadores, rede, servidores e e-mail'],
        'Dados e BI'      => ['ri-bar-chart-2-line', 'teal', 'Relatórios, painéis, cargas e extrações'],
        'Suporte'         => ['ri-customer-service-2-line', 'green', 'Acessos, contas e primeiro atendimento'],
    ];

    /**
     * Catálogo inicial: categoria => [ícone, equipe, opções, subcategorias]. Subcategoria => [opções, sub-tópicos].
     * Opções: hint, nature, system (pede tela e erro), files (exige anexo), fields (perguntas).
     */
    public static function catalogTree(): array
    {
        $scope = ['fields' => [
            ['label' => 'Objetivo', 'type' => 'textarea', 'required' => true, 'hint' => 'Que problema isso resolve e para quem.'],
            ['label' => 'Escopo', 'type' => 'textarea', 'required' => true, 'hint' => 'O que entra e o que não entra. Telas, regras, campos.'],
            ['label' => 'Quem vai usar', 'type' => 'text', 'required' => false, 'hint' => null],
            ['label' => 'Data desejada', 'type' => 'date', 'required' => false, 'hint' => 'Só se houver um motivo para a data.'],
        ], 'files' => true, 'nature' => 'improvement', 'hint' => 'Anexe o fluxo, um desenho da tela ou a planilha de exemplo.'];

        return [
            'SICODE' => ['ri-apps-2-line', 'Desenvolvimento', ['hint' => 'Erros, dados, acessos e pedidos no SICODE', 'system' => true, 'nature' => 'fix'], [
                'Bug'                       => [['hint' => 'Algo que funcionava e parou, ou faz diferente do esperado'], ['Tela não abre', 'Cálculo ou valor errado', 'Exportação e Excel', 'Lentidão', 'Integração com o SAP']],
                'Código de erro'            => [['hint' => 'Apareceu uma mensagem com código, como DES-307-…'], []],
                'Dados'                     => [['nature' => 'support', 'hint' => 'Corrigir, carregar ou reprocessar informação'], ['Correção de dado', 'Carga ou reprocessamento', 'Dado duplicado']],
                'Acessos'                   => [['nature' => 'support', 'hint' => 'Perfil, permissão ou login no SICODE'], ['Liberar permissão', 'Não consigo entrar', 'Novo usuário']],
                'Pedido de desenvolvimento' => [$scope, ['Tela nova', 'Mudança em tela existente', 'Relatório ou exportação', 'Regra de negócio']],
                'Dúvida de uso'             => [['nature' => 'question', 'system' => false, 'hint' => 'Como fazer algo no sistema'], []],
            ]],
            'Infraestrutura' => ['ri-server-line', 'Infraestrutura', ['hint' => 'Computador, rede, e-mail e servidores', 'nature' => 'support'], [
                'Computador e periféricos' => [[], ['Notebook', 'Impressora', 'Monitor, teclado ou mouse']],
                'Rede e internet'          => [[], ['Wi-Fi', 'VPN', 'Sem acesso a um site']],
                'E-mail e Office'          => [[], []],
                'Servidores e backup'      => [['hint' => 'Espaço, lentidão, restauração de arquivo'], []],
            ]],
            'Dados e relatórios' => ['ri-bar-chart-2-line', 'Dados e BI', ['hint' => 'Relatórios, painéis e extrações', 'nature' => 'support'], [
                'Relatório ou painel novo' => [['nature' => 'improvement', 'files' => true, 'hint' => 'Anexe um exemplo do que espera ver.', 'fields' => [
                    ['label' => 'Objetivo', 'type' => 'textarea', 'required' => true, 'hint' => 'Que decisão o relatório ajuda a tomar.'],
                    ['label' => 'Indicadores e filtros', 'type' => 'textarea', 'required' => true, 'hint' => 'Números, períodos e recortes que precisa.'],
                ]], []],
                'Ajuste em relatório' => [[], []],
                'Extração de dados'   => [['fields' => [['label' => 'Período e filtros', 'type' => 'text', 'required' => true, 'hint' => 'Ex.: jan a mar, só ES, só obras concluídas']]], []],
            ]],
            'Acessos e contas' => ['ri-key-2-line', 'Suporte', ['hint' => 'Criar, liberar ou bloquear acessos', 'nature' => 'support'], [
                'Criar acesso' => [['fields' => [
                    ['label' => 'Nome completo da pessoa', 'type' => 'text', 'required' => true, 'hint' => null],
                    ['label' => 'Sistemas e perfis', 'type' => 'textarea', 'required' => true, 'hint' => 'Igual ao de algum colega? Diga quem.'],
                    ['label' => 'Início', 'type' => 'date', 'required' => false, 'hint' => null],
                ]], []],
                'Bloquear acesso' => [['fields' => [['label' => 'Nome completo da pessoa', 'type' => 'text', 'required' => true, 'hint' => null]]], []],
                'Senha e login'   => [[], []],
            ]],
            'Outros sistemas' => ['ri-window-line', 'Suporte', ['hint' => 'SAP, portais e programas de terceiros', 'system' => true], [
                'SAP'                => [[], []],
                'Portal da parceira' => [[], []],
                'Outro'              => [['hint' => 'Não está na lista'], []],
            ]],
        ];
    }

    public function run(): void
    {
        foreach ([['SP', 'São Paulo'], ['ES', 'Espírito Santo'], ['CORP', 'Corporativo']] as $i => [$code, $name]) {
            Unit::firstOrCreate(['code' => $code], ['name' => $name, 'position' => $i, 'active' => true]);
        }

        $position = 0;

        foreach (self::TEAMS as $name => [$icon, $tone, $hint]) {
            Team::firstOrCreate(['name' => $name], ['icon' => $icon, 'tone' => $tone, 'hint' => $hint, 'position' => $position++, 'active' => true]);
        }

        // Só monta o catálogo numa base vazia: depois disso ele é do administrador.
        if (!Category::exists()) {
            $teams = Team::pluck('id', 'name');
            $make  = fn (string $name, ?int $parent, array $o, int $pos, ?string $icon = null, ?string $team = null) => Category::create([
                'name' => $name, 'parent_id' => $parent, 'position' => $pos, 'active' => true, 'icon' => $icon, 'team_id' => $team ? $teams[$team] : null,
                'hint' => $o['hint'] ?? null, 'nature' => $o['nature'] ?? null, 'asks_system' => $o['system'] ?? null, 'requires_files' => $o['files'] ?? null, 'fields' => $o['fields'] ?? null,
            ]);
            $p = 0;

            foreach (self::catalogTree() as $name => [$icon, $team, $options, $subs]) {
                $root = $make($name, null, $options, $p++, $icon, $team);
                $q    = 0;

                foreach ($subs as $subName => [$subOptions, $topics]) {
                    $sub = $make($subName, $root->id, $subOptions, $q++);

                    foreach ($topics as $r => $topic) {
                        $make($topic, $sub->id, [], $r);
                    }
                }
            }
        }

        $this->catalog(RootCause::class, [
            'Erro de código'      => 'O sistema fazia diferente do que deveria',
            'Regra de negócio'    => 'A regra mudou ou estava mal definida',
            'Dado incorreto'      => 'Cadastro ou carga com informação errada',
            'Integração/SAP'      => 'Falha ou atraso na troca com outro sistema',
            'Infraestrutura'      => 'Servidor, rede, fila ou banco',
            'Equipamento'         => 'Defeito ou desgaste de computador e periféricos',
            'Permissão'           => 'Acesso faltando ou sobrando',
            'Uso/treinamento'     => 'O sistema estava certo; faltou orientação',
            'Dependência externa' => 'Biblioteca, navegador ou fornecedor',
        ]);

        $this->catalog(RejectionReason::class, [
            'Duplicado'              => 'Já existe outro chamado do mesmo assunto',
            'Fora do escopo'         => 'Não é atendido por nenhuma equipe daqui',
            'Sem informação'         => 'Não deu para entender ou reproduzir',
            'Comportamento esperado' => 'O sistema funciona assim de propósito',
        ]);

        foreach ([
            ['Simples', 1, 'Ajuste pontual, causa conhecida'],
            ['Moderada', 2, 'Um módulo, alguma investigação'],
            ['Complexa', 5, 'Vários módulos, regra de negócio ou dados'],
            ['Muito complexa', 8, 'Integração, arquitetura ou causa desconhecida'],
        ] as $i => [$name, $points, $hint]) {
            Difficulty::firstOrCreate(['name' => $name], ['points' => $points, 'hint' => $hint, 'position' => $i, 'active' => true]);
        }

        $day = 480;

        foreach ([
            [Priority::Critical, 60, $day, $day],
            [Priority::High, 240, 2 * $day, 3 * $day],
            [Priority::Medium, $day, 5 * $day, 7 * $day],
            [Priority::Low, 2 * $day, 10 * $day, 15 * $day],
        ] as [$priority, $triage, $fix, $support]) {
            SlaPolicy::firstOrCreate(['priority' => $priority], ['triage_minutes' => $triage, 'fix_minutes' => $fix, 'support_minutes' => $support]);
        }

        foreach (Unit::codes() as $region) {
            $calendar = Calendar::firstOrCreate(['region' => $region], ['week' => Calendar::DEFAULT_WEEK]);

            if (!$calendar->holidays()->exists()) {
                $holidays = [];

                foreach (range(2026, 2028) as $year) {
                    $holidays += $this->nationalHolidays($year);
                }

                foreach ($holidays as $date => $name) {
                    $calendar->holidays()->create(['date' => $date, 'name' => $name]);
                }
            }
        }
    }

    /** @param array<string, ?string> $items */
    private function catalog(string $model, array $items): void
    {
        $position = 0;

        foreach ($items as $name => $hint) {
            $model::firstOrCreate(['name' => $name], ['hint' => $hint, 'position' => $position++, 'active' => true]);
        }
    }

    /** Só os nacionais; os estaduais e municipais são cadastrados na tela. @return array<string, string> */
    private function nationalHolidays(int $year): array
    {
        $easter = CarbonImmutable::createFromDate($year, 3, 21)->addDays(easter_days($year));

        return [
            "{$year}-01-01"                     => 'Confraternização Universal',
            $easter->subDays(2)->toDateString() => 'Sexta-feira Santa',
            "{$year}-04-21"                     => 'Tiradentes',
            "{$year}-05-01"                     => 'Dia do Trabalho',
            "{$year}-09-07"                     => 'Independência',
            "{$year}-10-12"                     => 'Nossa Senhora Aparecida',
            "{$year}-11-02"                     => 'Finados',
            "{$year}-11-15"                     => 'Proclamação da República',
            "{$year}-11-20"                     => 'Consciência Negra',
            "{$year}-12-25"                     => 'Natal',
        ];
    }
}
