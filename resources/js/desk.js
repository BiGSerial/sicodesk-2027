// Comportamento próprio do SICODESK: menu, avisos, busca de telas, colar imagem e confirmação.
const toast = (message, icon = 'success') => window.Swal.fire({
    toast: true, position: 'top-end', icon, title: message, timer: 4500, timerProgressBar: true, showConfirmButton: false,
});

window.addEventListener('desk-toast', (event) => toast(event.detail.message, event.detail.icon));
window.addEventListener('torrada', (event) => toast(event.detail.menssage, event.detail.status));

document.addEventListener('click', (event) => {
    if (event.target.closest('.toggle-sidebar-btn')) {
        document.body.classList.toggle('toggle-sidebar');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const flash = document.querySelector('[data-desk-flash]');

    if (flash) {
        toast(flash.dataset.deskFlash);
    }
});

// Ctrl+V com imagem, ou arrastar e soltar, em qualquer bloco `data-desk-drop`: entra no <input type="file"> do próprio bloco.
const giveFiles = (zone, files) => {
    const input = zone.querySelector('input[type="file"]');

    if (!input || !files.length) {
        return;
    }

    const transfer = new DataTransfer();
    [...files].forEach((file) => transfer.items.add(file));
    input.files = transfer.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
};

document.addEventListener('paste', (event) => {
    const zone = event.target.closest('[data-desk-drop]');
    const files = [...(event.clipboardData?.files || [])];

    if (zone && files.length) {
        event.preventDefault();
        giveFiles(zone, files);
    }
});

['dragover', 'dragleave', 'drop'].forEach((type) => document.addEventListener(type, (event) => {
    const zone = event.target.closest?.('[data-desk-drop]');

    if (!zone || !event.dataTransfer?.types.includes('Files')) {
        return;
    }

    event.preventDefault();
    zone.classList.toggle('is-over', type === 'dragover');

    if (type === 'drop') {
        giveFiles(zone, event.dataTransfer.files);
    }
}));

// Busca de telas (Ctrl+K). Um código de chamado (SD-26-00012 ou só 12) abre o chamado direto.
const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

window.deskSearch = () => ({
    term: '',
    index: 0,
    screens: [],
    init() {
        this.screens = JSON.parse(this.$root.dataset.screens);
        this.$root.addEventListener('close', () => { this.term = ''; this.index = 0; });
    },
    open() {
        if (!this.$root.open) { this.$root.showModal(); }
    },
    results() {
        const term = normalize(this.term.trim());
        const code = term.match(/^(?:sd-?(\d{2})-?)?(\d{1,5})$/);
        const year = String(new Date().getFullYear()).slice(2);
        const found = this.screens.filter((s) => normalize(`${s.label} ${s.path}`).includes(term));

        return code
            ? [{ label: `Abrir SD-${code[1] || year}-${code[2].padStart(5, '0')}`, path: 'Chamado', icon: 'ri-hashtag', url: `/chamados/SD-${code[1] || year}-${code[2].padStart(5, '0')}` }, ...found]
            : found;
    },
    move(step) {
        const total = this.results().length;
        this.index = total ? (this.index + step + total) % total : 0;
    },
    go() {
        const target = this.results()[this.index];
        if (target) { window.location.href = target.url; }
    },
});

document.addEventListener('keydown', (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('desk-search'));
    }
});

// Números que contam até o valor (cartões do painel). Só anima número inteiro, e só quando ele muda; sem animação para quem pediu menos movimento.
const countUp = (root = document) => {
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    root.querySelectorAll('[data-count-up]').forEach((el) => {
        const text = el.textContent.trim();
        const target = /^\d{1,6}$/.test(text) ? Number(text) : null;

        if (target === null || still || el.dataset.counted === text) {
            el.dataset.counted = text;
            return;
        }

        const from = Number(el.dataset.counted) || 0;
        const start = performance.now();
        el.dataset.counted = text;

        const step = (now) => {
            const t = Math.min(1, (now - start) / 600);
            el.textContent = Math.round(from + (target - from) * (1 - (1 - t) ** 3));

            if (t < 1) {
                requestAnimationFrame(step);
            }
        };

        requestAnimationFrame(step);
    });
};

document.addEventListener('DOMContentLoaded', () => countUp());
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', ({ el }) => countUp(el));
});
