// Tutoriais (docs/TOURS.md): a lista do "?", o passo a passo e a simulação. Os passos vêm do servidor (TourRegistry) pelo <x-tour.launcher>; aqui só desenha e avisa o que foi
// visto. Âncora = [data-tour="…"]. Elemento que não está na tela vem da simulação do tour (<template data-tour-demo>, obra fictícia, sem
// servidor); se também não estiver lá, o passo é pulado.
import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';

const visible = (el) => {
    const box = el.getBoundingClientRect();

    // Menu recolhido fica fora da tela à esquerda; tabela larga rola até o elemento, então a direita não conta.
    return box.width > 0 && box.height > 0 && box.right > 0 && getComputedStyle(el).visibility !== 'hidden';
};

// Item dentro de grupo recolhido do menu conta como presente: o grupo é aberto na hora do passo.
const closedGroup = (el) => el.closest('details:not([open])');
// Modal aberto que tem tutorial próprio (o de cima, se houver mais de um). Vale para modal do Livewire e do Bootstrap.
const openModal = () => [...document.querySelectorAll('[data-tour-modal]')].filter(visible).pop() || null;
const inScope = (tour) => (tour.modal ? openModal()?.dataset.tourModal === tour.modal : true);
// Tutorial de modal só olha dentro dele; o da página ignora o que está em modal e na simulação.
const find = (anchor, tour) => [...document.querySelectorAll(`[data-tour="${CSS.escape(anchor)}"]`)]
    .find((el) => (tour.modal ? openModal()?.contains(el) : !el.closest('[data-tour-modal]')) && !el.closest('[data-tour-stage]') && (closedGroup(el) || visible(el))) || null;
const inStage = (root, anchor) => root?.querySelector(`[data-tour="${CSS.escape(anchor)}"]`) || null;
const demoOf = (tour) => document.querySelector(`template[data-tour-demo="${CSS.escape(tour.key)}"]`)?.content || null;
// Passos que valem agora. Ao entrar numa janela (cena da simulação ou modal), entra antes um passo com a janela inteira, dizendo o que ela é.
const available = (tour) => {
    const scenes = new Set();

    return (inScope(tour) ? tour.steps : []).filter((step) => !step.needs || find(step.needs, tour)).flatMap((step) => {
        const el = find(step.anchor, tour);
        const demo = el ? null : inStage(demoOf(tour), step.anchor);

        if (!el && !demo) {
            return [];
        }

        const scene = tour.modal || demo?.closest('[data-tour-scene]');
        const intro = tour.modal ? tour.intro : scene && { title: scene.dataset.tourTitle, text: scene.dataset.tourIntro };

        if (!scene || scenes.has(scene) || !intro?.text) {
            return [step];
        }

        scenes.add(scene);

        return [{ ...intro, anchor: step.anchor, window: true }, step];
    });
};

// Nada abre por cima de modal ou alerta.
const busy = () => document.hidden || document.querySelector('dialog[open], .modal.show, .offcanvas.show, .swal2-container, .cpop-overlay');

// O balão fica ao lado da janela (simulação ou modal), sem cobri-la. Sem espaço à direita, vai para junto do elemento, como na página.
const BESIDE = 372; // balão (340) + respiro
const windowOf = (el) => el?.closest('[data-tour-stage]') || el?.closest('[data-tour-modal]')?.querySelector('.modal-content') || null;
const beside = (wrapper, el) => {
    const right = windowOf(el)?.getBoundingClientRect().right;
    const fits = right !== undefined && window.innerWidth - right >= BESIDE;
    wrapper.classList.toggle('is-beside', fits);

    if (fits) {
        wrapper.style.setProperty('--tour-left', `${right + 16}px`);
    }

    return fits;
};

const start = (page) => {
    const tours = JSON.parse(page.dataset.tours || '[]');
    let current = null;
    let modalOf = null; // modal do tutorial em andamento

    const save = (tour, status, lastStep) => fetch(page.dataset.tourUrl.replace('__KEY__', encodeURIComponent(tour.key)), {
        method: 'POST',
        keepalive: true,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': page.dataset.tourToken },
        body: JSON.stringify({ status, last_step: lastStep }),
    }).catch(() => {}); // sem registro o tutorial só abre de novo na próxima visita

    const run = (tour, alone = true) => {
        const steps = available(tour);

        if (current || !steps.length) {
            return false;
        }

        modalOf = tour.modal;
        let reached = 0;
        let stage = null;

        // Mostra a cena da simulação que tem a âncora, por cima da página. Os campos são livres; nada sai do navegador.
        const simulate = (anchor) => {
            if (!stage) {
                const content = demoOf(tour);

                if (!inStage(content, anchor)) {
                    return null;
                }

                stage = document.importNode(content, true).querySelector('[data-tour-stage]');
                stage.addEventListener('click', (e) => {
                    if (e.target.closest('[data-tour-next]')) {
                        current?.moveNext();
                    }
                });
                // Setas e Enter digitando num campo não trocam de passo.
                stage.addEventListener('keyup', (e) => {
                    if (e.key !== 'Escape') {
                        e.stopPropagation();
                    }
                });
                // O modal do Bootstrap puxa o foco de volta: sem isto não dá para digitar na simulação.
                stage.addEventListener('focusin', (e) => e.stopPropagation());
                document.body.append(stage);
            }

            const el = inStage(stage, anchor);
            stage.hidden = !el;
            stage.querySelectorAll('[data-tour-scene]').forEach((scene) => {
                scene.hidden = !scene.contains(el);
            });

            return el;
        };

        // O que está na página vale mais que o exemplo; a simulação some quando o passo é da página.
        const target = (step) => {
            const el = find(step.anchor, tour);

            if (!el) {
                return simulate(step.anchor);
            }

            if (stage) {
                stage.hidden = true;
            }

            return el;
        };

        current = driver({
            popoverClass: 'ops-tour',
            animate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
            allowClose: true,
            overlayClickBehavior: () => {}, // clique fora não fecha: sair é pelo "Pular" ou Esc
            disableActiveInteraction: true,
            showProgress: steps.length > 1,
            progressText: '{{current}} de {{total}}',
            nextBtnText: 'Próximo',
            prevBtnText: 'Voltar',
            doneBtnText: 'Entendi',
            stagePadding: 6,
            stageRadius: 10,
            steps: steps.map((step) => ({
                element: () => {
                    const el = target(step);
                    const group = el && closedGroup(el);

                    if (group) {
                        group.open = true;
                    }

                    // A janela inteira é recortada rente à borda; um ponto dela ganha uma folga.
                    current.setConfig({ ...current.getConfig(), stagePadding: step.window ? 0 : 6, stageRadius: step.window ? 14 : 10 });

                    return (step.window && windowOf(el)) || el;
                },
                disableActiveInteraction: Boolean(find(step.anchor, tour)), // só a simulação aceita clique e digitação
                popover: { title: step.title, description: step.text, side: step.side, align: 'start' },
            })),
            onPopoverRender: (popover, { state }) => {

                // A posição é calculada logo depois daqui, com este lado.
                state.activeStep.popover.side = beside(popover.wrapper, state.activeElement) ? 'right' : steps[state.activeIndex ?? 0].side;
                reached = Math.max(reached, (state.activeIndex ?? 0) + 1);
                popover.wrapper.addEventListener('focusin', (e) => e.stopPropagation());

                // A restrição do passo (o que é obrigatório, quem pode, quando não aparece) vem destacada.
                const { rule } = steps[state.activeIndex ?? 0];

                if (rule) {
                    const note = document.createElement('p');
                    note.className = 'ops-tour-rule';
                    note.textContent = rule;
                    popover.description.after(note);
                }

                if (reached < steps.length) {
                    const skip = document.createElement('button');
                    skip.type = 'button';
                    skip.className = 'ops-tour-skip';
                    skip.textContent = 'Pular';
                    skip.addEventListener('click', () => current?.destroy());
                    popover.footerButtons.prepend(skip);
                }
            },
            onDestroyed: () => {
                save(tour, reached >= steps.length ? 'done' : 'skipped', reached);
                stage?.remove();
                tour.auto = false;
                list.querySelector(`[data-tour-run="${CSS.escape(tour.key)}"] [data-tour-new]`).hidden = true;
                offer();
                current = null;

                // Abriu sozinho: em seguida mostra onde rever, mesmo se a pessoa pulou.
                const help = tours.find((item) => item.key === 'tutoriais' && item.auto);

                if (!alone && help && !busy()) {
                    run(help);
                }
            },
        });

        current.drive();

        return true;
    };

    const list = page.querySelector('[data-tour-list]');
    document.body.append(list);
    list.addEventListener('focusin', (e) => e.stopPropagation());

    // Esc fecha só o tutorial ou a lista, não o modal que está por baixo.
    window.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && (current || list.classList.contains('show'))) {
            e.stopImmediatePropagation();

            if (!current) {
                window.bootstrap.Offcanvas.getOrCreateInstance(list).hide();
            }
        }
    }, true);

    // Só entra na lista o tutorial que tem passo para esta tela e este usuário.
    const offer = () => {
        const modal = openModal();
        page.hidden = false; // o próprio "?" é âncora: precisa estar à vista para ser contado
        let any = false;

        tours.forEach((tour) => {
            const total = Boolean(modal) === Boolean(tour.modal) ? available(tour).length : 0; // no modal, só os dele
            const card = list.querySelector(`[data-tour-run="${CSS.escape(tour.key)}"]`);
            card.hidden = !total;
            card.querySelector('[data-tour-count]').textContent = total === 1 ? '1 passo' : `${total} passos`;
            any = any || total > 0;
        });
        page.hidden = !modal && !any;

        list.querySelectorAll('[data-tour-topic]').forEach((topic) => {
            topic.hidden = !topic.querySelector('[data-tour-run]:not([hidden])');
        });
        const fresh = list.querySelector('[data-tour-run]:not([hidden]) [data-tour-new]:not([hidden])');

        if (!modal) {
            page.querySelector('[data-tour-dot]').hidden = !fresh;

            return;
        }

        // O "?" do topo fica coberto: o modal ganha o dele no cabeçalho. Sempre por último, para o Livewire não confundir com o "fechar".
        const header = modal.querySelector('.modal-header');
        let help = header?.querySelector('[data-tour-open]');

        if (header && any && !help) {
            help = page.querySelector('[data-tour-open]').cloneNode(true);
            delete help.dataset.tour;
            help.title = 'Tutoriais desta janela';
            help.setAttribute('aria-label', help.title);
            header.append(help);
        }

        if (help) {
            help.querySelector('[data-tour-dot]').hidden = !fresh;
        }
    };

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-tour-open]')) {
            offer();
            list.querySelector('#tour-list-title').textContent = openModal() ? 'Tutoriais desta janela' : 'Tutoriais desta tela';
            window.bootstrap.Offcanvas.getOrCreateInstance(list).show();
        }
    });
    list.addEventListener('click', (e) => {
        const tour = tours.find((item) => item.key === e.target.closest('[data-tour-run]')?.dataset.tourRun);

        if (tour) {
            // Começa depois que o painel sai, senão ele prende o foco e cobre o destaque.
            list.addEventListener('hidden.bs.offcanvas', () => run(tour), { once: true });
            window.bootstrap.Offcanvas.getOrCreateInstance(list).hide();
        }
    });
    offer();

    // Abre sozinho quando a tela assenta; espera até 1 minuto se houver modal aberto.
    let tries = 0;
    const auto = () => {
        if (tours.every((tour) => tour.modal || !tour.auto) || current) {
            return;
        }

        if (busy()) {
            if (++tries < 60) {
                setTimeout(auto, 1000);
            }

            return;
        }

        tours.some((tour) => !tour.modal && tour.auto && run(tour, false));
    };
    setTimeout(auto, 900);

    // Pedido da busca de telas (Ctrl+K): começa aqui se servir a esta página; preventDefault avisa que começou.
    document.addEventListener('tour:run', (e) => {
        const tour = tours.find((item) => item.key === e.detail.key);

        if (tour && run(tour)) {
            e.preventDefault();
        }
    });

    // Veio da busca em outra tela: ?tutorial=<chave>. Sai do endereço para não recomeçar ao recarregar.
    const url = new URL(window.location.href);
    const wanted = tours.find((item) => item.key === url.searchParams.get('tutorial'));

    if (url.searchParams.has('tutorial')) {
        url.searchParams.delete('tutorial');
        window.history.replaceState(window.history.state, '', url);
    }

    if (wanted) {
        setTimeout(() => run(wanted), 600);
    }

    // Modal que acabou de abrir: põe o "?" e, se houver novidade que a pessoa não viu, começa.
    let modalTimer = null;
    const modalOpened = () => {
        clearTimeout(modalTimer);

        if (!openModal()) {
            return;
        }

        offer();
        modalTimer = setTimeout(() => {
            if (!current && !document.querySelector('.offcanvas.show, .swal2-container')) {
                tours.some((tour) => tour.modal && tour.auto && run(tour));
            }
        }, 500);
    };
    document.addEventListener('shown.bs.modal', modalOpened);
    document.addEventListener('hidden.bs.modal', offer);

    // O Livewire redesenha a tela: reposiciona o destaque e, se o elemento foi trocado, aponta para o novo.
    window.Livewire?.hook('message.processed', () => {
        offer();
        modalOpened();

        if (!current?.isActive()) {
            return;
        }

        // O modal fechou no meio do tutorial: ele acaba junto.
        if (modalOf && !openModal()) {
            current.destroy();

            return;
        }

        const active = current.getActiveElement();

        if (active && !active.isConnected) {
            current.moveTo(current.getActiveIndex());
        } else {
            current.refresh();
        }
    });
};

window.addEventListener('load', () => {
    const page = document.querySelector('[data-tour-page]');

    if (page) {
        start(page);
    }
});
