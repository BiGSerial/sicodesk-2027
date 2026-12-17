@props(['title', 'sub' => null, 'intro' => null])
{{-- Uma tela da simulação: aparece quando o passo aponta para algo dentro dela. Botão com `data-tour-next` avança o tutorial.
     `intro` = o que é esta janela: vira um passo com ela inteira, antes dos detalhes. --}}
<section class="mp-panel tour-demo-scene" data-tour-scene data-tour-title="{{ $title }}" data-tour-intro="{{ $intro }}" hidden>
    <div class="mp-panel-head">
        <div>
            <h2 class="mp-panel-title">{{ $title }}</h2>
            @if ($sub)
                <div class="mp-panel-sub">{{ $sub }}</div>
            @endif
        </div>
    </div>
    {{ $slot }}
</section>
