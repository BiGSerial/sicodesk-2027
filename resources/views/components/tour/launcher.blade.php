{{-- Tutoriais da página (docs/TOURS.md): o botão "?" do topo, a lista que ele abre à direita, os passos para o resources/js/tours e as
     simulações. O botão e os itens nascem escondidos e só aparecem se algum passo servir à tela. Sem tutorial na rota, não desenha nada. --}}
@php $tours = auth()->check() ? app(\App\Support\Tours\TourService::class)->forPage(auth()->user(), request()->route()?->getName()) : []; @endphp
@if ($tours)
    <div class="desk-tour" data-tour-page data-tours="{{ json_encode($tours, JSON_UNESCAPED_UNICODE) }}" data-tour-url="{{ route('tours.store', ['tour' => '__KEY__']) }}" data-tour-token="{{ csrf_token() }}" hidden>
        <button type="button" class="tour-help" data-tour="tour.ajuda" data-tour-open title="Tutoriais desta tela" aria-label="Tutoriais desta tela" aria-controls="tour-list"><i class="ri-question-line" aria-hidden="true"></i><span class="tour-help-dot" data-tour-dot hidden><span class="visually-hidden">Há tutorial novo</span></span></button>

        {{-- Vai para o fim do <body> ao carregar: dentro do topo fixo ficaria preso à camada dele. --}}
        <aside class="offcanvas offcanvas-end tour-list" tabindex="-1" id="tour-list" aria-labelledby="tour-list-title" data-tour-list>
            <header class="offcanvas-header tour-list-head">
                <div>
                    <h2 class="tour-list-title" id="tour-list-title">Tutoriais desta tela</h2>
                    <p class="tour-list-sub">Os exemplos são fictícios e nada é gravado.</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
            </header>
            <div class="offcanvas-body tour-list-body">
                @foreach (collect($tours)->groupBy('topic') as $topic => $items)
                    <section class="tour-topic" data-tour-topic hidden>
                        <h3 class="tour-topic-title">{{ $topic }}</h3>
                        @foreach ($items as $tour)
                            <button type="button" class="tour-card" data-tour-run="{{ $tour['key'] }}" hidden>
                                <i class="ri-play-circle-line tour-card-ico" aria-hidden="true"></i>
                                <span class="tour-card-text">
                                    <strong>{{ $tour['title'] }}</strong>
                                    <span>{{ $tour['summary'] }}</span>
                                    <small data-tour-count></small>
                                </span>
                                <span class="tour-new" data-tour-new @if ($tour['seen']) hidden @endif>Novo</span>
                            </button>
                        @endforeach
                    </section>
                @endforeach
            </div>
        </aside>

        @foreach (array_filter(array_column($tours, 'demo', 'key')) as $key => $view)
            <template data-tour-demo="{{ $key }}">@include($view)</template>
        @endforeach
    </div>
@endif
