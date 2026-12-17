<?php

namespace App\Support\Menu;

use App\Support\Menu\Concerns\NavBuilders;
use App\Support\Tours\TourRegistry;

/** Única fonte do menu lateral e da busca de telas (Ctrl+K). */
final class DeskNav extends SidebarNav
{
    use NavBuilders;

    public const DEFAULT_MODULE = 'tickets';

    public static function modules(array $context = []): array
    {
        return self::module('tickets', 'Chamados', 'ri-customer-service-2-line', 'Abrir, acompanhar e atender', [
            self::group('mine', 'Meus', 'ri-user-line', [
                self::item('create', 'Abrir chamado', 'tickets.create', 'ri-add-circle-line'),
                self::item('mine', 'Meus chamados', 'tickets.mine', 'ri-inbox-line', counts: [['nav-count', ['kind' => 'mine']]]),
            ], ['flat' => true]),
            self::group('work', 'Atendimento', 'ri-tools-line', [
                self::item('stack', 'Minha pilha', 'work.stack', 'ri-stack-line', counts: [['nav-count', ['kind' => 'stack']]], extra: ['can' => 'desk.agent']),
                self::item('triage', 'Triagem', 'management.triage', 'ri-filter-3-line', counts: [['nav-count', ['kind' => 'triage']]], extra: ['can' => 'desk.manager']),
                self::item('queue', 'Fila geral', 'management.queue', 'ri-list-ordered', extra: ['can' => 'desk.team']),
                self::item('board', 'Quadro', 'management.board', 'ri-layout-column-line', extra: ['can' => 'desk.team']),
            ]),
            self::group('knowledge', 'Conhecimento', 'ri-book-open-line', [
                self::item('knowledge', 'Base de conhecimento', 'knowledge.index', 'ri-book-2-line', ['knowledge.']),
            ]),
        ]) + self::module('reports', 'Relatórios', 'ri-bar-chart-box-line', 'Indicadores e desempenho', [
            self::group('reports', 'Relatórios', 'ri-bar-chart-line', [
                self::item('overview', 'Painel analítico', 'reports.overview', 'ri-dashboard-3-line', extra: ['can' => 'desk.manager']),
                self::item('team', 'Desempenho', 'reports.team', 'ri-scales-3-line', extra: ['can' => 'desk.performance']),
            ], ['flat' => true]),
        ]) + self::module('admin', 'Administração', 'ri-settings-3-line', 'Pessoas, catálogos e prazos', [
            self::group('people', 'Pessoas', 'ri-team-line', [
                self::item('users', 'Usuários', 'admin.users', 'ri-user-settings-line'),
                self::item('absences', 'Ausências', 'admin.absences', 'ri-calendar-close-line'),
            ], ['can' => 'desk.admin']),
            self::group('rules', 'Regras', 'ri-equalizer-line', [
                self::item('catalogs', 'Catálogos', 'admin.catalogs', 'ri-price-tag-3-line'),
                self::item('sla', 'Prazos e regras', 'admin.sla', 'ri-timer-line'),
                self::item('calendars', 'Calendário', 'admin.calendars', 'ri-calendar-2-line'),
            ], ['can' => 'desk.admin']),
            self::group('system', 'Sistema', 'ri-shield-check-line', [
                self::item('audits', 'Auditoria', 'admin.audits', 'ri-file-list-3-line'),
            ], ['can' => 'desk.admin']),
        ]);
    }

    /** @return array<int, array{label: string, path: string, icon: string, url: string}> */
    public static function screens(): array
    {
        $screens = [['label' => 'Início', 'path' => 'Início', 'icon' => 'ri-home-4-line', 'url' => route('home')]];
        $routes  = ['home' => true];

        foreach (self::resolve() as $module) {
            foreach ($module['groups'] as $group) {
                foreach ($group['items'] as $item) {
                    $screens[]              = ['label' => $item['label'], 'path' => $module['label'], 'icon' => $item['icon'], 'url' => route($item['route'])];
                    $routes[$item['route']] = true;
                }
            }
        }

        // Tutoriais também aparecem na busca: abrem na tela deles (?tutorial=<chave>). Só os das telas que a pessoa pode abrir.
        foreach (app(TourRegistry::class)->all() as $tour) {
            $route = $tour->routes === ['*'] ? 'home' : collect($tour->routes)->first(fn (string $r) => isset($routes[$r]));

            if ($route !== null && $tour->modal === null) {
                $screens[] = ['label' => $tour->title, 'path' => 'Tutorial · ' . $tour->topic, 'icon' => 'ri-play-circle-line', 'url' => route($route, ['tutorial' => $tour->key])];
            }
        }

        return $screens;
    }
}
