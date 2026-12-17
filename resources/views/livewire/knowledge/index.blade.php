<div class="closure-dash my-panel ops-list">
    <x-ops.hero eyebrow="Conhecimento" title="Base de conhecimento" subtitle="Problemas que já foram resolvidos e como resolver de novo.">
        @can('desk.team')<a href="{{ route('knowledge.create') }}" class="btn btn-light btn-sm btn-dash"><i class="ri-add-line" aria-hidden="true"></i> Novo artigo</a>@endcan
    </x-ops.hero>
    <section class="ops-toolbar"><div class="ops-toolbar-row">
        <span data-tour="kb.busca"><x-ops.search placeholder="O que você precisa resolver?" label="Buscar artigo" wire:model.live.debounce.500ms="search" /></span>
        <select class="form-select form-select-sm w-auto" wire:model.live="category" aria-label="Categoria"><option value="">Todas as categorias</option>@foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        @can('desk.team')<x-ops.segmented name="k-show" :options="['' => 'Publicados', 'draft' => 'Rascunhos (' . $drafts . ')', 'review' => 'A revisar (' . $review . ')']" label="Mostrar" wire:model.live="show" />@endcan
    </div></section>
    <div class="row g-3" wire:loading.class="is-loading-soft">
        @forelse ($articles as $article)
            <div class="col-12 col-md-6 col-xl-4" wire:key="a-{{ $article->id }}"><article class="desk-card desk-lift h-100 mb-0 d-flex flex-column" @if ($loop->first) data-tour="kb.artigo" @endif>
                <div class="d-flex gap-1 mb-2"><x-ops.badge sm tone="teal" :icon="$article->category->icon" :label="$article->topic()" />@if ($article->visibility === 'team')<x-ops.badge sm tone="amber" icon="ri-lock-line" label="Só equipe" />@endif @if (!$article->isPublished())<x-ops.badge sm tone="muted" label="Rascunho" />@endif</div>
                <h2 class="fs-6 fw-bold"><a class="text-reset" href="{{ route('knowledge.show', $article) }}">{{ $article->title }}</a></h2>
                <p class="small text-muted mb-3">{{ \Illuminate\Support\Str::limit($article->problem, 150) }}</p>
                <div class="desk-meta mt-auto">{{ $article->author->name }} · {{ $article->tickets_count }} {{ $article->tickets_count === 1 ? 'chamado' : 'chamados' }}@if ($article->feedback_count) · {{ $article->helpful_count }} de {{ $article->feedback_count }} acharam útil @endif</div>
            </article></div>
        @empty
            <div class="col-12"><section class="mp-panel"><x-closure.empty-state icon="ri-book-2-line" title="Nenhum artigo aqui" text="Tente outras palavras ou abra um chamado." /></section></div>
        @endforelse
    </div>
    <div class="mt-3">{{ $articles->links() }}</div>
</div>
