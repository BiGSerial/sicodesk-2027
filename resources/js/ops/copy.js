// Ícone de cópia (`<x-ops.copy>` → `[data-ops-copy]`): copia o valor e mostra o toast (`torrada`) sem chamar o servidor.
// Clicar no número ou num selo NÃO copia (o selo abre o detalhe: RI, prioridade, revisão…). Delegado no documento: vale em
// qualquer tela e continua funcionando depois de cada atualização do Livewire.
// Texto pronto de várias linhas (ex.: "Copiar acesso" do usuário): mesmo atributo, com `data-ops-copy-message` para o aviso.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-ops-copy]');
    if (!button) { return; }

    // O ícone fica dentro de células e selos clicáveis: a cópia não abre o detalhe da linha.
    event.preventDefault();
    event.stopPropagation();

    const value = button.getAttribute('data-ops-copy');
    if (!value) { return; }

    const done = () => {
        button.classList.add('is-copied');
        window.setTimeout(() => button.classList.remove('is-copied'), 1200);
        window.dispatchEvent(new CustomEvent('torrada', {
            detail: { status: 'success', menssage: button.getAttribute('data-ops-copy-message') || `Valor "${value}" copiado para a área de transferência.` },
        }));
    };

    // Cópia síncrona no próprio clique (vale em qualquer navegador, com ou sem foco/HTTPS); a API assíncrona só se ela falhar.
    const area = document.createElement('textarea');
    area.value = value;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(area);

    if (ok) { done(); return; }
    if (navigator.clipboard) { navigator.clipboard.writeText(value).then(done); }
}, true);
