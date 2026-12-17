// Aviso diário de pendências (docs/AVISO_DE_PENDENCIAS.md): o gancho <x-nav.pending-alert> só está na página quando o aviso ainda não
// foi confirmado hoje. A janela é buscada depois que a tela abre, para não atrasar nenhuma página.
const start = async () => {
    const hook = document.querySelector('[data-pending-alert]');

    if (!hook || !window.bootstrap) {
        return;
    }

    const send = (action) => fetch(hook.dataset.url, {
        method: 'POST',
        keepalive: true, // termina mesmo com a página indo para a pendência
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': hook.dataset.token },
        body: JSON.stringify({ action }),
    });

    let response;

    try {
        response = await fetch(hook.dataset.url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });
    } catch {
        return; // sem rede: tenta de novo na próxima página
    }

    if (response.status !== 200) {
        return;
    }

    hook.innerHTML = await response.text();

    const modal = hook.querySelector('.modal');

    if (!modal) {
        return;
    }

    const view = window.bootstrap.Modal.getOrCreateInstance(modal, { backdrop: 'static', keyboard: false });

    modal.querySelector('[data-pending-confirm]').addEventListener('click', async (e) => {
        const button = e.currentTarget;
        button.disabled = true;

        const saved = await send('confirm').then((r) => r.ok, () => false);

        if (saved) {
            view.hide();
        } else {
            button.disabled = false;
            window.Swal?.fire({ icon: 'warning', title: 'Não foi possível confirmar', text: 'Verifique a conexão e clique em Confirmar de novo.' });
        }
    });

    modal.addEventListener('click', (e) => e.target.closest('[data-pending-open]') && send('snooze'));

    // Se a tela já abriu outra janela (ex.: um modal de ação), espera ela fechar.
    const open = () => {
        if (document.querySelector('.modal.show, dialog[open], .swal2-container')) {
            setTimeout(open, 1500);

            return;
        }

        view.show();
    };

    open();
};

document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
