<div class="closure-dash my-panel ops-list">
    <x-ops.hero eyebrow="Conhecimento" :title="$article ? 'Editar artigo' : 'Novo artigo'" subtitle="Escreva para quem vai ter o mesmo problema. Não inclua nomes, dados de obra nem senhas." />
    <form class="desk-card" wire:submit="save">
        <div class="row g-3">
            <div class="col-12"><label class="form-label fw-bold" for="a-title">Título</label><input id="a-title" class="form-control" maxlength="160" wire:model="form.title"><x-desk.error field="form.title" /></div>
            <div class="col-md-4"><label class="form-label fw-bold" for="a-cat">Categoria</label><select id="a-cat" class="form-select" wire:model.live="form.category_id"><option value="">Escolha…</option>@foreach ($tree as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select><x-desk.error field="form.category_id" /></div>
            <div class="col-md-4"><label class="form-label fw-bold" for="a-sub">Subcategoria <small class="text-muted fw-normal">(opcional)</small></label><select id="a-sub" class="form-select" wire:model="form.subcategory_id" @disabled(!$subs)><option value="">—</option>@foreach ($subs as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach</select><x-desk.error field="form.subcategory_id" /></div>
            <div class="col-md-4"><label class="form-label fw-bold" for="a-vis">Quem vê depois de publicado</label><select id="a-vis" class="form-select" wire:model="form.visibility"><option value="team">Só a equipe técnica</option><option value="all">Todos</option></select></div>
            @foreach (['problem' => 'Problema', 'cause' => 'Causa (opcional)', 'solution' => 'Solução', 'prevention' => 'Como evitar (opcional)'] as $field => $label)
                <div class="col-12"><label class="form-label fw-bold" for="a-{{ $field }}">{{ $label }}</label><textarea id="a-{{ $field }}" rows="4" class="form-control" wire:model="form.{{ $field }}"></textarea><x-desk.error :field="'form.' . $field" /></div>
            @endforeach
        </div>
        <div class="mt-3 d-flex gap-2"><button class="btn btn-primary"><i class="ri-save-line" aria-hidden="true"></i> Salvar</button><a class="btn btn-outline-secondary" href="{{ $article ? route('knowledge.show', $article) : route('knowledge.index') }}">Voltar</a></div>
    </form>
</div>
