{{-- Regras próprias do item do catálogo (o que não aparece é herdado de cima). --}}
<span class="desk-tree-tags">
    @if ($c->team)<x-ops.badge sm :tone="$c->team->tone" icon="ri-team-line" :label="$c->team->name" />@endif
    @if ($c->nature)<x-ops.badge sm tone="muted" :label="$c->nature->label()" />@endif
    @if ($c->fields)<x-ops.badge sm tone="blue" icon="ri-question-answer-line" :label="count($c->fields) . (count($c->fields) === 1 ? ' pergunta' : ' perguntas')" />@endif
    @if ($c->requires_files)<x-ops.badge sm tone="amber" icon="ri-attachment-2" label="exige anexo" />@endif
    @if ($c->asks_system)<x-ops.badge sm tone="teal" icon="ri-bug-line" label="tela e erro" />@endif
    @unless ($c->active)<x-ops.badge sm tone="muted" label="Inativo" />@endunless
</span>
