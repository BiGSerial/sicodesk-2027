<x-tour.demo>
    <x-tour.scene title="Tutoriais desta tela" sub="Lista de exemplo, separada por tema" intro='Esta é a lista que abre no "?". Ela mostra os tutoriais da tela em que você está.'>
        <div class="mp-panel-body">
            <div class="tour-topic" data-tour="demo.tutoriais-lista">
                <h3 class="tour-topic-title">Tema de exemplo</h3>
                @foreach (['Tutorial que você ainda não viu' => true, 'Tutorial que você já viu' => false] as $title => $new)
                    <div class="tour-card">
                        <i class="ri-play-circle-line tour-card-ico" aria-hidden="true"></i>
                        <span class="tour-card-text"><strong>{{ $title }}</strong><span>O que você aprende nele.</span></span>
                        @if ($new)
                            <span class="tour-new">Novo</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </x-tour.scene>
</x-tour.demo>
