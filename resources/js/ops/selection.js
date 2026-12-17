// Contador de seleção em lote das listas operacionais. Uso: <div x-data="opsSelection()"> … <input type="checkbox" data-ops-row> … <x-ops.selection-bar>.
// Conta no navegador (as caixas usam wire:model.defer) e recontarem depois de cada resposta do Livewire (paginação, "selecionar todos").
window.opsSelection = window.opsSelection || function () {
    return {
        count: 0,
        init() {
            this.recount();
            if (window.Livewire && window.Livewire.hook) { window.Livewire.hook('morphed', () => this.recount()); }
        },
        recount() {
            this.count = this.$root.querySelectorAll('input[data-ops-row]:checked').length;
        },
        // "Marcar a página": marca/desmarca as caixas habilitadas e avisa o wire:model.defer de cada uma (sem requisição).
        togglePage(on) {
            this.$root.querySelectorAll('input[data-ops-row]:not(:disabled)').forEach((box) => {
                if (box.checked !== on) { box.checked = on; box.dispatchEvent(new Event('change', { bubbles: true })); }
            });
            this.recount();
        },
        pageChecked() {
            const boxes = this.$root.querySelectorAll('input[data-ops-row]:not(:disabled)');
            return boxes.length > 0 && this.count >= boxes.length;
        },
    };
};
