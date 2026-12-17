@php
    use App\Services\Reports\Stats; use App\Support\Duration;
    $maxStatus = max(1, ...(array_column($statuses, 'minutes') ?: [1]));
    $maxCause  = max(1, ...(array_column($causes, 'total') ?: [1]));
    $weeks     = array_map(fn ($r) => $r['week']->format('d/m'), $weekly);
    $levelName = ['category' => 'categoria', 'subcategory' => 'subcategoria', 'topic' => 'sub-tópico'][$level];
    $days      = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
@endphp
<div class="closure-dash my-panel desk-analytics" wire:poll.visible.60s>
    <header class="mp-hero"><div class="mp-hero-text"><div class="mp-eyebrow">Relatórios</div><h1 class="mp-hero-title">Painel analítico</h1><p class="mp-hero-sub">O que entra, o que sai, onde atrasa e de onde vem a demanda. Clique nas barras para aprofundar.</p></div>
        <div class="mp-hero-actions"><span class="desk-live" title="Os números se atualizam sozinhos a cada minuto"><span class="desk-live-dot" aria-hidden="true"></span> Ao vivo · {{ $updatedAt }}</span>
            <button type="button" class="btn btn-light btn-sm btn-dash" wire:click="export" wire:loading.attr="disabled" wire:target="export" data-tour="painel.excel"><i class="ri-file-excel-2-line" aria-hidden="true"></i> Exportar Excel</button></div></header>

    <section class="mp-filters filter-bar" aria-label="Filtros" data-tour="painel.filtros"><div class="row g-2 align-items-end">
        <div class="col-12 col-lg-auto"><span class="form-label small d-block mb-1">Período</span><div class="mp-presets">@foreach ([7 => '7 dias', 30 => '30 dias', 90 => '90 dias', 180 => '6 meses', 365 => '1 ano'] as $n => $label)<button type="button" class="mp-preset {{ today()->subDays($n - 1)->toDateString() === $from && $to === today()->toDateString() ? 'is-active' : '' }}" wire:click="preset({{ $n }})">{{ $label }}</button>@endforeach</div></div>
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-from">De</label><input id="r-from" type="date" class="form-control form-control-sm" wire:model.live.blur="from"></div>
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-to">Até</label><input id="r-to" type="date" class="form-control form-control-sm" wire:model.live.blur="to"></div>
        <div class="w-100 d-none d-lg-block"></div>
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-team">Equipe</label><select id="r-team" class="form-select form-select-sm" wire:model.live="filters.team"><option value="">Todas</option>@foreach ($teamList as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach<option value="none">Sem equipe</option></select></div>
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-cat">Categoria</label><select id="r-cat" class="form-select form-select-sm" wire:model.live="filters.category"><option value="">Todas</option>@foreach ($categoryList as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
        @if ($subList->isNotEmpty())<div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-sub">Subcategoria</label><select id="r-sub" class="form-select form-select-sm" wire:model.live="filters.subcategory"><option value="">Todas</option>@foreach ($subList as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>@endif
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-nat">Natureza</label><select id="r-nat" class="form-select form-select-sm" wire:model.live="filters.nature"><option value="">Todas</option>@foreach ($natureList as $n)<option value="{{ $n->value }}">{{ $n->label() }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-pri">Prioridade</label><select id="r-pri" class="form-select form-select-sm" wire:model.live="filters.priority"><option value="">Todas</option>@foreach ($priorities as $p)<option value="{{ $p->value }}">{{ $p->label() }}</option>@endforeach</select></div>
        <div class="col-6 col-md-3 col-lg"><label class="form-label small mb-1" for="r-dev">Responsável</label><select id="r-dev" class="form-select form-select-sm" wire:model.live="filters.assignee"><option value="">Todos</option>@foreach ($agents as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select></div>
    </div>
    <div class="mp-period-note d-flex flex-wrap align-items-center gap-2">
        <span>Período: <strong>{{ $period }}</strong>, comparado com {{ $prevLabel }}. Em aberto, vencidos e idade são a situação de agora.</span>
        @foreach ($chips as $chip)<button type="button" class="desk-chip" wire:click="unfilter('{{ $chip['key'] }}')" wire:key="chip-{{ $chip['key'] }}" aria-label="Tirar o filtro {{ $chip['label'] }}"><small>{{ $chip['label'] }}</small> {{ $chip['value'] }} <i class="ri-close-line" aria-hidden="true"></i></button>@endforeach
        @if ($chips)<button type="button" class="btn btn-link btn-sm p-0" wire:click="clear">Limpar tudo</button>@endif
    </div></section>

    <div wire:loading.class="is-loading-soft" wire:target="preset,drill,unfilter,clear,filters,from,to">
        <h2 class="mp-section-title">Agora e no período</h2>
        <div class="row g-3 mb-3" data-tour="painel.numeros">
            <div class="col-6 col-xl-3"><x-home.hero-card class="h-100" tone="blue" icon="ri-folder-open-line" label="Em aberto agora" :value="$summary['open']" :note="$summary['late'] . ' vencidos · ' . $summary['free'] . ' sem responsável'" :values="array_column($weekly, 'stock')" :labels="$weeks" /></div>
            <div class="col-6 col-xl-3"><x-home.hero-card class="h-100" tone="amber" icon="ri-inbox-archive-line" label="Abertos no período" :value="$summary['opened']" :delta="$delta($summary['opened'], $previous['opened'], false)" :values="array_column($weekly, 'opened')" :labels="$weeks" /></div>
            <div class="col-6 col-xl-3"><x-home.hero-card class="h-100" tone="green" icon="ri-check-double-line" label="Concluídos" :value="$summary['done']" :note="$summary['points'] . ' pontos · ' . Stats::show($summary['reopened'], '%') . ' reabertos'" :delta="$delta($summary['done'], $previous['done'])" :values="array_column($weekly, 'closed')" :labels="$weeks" /></div>
            <div class="col-6 col-xl-3"><x-home.hero-card class="h-100" :tone="$summary['sla'] === null || $summary['sla'] >= $target ? 'green' : 'red'" icon="ri-timer-line" label="No prazo (SLA)" :value="Stats::show($summary['sla'], '%')" :note="'meta ' . Stats::show($target, '%') . ' · mediana ' . Duration::text($summary['median'])" :delta="$delta($summary['sla'], $previous['sla'], true, 'pp')" /></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-7"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">Entrada e saída por semana</h3><span class="small text-muted">a linha é o que ficou em aberto</span></div><div class="mp-panel-body"><div class="mp-chart" wire:ignore><canvas data-my-panel-chart="flow" data-config="{{ json_encode($charts['flow']) }}" role="img" aria-label="Chamados abertos e encerrados por semana, com o total em aberto"></canvas></div></div></section></div>
            <div class="col-12 col-xl-5"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">No prazo, semana a semana</h3><span class="small text-muted">meta {{ Stats::show($target, '%') }}</span></div><div class="mp-panel-body"><div class="mp-chart" wire:ignore><canvas data-my-panel-chart="sla" data-config="{{ json_encode($charts['sla']) }}" role="img" aria-label="Percentual de chamados concluídos no prazo por semana, com a meta"></canvas></div></div></section></div>
        </div>

        <h2 class="mp-section-title">De onde vem a demanda</h2>
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-7"><section class="mp-panel h-100" data-tour="painel.catalogo"><div class="mp-panel-head"><h3 class="mp-panel-title">Por {{ $levelName }}</h3>
                <nav class="desk-crumbs" aria-label="Nível do catálogo"><button type="button" wire:click="unfilter('category')" @disabled($level === 'category')>Todas</button>@foreach ($chips as $c)@if (in_array($c['key'], ['category', 'subcategory'], true))<i class="ri-arrow-right-s-line" aria-hidden="true"></i><button type="button" wire:click="unfilter('{{ $c['key'] === 'category' ? 'subcategory' : 'topic' }}')">{{ $c['value'] }}</button>@endif @endforeach</nav></div>
                <div class="mp-panel-body">@if ($catalog)<div class="mp-chart is-tall" wire:ignore><canvas data-my-panel-chart="catalog" data-my-panel-click="drill" data-config="{{ json_encode($charts['catalog']) }}" role="img" aria-label="Chamados por {{ $levelName }}: abertos no período e em aberto agora"></canvas></div>
                    <p class="desk-hint mb-0"><i class="ri-cursor-line" aria-hidden="true"></i> {{ $level === 'topic' ? 'Clique numa barra para ver só aquele sub-tópico.' : 'Clique numa barra para abrir o próximo nível.' }}</p>@else<x-closure.empty-state title="Nada no período" text="Amplie o período ou limpe os filtros." />@endif</div></section></div>
            <div class="col-12 col-xl-5 d-flex flex-column gap-3">
                <section class="mp-panel flex-fill"><div class="mp-panel-head"><h3 class="mp-panel-title">Carga das equipes agora</h3></div><div class="mp-panel-body">@if ($teams)<div class="mp-chart" wire:ignore><canvas data-my-panel-chart="teams" data-my-panel-click="drill" data-config="{{ json_encode($charts['teams']) }}" role="img" aria-label="Chamados em aberto por equipe, no prazo e vencidos"></canvas></div>@else<x-closure.empty-state title="Sem chamados" text="Nenhuma equipe com chamado neste recorte." />@endif</div></section>
                @if (count(auth()->user()->regions) > 1)<section class="mp-panel flex-fill"><div class="mp-panel-head"><h3 class="mp-panel-title">Por unidade afetada</h3></div><div class="mp-panel-body">@if ($units)<div class="mp-chart is-short" wire:ignore><canvas data-my-panel-chart="units" data-my-panel-click="drill" data-config="{{ json_encode($charts['units']) }}" role="img" aria-label="Chamados por unidade afetada"></canvas></div>@else<x-closure.empty-state title="Sem chamados" text="Nada neste recorte." />@endif</div></section>@endif
            </div>
        </div>

        <section class="mp-panel mb-3" data-tour="painel.chegada"><div class="mp-panel-head"><h3 class="mp-panel-title">Quando os chamados chegam</h3><span class="small text-muted">abertos no período, por dia e hora</span></div><div class="mp-panel-body">
            <div class="table-responsive"><table class="desk-heat is-time"><thead><tr><th scope="col"><span class="visually-hidden">Dia</span></th>@foreach (range(7, 19) as $h)<th scope="col">{{ $h === 7 ? 'até 7h' : ($h === 19 ? '19h+' : $h . 'h') }}</th>@endforeach</tr></thead><tbody>
                @foreach ($arrivals['grid'] as $day => $hours)<tr><th scope="row">{{ $days[$day] }}</th>@foreach ($hours as $h => $n)@php $v = $n / $arrivals['max']; @endphp<td class="{{ $n === 0 ? 'is-zero' : ($v > .5 ? 'is-dark' : '') }}" style="--heat: {{ round($v, 2) }}" title="{{ $days[$day] }}, {{ $h }}h: {{ $n }} {{ $n === 1 ? 'chamado' : 'chamados' }}">{{ $n ?: '' }}</td>@endforeach</tr>@endforeach
            </tbody></table></div></div></section>

        <h2 class="mp-section-title">Equipes</h2>
        <section class="mp-panel mb-3" data-tour="painel.equipes"><div class="table-responsive"><table class="table mp-table mb-0 desk-rowlink"><thead><tr><th>Equipe</th><th class="text-end">Em aberto</th><th class="text-end">Vencidos</th><th class="text-end">Chegaram</th><th class="text-end">Concluídos</th><th class="text-end">Pontos</th><th class="text-end">No prazo</th><th class="text-end">Tempo mediano</th></tr></thead><tbody>
            @forelse ($teams as $t)<tr wire:key="team-{{ $t['id'] }}" wire:click="drill('teams', '{{ $t['id'] }}')" tabindex="0" @keydown.enter="$wire.drill('teams', '{{ $t['id'] }}')" title="Ver só esta equipe"><th scope="row"><i class="{{ $t['icon'] }}" aria-hidden="true"></i> {{ $t['name'] }}</th><td class="text-end">{{ $t['open'] }}</td><td class="text-end">@if ($t['late'])<x-ops.badge sm tone="red" :label="(string) $t['late']" />@else 0 @endif</td><td class="text-end">{{ $t['opened'] }}</td><td class="text-end">{{ $t['done'] }}</td><td class="text-end">{{ $t['points'] }}</td>
                <td class="text-end">@if ($t['sla'] === null)—@else<x-ops.badge sm :tone="$t['sla'] >= $target ? 'green' : 'amber'" :label="Stats::show($t['sla'], '%')" />@endif</td><td class="text-end">{{ Duration::text($t['median']) }}</td></tr>
            @empty<tr><td colspan="8" class="text-center text-muted">Nenhuma equipe com chamado neste recorte.</td></tr>@endforelse</tbody></table></div></section>

        <h2 class="mp-section-title">O que está sendo feito</h2>
        <div class="row g-3 mb-3">
            @foreach (['natures' => 'Concluídos por natureza', 'naturesPoints' => 'Esforço por natureza (pontos)'] as $key => $title)
                <div class="col-12 col-xl-6"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">{{ $title }}</h3></div><div class="mp-panel-body"><div class="mp-chart" wire:ignore><canvas data-my-panel-chart="{{ $key }}" data-config="{{ json_encode($charts[$key]) }}" role="img" aria-label="{{ $title }}, por mês"></canvas></div></div></section></div>
            @endforeach
        </div>

        <h2 class="mp-section-title">Causas dos problemas</h2>
        <section class="mp-panel mb-3"><div class="mp-panel-head"><h3 class="mp-panel-title">{{ ucfirst($level === 'category' ? 'categoria' : 'subcategoria') }} × causa raiz</h3><span class="small text-muted">correção e sustentação concluídas</span></div><div class="mp-panel-body">
            @if ($heat['rows'])<div class="table-responsive"><table class="desk-heat"><thead><tr><th scope="col" class="text-start">Item</th>@foreach ($heat['causes'] as $c)<th scope="col">{{ $c }}</th>@endforeach<th scope="col">Total</th></tr></thead><tbody>
                @foreach ($heat['rows'] as $name => $row)<tr><th scope="row">{{ $name }}</th>@foreach ($heat['causes'] as $c)@php $n = $row[$c] ?? 0; $h = $n / $heat['max']; @endphp<td class="{{ $n === 0 ? 'is-zero' : ($h > .5 ? 'is-dark' : '') }}" style="--heat: {{ round($h, 2) }}">{{ $n ?: '·' }}</td>@endforeach<th class="text-center">{{ array_sum($row) }}</th></tr>@endforeach
            </tbody></table></div>@else<x-closure.empty-state title="Sem concluídos no período" text="Amplie o período ou limpe os filtros." />@endif</div></section>
        <div class="row g-3 mb-3">
            <div class="col-12 col-xl-6"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">Causas mais frequentes</h3></div><div class="mp-panel-body"><x-home.bar-list :headers="['Causa', 'Chamados', 'Detalhe']" :rows="array_map(fn ($r) => ['label' => $r['cause'], 'text' => $r['total'] . ' · ' . Stats::show($r['share'], '%'), 'pct' => $r['total'] / $maxCause * 100, 'tone' => 'teal', 'sub' => $r['points'] . ' pontos'], $causes)" /></div></section></div>
            <div class="col-12 col-xl-6"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">Tempo útil médio em cada situação</h3></div><div class="mp-panel-body"><x-home.bar-list :headers="['Situação', 'Média', '']" :rows="array_map(fn ($r) => ['label' => $r['status']->label(), 'text' => Duration::text($r['minutes']), 'pct' => $r['minutes'] / $maxStatus * 100, 'tone' => $r['status']->running() ? 'blue' : 'amber'], $statuses)" /></div></section></div>
        </div>
        <section class="mp-panel"><div class="mp-panel-head"><h3 class="mp-panel-title">Idade do que está aberto</h3><span class="small text-muted">por prioridade</span></div><div class="mp-panel-body"><div class="mp-chart" wire:ignore><canvas data-my-panel-chart="age" data-config="{{ json_encode($charts['age']) }}" role="img" aria-label="Chamados abertos por prioridade e idade"></canvas></div></div></section>
    </div>
</div>
