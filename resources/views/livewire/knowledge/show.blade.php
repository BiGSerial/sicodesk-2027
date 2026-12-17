<div class="closure-dash my-panel ops-list">
    <x-ops.hero :eyebrow="'Conhecimento · ' . $article->topic()" :title="$article->title" :subtitle="$article->isPublished() ? 'Publicado em ' . $article->published_at->format('d/m/Y') . ' · por ' . $article->author->name : 'Rascunho de ' . $article->author->name . ': ainda não aparece para os solicitantes.'">
        @can('update', $article)<a href="{{ route('knowledge.edit', $article) }}" class="btn btn-light btn-sm btn-dash"><i class="ri-edit-line" aria-hidden="true"></i> Editar</a>@endcan
        @can('publish', $article)
            @if (!$article->isPublished() || $article->needsReview())<button class="btn btn-light btn-sm btn-dash" wire:click="publish"><i class="ri-check-line" aria-hidden="true"></i> {{ $article->isPublished() ? 'Confirmar revisão' : 'Publicar' }}</button>@endif
            @if ($article->isPublished())<button class="btn btn-outline-light btn-sm" wire:click="unpublish">Despublicar</button>@endif
        @endcan
    </x-ops.hero>
    @if (!$article->isPublished())<div class="alert alert-warning">Antes de publicar, confira se o texto não traz nomes, dados de obra ou senhas.</div>@elseif ($article->needsReview())<div class="alert alert-warning">Publicado há mais de 12 meses. Confira se ainda vale.</div>@endif
    <div class="row g-3"><div class="col-12 col-xl-8">
        @foreach (['problem' => ['Problema', 'ri-error-warning-line'], 'cause' => ['Causa', 'ri-search-eye-line'], 'solution' => ['Solução', 'ri-check-double-line'], 'prevention' => ['Como evitar', 'ri-shield-check-line']] as $field => [$label, $icon])
            @if ($article->$field)<section class="desk-card"><h2 class="desk-card-title"><i class="{{ $icon }}" aria-hidden="true"></i> {{ $label }}</h2><div class="desk-text">{{ $article->$field }}</div></section>@endif
        @endforeach
    </div><aside class="col-12 col-xl-4">
        @if ($article->isPublished())<section class="desk-card text-center"><h2 class="desk-card-title">Isto resolveu?</h2>
            <button class="btn btn-sm {{ $rating === true ? 'btn-success' : 'btn-outline-success' }}" wire:click="rate(true)"><i class="ri-thumb-up-line" aria-hidden="true"></i> Sim</button>
            <button class="btn btn-sm {{ $rating === false ? 'btn-danger' : 'btn-outline-danger' }}" wire:click="rate(false)"><i class="ri-thumb-down-line" aria-hidden="true"></i> Não</button>
            @if ($rating === false)<p class="small mt-2 mb-0"><a href="{{ route('tickets.create', ['categoria' => $article->category->name, 'sub' => $article->subcategory?->name]) }}">Abrir um chamado</a></p>@endif</section>@endif
        <section class="desk-card"><dl class="desk-facts"><dt>Quem vê</dt><dd>{{ $article->visibility === 'all' ? 'Todos' : 'Só a equipe' }}</dd>@if ($article->reviewer)<dt>Revisado por</dt><dd>{{ $article->reviewer->name }}</dd>@endif @if ($article->review_on)<dt>Revisar em</dt><dd>{{ $article->review_on->format('d/m/Y') }}</dd>@endif<dt>Alterações</dt><dd>{{ $versions }}</dd></dl></section>
        @if ($tickets->isNotEmpty())<section class="desk-card"><h2 class="desk-card-title">Chamados de origem</h2>@foreach ($tickets as $t)<a class="d-block" href="{{ route('tickets.show', $t) }}">{{ $t->code }} · {{ $t->title }}</a>@endforeach</section>@endif
    </aside></div>
</div>
