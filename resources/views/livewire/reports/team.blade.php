@php use App\Services\Reports\Stats; use App\Support\Duration; $manager = auth()->user()->isManager(); @endphp
<div class="closure-dash my-panel">
    <header class="mp-hero"><div class="mp-hero-text"><div class="mp-eyebrow">Relatórios</div><h1 class="mp-hero-title">{{ $manager ? 'Desempenho da equipe' : 'Meu desempenho' }}</h1><p class="mp-hero-sub">Entregas ponderadas pela dificuldade. Os números se leem juntos: nenhum, sozinho, define uma pessoa.</p></div>
        <div class="mp-hero-actions"><button type="button" class="btn btn-light btn-sm btn-dash" wire:click="export" wire:loading.attr="disabled"><i class="ri-file-excel-2-line" aria-hidden="true"></i> Exportar Excel</button></div></header>
    <section class="mp-filters filter-bar" aria-label="Filtros"><div class="row g-3 align-items-end">
        <div class="col-12 col-md-auto"><span class="form-label small d-block mb-1">Período</span><div class="mp-presets">@foreach ([30 => '30 dias', 90 => '90 dias', 180 => '6 meses', 365 => '1 ano'] as $n => $label)<button type="button" class="mp-preset" wire:click="preset({{ $n }})">{{ $label }}</button>@endforeach</div></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="p-from">De</label><input id="p-from" type="date" class="form-control form-control-sm" wire:model.live.blur="from"></div>
        <div class="col-6 col-md-2"><label class="form-label small mb-1" for="p-to">Até</label><input id="p-to" type="date" class="form-control form-control-sm" wire:model.live.blur="to"></div>
        @if (count(auth()->user()->regions) > 1)<div class="col-6 col-md-2"><label class="form-label small mb-1" for="p-reg">Região</label><select id="p-reg" class="form-select form-select-sm" wire:model.live="region"><option value="">SP e ES</option>@foreach (auth()->user()->regions as $r)<option>{{ $r }}</option>@endforeach</select></div>@endif
    </div><div class="mp-period-note">Período exibido: <strong>{{ $period }}</strong>.</div></section>
    <div wire:loading.class="is-loading-soft">
        <h2 class="mp-section-title">Equipe</h2>
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-6 col-xl-3"><x-home.hero-card class="h-100" tone="blue" icon="ri-scales-3-line" label="Pontos entregues" :value="$team['points']" :note="$team['tickets'] . ' chamados concluídos'" /></div>
            <div class="col-12 col-md-6 col-xl-3"><x-home.hero-card class="h-100" tone="green" icon="ri-timer-line" label="SLA ponderado" :value="Stats::show($team['sla'], '%')" note="Pontos no prazo ÷ pontos com prazo" /></div>
            <div class="col-12 col-md-6 col-xl-3"><x-home.hero-card class="h-100" tone="amber" icon="ri-speed-line" label="Ritmo médio" :value="Stats::show($team['pace'], '', 2)" note="Pontos por dia útil disponível" /></div>
            <div class="col-12 col-md-6 col-xl-3"><x-home.hero-card class="h-100" tone="red" icon="ri-loop-left-line" label="Retrabalho" :value="Stats::show($team['rework'], '%')" note="Pontos reabertos por falha da solução" /></div>
        </div>
        <section class="mp-panel mb-3"><div class="mp-panel-head"><h3 class="mp-panel-title">{{ $manager ? 'Por pessoa' : 'Você' }}</h3><span class="small text-muted">Ordem alfabética, de propósito</span></div>
            <div class="table-responsive"><table class="table mp-table mb-0"><thead><tr><th>Pessoa</th><th class="text-end">Chamados</th><th class="text-end">Pontos</th><th class="text-end">Dias disponíveis</th><th class="text-end">Pontos por dia</th><th class="text-end">SLA ponderado</th><th class="text-end">Tempo</th><th class="text-end">Retrabalho</th><th class="text-end">Artigos</th></tr></thead><tbody>
                @forelse ($people as $p)
                    <tr><th scope="row">{{ $p['name'] }} @if ($p['small'])<x-ops.badge sm tone="amber" label="Amostra pequena" :hint="'Menos de ' . $min_sample . ' chamados: não compare'" />@endif<div class="small text-muted fw-normal">{{ collect($difficulties)->filter(fn ($d) => isset($p['by_points'][$d['points']]))->map(fn ($d) => $p['by_points'][$d['points']] . ' ' . mb_strtolower($d['name']))->implode(' · ') }}</div></th>
                        <td class="text-end">{{ $p['tickets'] }}</td><td class="text-end fw-bold">{{ Stats::show($p['points']) }}</td><td class="text-end">{{ $p['days'] }}</td><td class="text-end">{{ Stats::show($p['pace'], '', 2) }}</td><td class="text-end">{{ Stats::show($p['sla'], '%') }}</td><td class="text-end">{{ Stats::show($p['time'], '×', 2) }}</td><td class="text-end">{{ Stats::show($p['rework'], '%') }}</td><td class="text-end">{{ $p['articles'] }}</td></tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted">Nenhum desenvolvedor neste recorte.</td></tr>
                @endforelse</tbody></table></div></section>
        <div class="row g-3">
            <div class="col-12 col-xl-6"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">Referência por dificuldade</h3></div><div class="table-responsive"><table class="table mp-table mb-0"><thead><tr><th>Grau</th><th class="text-end">Pontos</th><th class="text-end">Concluídos</th><th class="text-end">Tempo mediano</th></tr></thead><tbody>@foreach ($difficulties as $d)<tr><th scope="row">{{ $d['name'] }}</th><td class="text-end">{{ $d['points'] }}</td><td class="text-end">{{ $d['total'] }}</td><td class="text-end">{{ Duration::text($d['median']) }}</td></tr>@endforeach</tbody></table></div></section></div>
            <div class="col-12 col-xl-6"><section class="mp-panel h-100"><div class="mp-panel-head"><h3 class="mp-panel-title">Como ler</h3></div><div class="mp-panel-body small"><ul class="mb-0 ps-3">
                <li><strong>Tempo</strong> compara com a mediana de chamados do mesmo grau: 1× é igual à mediana, 0,8× é mais rápido.</li><li>Só conta o tempo em atendimento. Espera do solicitante e pausa do gestor não pesam.</li>
                <li><strong>Dias disponíveis</strong> descontam feriados, férias e ausências.</li><li>Trabalho em dupla divide os pontos pela participação.</li><li><strong>Retrabalho</strong> é só reabertura por falha da solução. Pedido novo não conta.</li></ul></div></section></div>
        </div>
    </div>
</div>
