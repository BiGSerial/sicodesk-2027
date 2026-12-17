<div class="closure-dash my-panel ops-list">
    <x-ops.hero eyebrow="Administração" title="Auditoria" subtitle="Mudanças em usuários, catálogos, prazos e calendário. O histórico de cada chamado fica na própria ficha." />
    <section class="mp-panel"><div class="table-responsive"><table class="table mp-table mb-0"><thead><tr><th>Quando</th><th>Quem</th><th>O que</th><th>Item</th><th>Detalhe</th></tr></thead><tbody>
        @forelse ($audits as $a)<tr><td class="text-nowrap">{{ $a->created_at->format('d/m/Y H:i') }}</td><td>{{ $a->user?->name ?? 'Sistema' }}</td><td>{{ $a->action }}</td><td>{{ $a->subject }}</td><td>@if ($a->data)<details><summary class="small">Ver</summary><pre class="small mb-0" style="white-space:pre-wrap">{{ json_encode($a->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>@endif</td></tr>@empty<tr><td colspan="5" class="text-center text-muted">Nenhuma mudança registrada.</td></tr>@endforelse
    </tbody></table></div><x-ops.pager :paginator="$audits" /></section>
</div>
