// Seletor de ícones (<x-desk.icon-picker>): busca em português ou inglês nos ícones Remix de traço; a pessoa só clica.
// A lista de nomes é carregada só quando o seletor abre.

// Palavra em português → termos do nome do ícone (em inglês). Sem acento, minúsculas.
const SYNONYMS = {
    computador: ['computer', 'macbook', 'device'], notebook: ['macbook', 'computer'], monitor: ['tv', 'computer'], tela: ['window', 'computer', 'layout', 'screen'],
    impressora: ['printer'], imprimir: ['printer'], teclado: ['keyboard'], mouse: ['mouse'], celular: ['smartphone', 'phone', 'cellphone'], telefone: ['phone', 'customer-service'],
    rede: ['wifi', 'router', 'signal', 'global', 'share'], internet: ['global', 'wifi', 'earth'], wifi: ['wifi'], vpn: ['shield', 'lock', 'door-lock'], servidor: ['server', 'database', 'hard-drive'],
    backup: ['save', 'hard-drive', 'database', 'cloud'], nuvem: ['cloud'], banco: ['database', 'bank'], dados: ['database', 'bar-chart', 'pie-chart', 'table'], dado: ['database'],
    relatorio: ['file-chart', 'bar-chart', 'file-list', 'pie-chart', 'line-chart'], grafico: ['chart', 'bar-chart', 'pie-chart', 'line-chart'], painel: ['dashboard', 'layout', 'bar-chart'],
    planilha: ['file-excel', 'table', 'grid'], excel: ['file-excel'], tabela: ['table', 'grid'], documento: ['file', 'article', 'draft'], arquivo: ['file', 'folder', 'archive'], pasta: ['folder'],
    pdf: ['file-pdf'], imagem: ['image', 'gallery'], foto: ['image', 'camera'], video: ['video', 'film', 'movie'],
    email: ['mail'], 'e-mail': ['mail'], correio: ['mail'], mensagem: ['message', 'chat'], conversa: ['chat', 'discuss', 'question-answer'], chat: ['chat'], aviso: ['notification', 'alarm', 'alert', 'megaphone'],
    acesso: ['key', 'lock', 'user-settings', 'door', 'shield-user'], senha: ['lock-password', 'key', 'lock'], login: ['login', 'key'], chave: ['key'], cadeado: ['lock'], seguranca: ['shield', 'lock'], permissao: ['shield-check', 'key', 'user-settings'],
    usuario: ['user'], pessoa: ['user', 'account'], pessoas: ['team', 'group', 'user'], equipe: ['team', 'group'], grupo: ['group', 'team'], cliente: ['customer', 'user-heart'], suporte: ['customer-service', 'question', 'lifebuoy'],
    ajuda: ['question', 'lifebuoy', 'customer-service'], duvida: ['question'], pergunta: ['question'], informacao: ['information'],
    erro: ['error-warning', 'bug', 'close-circle', 'alert'], bug: ['bug'], problema: ['error-warning', 'alert', 'bug'], alerta: ['alert', 'alarm-warning', 'error-warning'], codigo: ['code', 'terminal', 'braces'],
    sistema: ['window', 'apps', 'computer', 'settings'], aplicativo: ['apps', 'smartphone'], programa: ['code', 'terminal', 'apps'], desenvolvimento: ['code', 'git', 'terminal'], integracao: ['links', 'git-merge', 'plug', 'swap', 'exchange'],
    configuracao: ['settings', 'equalizer', 'tools'], ajuste: ['settings', 'equalizer', 'tools'], ferramenta: ['tools', 'hammer'], manutencao: ['tools', 'hammer', 'settings'], conserto: ['tools', 'hammer'],
    dinheiro: ['money', 'coin', 'wallet', 'bank'], pagamento: ['bank-card', 'money', 'wallet', 'secure-payment'], financeiro: ['money', 'bank', 'coin', 'funds'], nota: ['file-text', 'bill', 'receipt', 'sticky-note'], fatura: ['bill', 'receipt'],
    contrato: ['file-text', 'contract', 'quill-pen', 'draft'], assinatura: ['quill-pen', 'pen', 'edit'], juridico: ['scales', 'auction'], compra: ['shopping', 'shopping-cart', 'shopping-bag'], estoque: ['archive', 'box', 'stack'],
    obra: ['building', 'hammer', 'tools', 'road-map'], predio: ['building', 'community'], casa: ['home', 'house'], escritorio: ['building', 'briefcase'], empresa: ['building', 'briefcase'], unidade: ['map-pin', 'building'],
    mapa: ['map', 'road-map', 'map-pin'], local: ['map-pin'], endereco: ['map-pin', 'road-map'], energia: ['flashlight', 'plug', 'lightbulb', 'battery'], luz: ['lightbulb', 'flashlight'], eletrica: ['flashlight', 'plug'],
    carro: ['car', 'roadster'], veiculo: ['car', 'truck', 'bus'], caminhao: ['truck'], entrega: ['truck', 'e-bike', 'box'], transporte: ['truck', 'bus', 'car'],
    calendario: ['calendar'], data: ['calendar'], prazo: ['timer', 'time', 'hourglass', 'calendar'], tempo: ['time', 'timer', 'hourglass'], relogio: ['time', 'timer'],
    tarefa: ['task', 'todo', 'checkbox'], lista: ['list', 'file-list'], checklist: ['list-check', 'checkbox'], aprovar: ['checkbox-circle', 'thumb-up', 'check'], aprovado: ['checkbox-circle', 'check'], validar: ['check-double', 'shield-check'],
    busca: ['search'], pesquisa: ['search'], filtro: ['filter'], etiqueta: ['price-tag', 'bookmark'], categoria: ['price-tag', 'folder', 'stack'], livro: ['book'], conhecimento: ['book', 'lightbulb', 'graduation'], treinamento: ['graduation', 'presentation', 'book'],
    ideia: ['lightbulb'], melhoria: ['lightbulb', 'magic', 'rocket', 'arrow-up'], novo: ['add', 'sparkling', 'magic'], foguete: ['rocket'], estrela: ['star'], favorito: ['star', 'heart', 'bookmark'],
    saude: ['heart-pulse', 'first-aid-kit', 'hospital'], medico: ['stethoscope', 'hospital'], seguro: ['shield', 'umbrella'], ambiente: ['leaf', 'plant', 'recycle'], sustentabilidade: ['leaf', 'recycle', 'plant'],
    sap: ['database', 'stack', 'building'], portal: ['global', 'window', 'door'], site: ['global', 'window', 'pages'], web: ['global', 'html5', 'chrome'], parceira: ['shake-hands', 'handshake', 'team', 'building'], parceiro: ['shake-hands', 'team'],
    reclamacao: ['feedback', 'alarm-warning', 'emotion-unhappy'], qualidade: ['award', 'medal', 'shield-check', 'verified-badge'], auditoria: ['file-search', 'search-eye', 'eye'], seguranca_trabalho: ['shield-user', 'helmet'],
    exportar: ['upload', 'share', 'file-download', 'export'], importar: ['download', 'import', 'file-upload'], enviar: ['send-plane', 'upload'], baixar: ['download'], sincronizar: ['refresh', 'loop', 'exchange'], atualizar: ['refresh', 'loop'],
    lento: ['timer', 'hourglass', 'speed', 'dashboard'], velocidade: ['speed', 'dashboard'], desempenho: ['speed', 'dashboard', 'line-chart', 'pulse'],
};

const SUGGESTED = [
    'ri-code-s-slash-line', 'ri-bug-line', 'ri-error-warning-line', 'ri-database-2-line', 'ri-key-2-line', 'ri-lock-password-line', 'ri-user-settings-line', 'ri-team-line',
    'ri-computer-line', 'ri-macbook-line', 'ri-printer-line', 'ri-wifi-line', 'ri-router-line', 'ri-server-line', 'ri-mail-line', 'ri-smartphone-line',
    'ri-bar-chart-2-line', 'ri-pie-chart-line', 'ri-file-excel-2-line', 'ri-file-chart-line', 'ri-dashboard-3-line', 'ri-window-line', 'ri-apps-2-line', 'ri-global-line',
    'ri-customer-service-2-line', 'ri-question-line', 'ri-lightbulb-flash-line', 'ri-tools-line', 'ri-settings-3-line', 'ri-shield-check-line', 'ri-money-dollar-circle-line', 'ri-bank-card-line',
    'ri-building-line', 'ri-truck-line', 'ri-map-pin-line', 'ri-calendar-line', 'ri-timer-line', 'ri-task-line', 'ri-file-text-line', 'ri-folder-line',
    'ri-price-tag-3-line', 'ri-book-open-line', 'ri-rocket-line', 'ri-links-line', 'ri-flashlight-line', 'ri-hammer-line', 'ri-shake-hands-line', 'ri-feedback-line',
];

const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();

let names = null;
const load = async () => {
    names ??= (await import('./remix-icons.js')).default.map((name) => `ri-${name}-line`);

    return names;
};

window.deskIconPicker = (value) => ({
    value,
    open: false,
    term: '',
    all: [],

    async toggle() {
        this.open = !this.open;

        if (this.open) {
            this.all = await load();
            this.$nextTick(() => this.$refs.search?.focus());
        }
    },

    get results() {
        const words = normalize(this.term).split(/\s+/).filter(Boolean);

        if (!words.length) {
            return SUGGESTED;
        }

        // Cada palavra precisa achar algo: pelo nome do ícone ou por um sinônimo em português.
        const termsFor = (word) => [word, ...Object.entries(SYNONYMS).filter(([pt]) => pt.startsWith(word) || word.startsWith(pt)).flatMap(([, en]) => en)];
        const groups = words.map(termsFor);

        return this.all.filter((name) => groups.every((terms) => terms.some((t) => name.includes(t)))).slice(0, 120);
    },

    pick(name) {
        this.value = name;
        this.open = false;
        this.term = '';
    },

    clear() {
        this.value = '';
        this.open = false;
    },
});
