@props([
    'date'     => null,
    'tone'     => 'muted',
    'time'     => false,
    'hint'     => null,
    'sub'      => null,
    'since'    => null,
    'due'      => false,
    'left'     => null,
    'business' => false,
    'flip'     => false,
])

{{-- Data de tela operacional: sempre dd/mm/aaaa em cima e, embaixo, o que o número significa, escrito por App\Support\Ops\DateLabel
     (o mesmo texto em toda lista; nunca "12 d" montado na view):
       :since="true" (ou o número já calculado) → há quanto tempo: "hoje", "1 dia", "12 dias";
       due (a data é o vencimento) ou :left="N" (dias que faltam já calculados; `business` = dias úteis) → "faltam 12 dias", "vence hoje", "3 dias vencidos".
     Com `since` e `business`, o número já vem em dias úteis e o texto diz "N dias úteis".
     `sub` só para um texto que não é contagem (ex.: "D5"); `time` mostra a hora. `flip`: o texto em cima e a data embaixo, menor (ex.: Desenho).
     O tom vem de `App\Support\Ops\Deadline`; "muted" = sem prazo. --}}
@if ($date)
    @php
        $date = $date instanceof \Carbon\CarbonInterface ? $date : \Carbon\Carbon::parse($date);
        if ($sub === null) {
            if ($left !== null || $due) {
                $daysLeft = $left !== null ? (int) $left : \App\Support\Ops\DateLabel::daysUntil($date);
                $sub      = \App\Support\Ops\DateLabel::left($daysLeft, (bool) $business);
                // Telas em que vencido é cinza (Desenho, Análises…): o selo mantém fundo, senão o texto fica solto entre as colunas.
                $tone = $tone === 'muted' && $daysLeft !== null && $daysLeft < 0 ? 'secondary' : $tone;
            } elseif ($since !== null && $since !== false) {
                $sub = \App\Support\Ops\DateLabel::since($since === true ? \App\Support\Ops\DateLabel::daysSince($date) : (int) $since, (bool) $business);
            }
        }
    @endphp
    <span {{ $attributes->class(['ops-date', 'tone-' . $tone, 'is-alert' => $tone !== 'muted']) }} @if ($hint) title="{{ $hint }}" @endif>
        @if ($flip && $sub)
            <span class="ops-date-day">{{ $sub }}</span>
            <span class="ops-date-time">{{ $date->format('d/m/Y') }}</span>
        @else
            <span class="ops-date-day">{{ $date->format('d/m/Y') }}</span>
            @if ($sub)
                <span class="ops-date-time">{{ $sub }}</span>
            @elseif ($time)
                <span class="ops-date-time">{{ $date->format('H:i') }}</span>
            @endif
        @endif
    </span>
@else
    <span class="ops-empty" aria-label="Sem data">—</span>
@endif
