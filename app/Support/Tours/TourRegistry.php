<?php

namespace App\Support\Tours;

/**
 * Tutoriais do SICODESK, no padrão da família SICODE (docs/TUTORIAIS.md). Todo recurso novo entra aqui: uma entrada, `data-tour="…"`
 * nos elementos da tela e, se a tela tiver lista ou formulário, a simulação em resources/views/tours/<chave>.blade.php.
 *
 * - Passo cujo elemento não está na tela vem da simulação (chamado fictício, nada é gravado); se também não estiver lá, é pulado. Sem
 *   nenhum passo o tutorial não aparece. Por isso um só serve a vários perfis.
 * - `demo.*` = passo que só existe na simulação. `needs` = só vale se essa âncora existir na página.
 * - Os itens do menu lateral já têm âncora: `nav.<chave do item>`.
 * - `rule` = a restrição do passo (obrigatório, quem pode, quando o botão não aparece). Só regra que existe no código.
 * - Toda janela começa por um passo com ela inteira: `intro:` no modal, `intro` da <x-tour.scene> na simulação.
 * - `modal:` = tutorial de um modal: abre quando ele abre e só olha dentro dele.
 */
class TourRegistry
{
    public const TOPIC_TICKETS = 'Chamados';

    public const TOPIC_WORK = 'Atendimento';

    public const TOPIC_MANAGE = 'Gestão';

    public const TOPIC_ADMIN = 'Administração';

    public const TOPIC_HELP = 'Em todas as telas';

    /** Tutorial do próprio "?": em todas as telas, abre em seguida ao primeiro tutorial da pessoa. */
    public const HELP = 'tutoriais';

    /** Telas que abrem os modais de ação do chamado. */
    private const TICKET_SCREENS = ['management.triage', 'management.queue', 'management.board', 'work.stack', 'tickets.show'];

    /** Último dia em que as novidades desta versão abrem sozinhas. */
    private const LAUNCH = '2027-06-30';

    /** @return list<Tour> */
    public function all(): array
    {
        return [
            new Tour('abrir-chamado', self::TOPIC_TICKETS, 'Como abrir um chamado', 'Escolha o assunto, a unidade e conte o que precisa.', ['tickets.create'], self::LAUNCH, [
                ['anchor' => 'abrir.categoria', 'title' => 'Sobre o que é?', 'text' => 'Escolha a categoria e, em seguida, a subcategoria. Isso leva o chamado direto para a equipe certa.', 'rule' => 'A subcategoria é obrigatória quando a categoria tem subcategorias. O sub-tópico é opcional.'],
                ['anchor' => 'abrir.unidade', 'title' => 'Unidade afetada', 'text' => 'Diga qual unidade sente o problema. Pode ser diferente da sua.', 'rule' => 'É obrigatória.'],
                ['anchor' => 'abrir.descricao', 'title' => 'Conte o que precisa', 'text' => 'Resuma em uma frase e dê os detalhes. Algumas categorias fazem perguntas próprias, como o escopo de um pedido de desenvolvimento.', 'rule' => 'Resumo com pelo menos 8 letras e detalhes com pelo menos 15. As perguntas marcadas como obrigatórias precisam de resposta.'],
                ['anchor' => 'abrir.anexos', 'title' => 'Anexe o que ajudar', 'text' => 'Cole um print com Ctrl+V, arraste arquivos ou clique para escolher: telas, fluxos, planilhas.', 'rule' => 'Até 10 arquivos de 20 MB cada. Algumas categorias exigem pelo menos um anexo.'],
                ['anchor' => 'abrir.enviar', 'title' => 'Envie', 'text' => 'Escolha o quanto isso atrapalha e envie. Você é avisado a cada passo e acompanha tudo em Meus chamados.', 'side' => 'top', 'rule' => 'O impacto vira a prioridade sugerida; quem decide a prioridade é o gestor.'],
            ]),

            new Tour('meus-chamados', self::TOPIC_TICKETS, 'Como acompanhar seus chamados', 'Onde está cada pedido e o que depende de você.', ['tickets.mine'], self::LAUNCH, [
                ['anchor' => 'lista.chamado', 'title' => 'Abra o chamado', 'text' => 'Clique no número para ver a ficha: etapas, conversa, anexos e histórico.'],
                ['anchor' => 'demo.jornada', 'title' => 'Veja em que etapa está', 'text' => 'A ficha mostra as cinco etapas: aberto, triagem, atendimento, validação e concluído.'],
                ['anchor' => 'demo.conversa', 'title' => 'Responda por aqui', 'text' => 'Se a equipe perguntar algo, o prazo para até você responder. Pode anexar arquivos.', 'rule' => 'Enquanto a equipe espera a sua resposta, o prazo fica parado.'],
                ['anchor' => 'demo.validar', 'title' => 'Confirme a solução', 'text' => 'Quando a solução chegar, confirme ou diga o que ainda falta.', 'rule' => 'Sem resposta, o chamado é concluído sozinho depois de alguns dias úteis. Concluído, ainda pode ser reaberto por um tempo.'],
            ]),

            new Tour('ficha-chamado', self::TOPIC_TICKETS, 'A ficha do chamado', 'Etapas, conversa e o que você pode fazer.', ['tickets.show'], self::LAUNCH, [
                ['anchor' => 'chamado.jornada', 'title' => 'As etapas', 'text' => 'Mostra onde o chamado está. Pausas, como esperar uma resposta, aparecem na etapa em que ele parou.', 'side' => 'bottom'],
                ['anchor' => 'chamado.acoes', 'title' => 'O que você pode fazer', 'text' => 'Só aparecem as ações que cabem a você agora.', 'side' => 'bottom', 'rule' => 'As ações mudam com a situação e o seu perfil.'],
                ['anchor' => 'chamado.conversa', 'title' => 'Converse', 'text' => 'Mensagens e anexos ficam aqui. A equipe pode deixar notas internas, que o solicitante não vê.', 'rule' => 'A conversa fecha quando o chamado termina. Cada arquivo pode ter até 20 MB.'],
                ['anchor' => 'chamado.historico', 'title' => 'Histórico', 'text' => 'Tudo o que aconteceu, com quem fez e quando. Não pode ser alterado.', 'side' => 'left'],
            ]),

            new Tour('pilha', self::TOPIC_WORK, 'Como atender pela sua pilha', 'Seus chamados e os livres da sua equipe.', ['work.stack'], self::LAUNCH, [
                ['anchor' => 'nav.stack', 'title' => 'Sua pilha', 'text' => 'O número ao lado mostra quantos chamados estão com você.'],
                ['anchor' => 'pilha.visao', 'title' => 'Comigo ou livres', 'text' => '"Livres da minha equipe" mostra os chamados já triados das suas equipes que ainda não têm responsável.', 'side' => 'bottom', 'rule' => 'Só aparecem chamados das equipes em que você está cadastrado, ou sem equipe.'],
                ['anchor' => 'lista.acoes', 'title' => 'Assuma e entregue', 'text' => 'Use o botão da linha: assumir, iniciar, pedir informação ou entregar a solução.', 'side' => 'left', 'rule' => 'Assumir pode ser desligado pela administração. Entregar pede a causa raiz e o que foi feito.'],
            ]),

            new Tour('triagem', self::TOPIC_MANAGE, 'Como triar', 'Confira a categoria, defina prioridade, dificuldade e quem atende.', ['management.triage'], self::LAUNCH, [
                ['anchor' => 'nav.triage', 'title' => 'O que chegou', 'text' => 'Chamados novos esperam a sua triagem. O prazo de triagem também conta.'],
                ['anchor' => 'lista.acoes', 'title' => 'Triar', 'text' => 'Abra a triagem na linha do chamado.', 'side' => 'left', 'rule' => 'Só o gestor das unidades do chamado pode triar.'],
            ]),

            new Tour('modal-triagem', self::TOPIC_MANAGE, 'Como preencher a triagem', 'Categoria, equipe, prioridade, dificuldade e responsável.', self::TICKET_SCREENS, self::LAUNCH, [
                ['anchor' => 'triagem.classificacao', 'title' => 'Confira a classificação', 'text' => 'Corrija a categoria se o solicitante escolheu outra. A equipe que executa vem sugerida pela categoria.', 'side' => 'bottom', 'rule' => 'A categoria é obrigatória. A subcategoria também, quando existir.'],
                ['anchor' => 'triagem.prioridade', 'title' => 'Prioridade', 'text' => 'Ela define o prazo de solução.', 'side' => 'bottom'],
                ['anchor' => 'triagem.dificuldade', 'title' => 'Dificuldade', 'text' => 'Vira os pontos do chamado, que deixam os relatórios justos com quem pega o mais difícil.', 'side' => 'top', 'rule' => 'É obrigatória. Mudar depois exige motivo.'],
                ['anchor' => 'triagem.responsavel', 'title' => 'Quem atende', 'text' => 'Quem é da equipe do chamado aparece primeiro, com a carga atual. Sem ninguém, o chamado fica livre na fila.', 'side' => 'top', 'rule' => 'Com mais de uma pessoa, a participação precisa somar 100%.'],
            ], modal: 'triagem', intro: ['title' => 'Triagem', 'text' => 'Nesta janela você confere o pedido e decide como ele será atendido.']),

            new Tour('modal-entregar', self::TOPIC_WORK, 'Como entregar a solução', 'A causa, o que foi feito e o artigo.', self::TICKET_SCREENS, self::LAUNCH, [
                ['anchor' => 'entregar.causa', 'title' => 'A causa', 'text' => 'Escolha a causa raiz e explique o que causou. Isso alimenta o painel analítico.', 'side' => 'bottom', 'rule' => 'Causa raiz e explicação são obrigatórias.'],
                ['anchor' => 'entregar.solucao', 'title' => 'O que foi feito', 'text' => 'Escreva para o solicitante: ele lê este texto e confirma se resolveu.', 'side' => 'top', 'rule' => 'É obrigatório.'],
                ['anchor' => 'entregar.artigo', 'title' => 'Vire conhecimento', 'text' => 'Marque para criar um rascunho de artigo na base de conhecimento, revisado antes de publicar.', 'side' => 'top'],
            ], modal: 'entregar', intro: ['title' => 'Entregar solução', 'text' => 'Nesta janela você conta o que causou o problema e o que foi feito.']),

            new Tour('fila', self::TOPIC_MANAGE, 'Como organizar a fila', 'Filtre por equipe e arraste para mudar a ordem.', ['management.queue'], self::LAUNCH, [
                ['anchor' => 'lista.filtros', 'title' => 'Filtre', 'text' => 'Por categoria, equipe, prioridade, responsável e unidade.', 'side' => 'bottom'],
                ['anchor' => 'lista.arrastar', 'title' => 'Arraste para ordenar', 'text' => 'A ordem da fila é a ordem em que a equipe atende.', 'side' => 'right', 'rule' => 'Só o gestor muda a ordem. O prazo não muda com a ordem.'],
                ['anchor' => 'lista.acoes', 'title' => 'Ações da linha', 'text' => 'Atribuir, reclassificar, mudar prioridade, pausar ou rejeitar.', 'side' => 'left', 'rule' => 'Mudar prioridade, reclassificar e rejeitar pedem o motivo.'],
            ]),

            new Tour('quadro', self::TOPIC_MANAGE, 'Como usar o quadro', 'Arraste os cartões entre as colunas.', ['management.board'], self::LAUNCH, [
                ['anchor' => 'quadro.coluna', 'title' => 'Arraste para mudar a situação', 'text' => 'Solte o cartão em outra coluna. Se a passagem pedir dados, como a triagem ou a solução, o formulário abre sozinho.', 'side' => 'right', 'rule' => 'Só vale a passagem que o seu perfil pode fazer. Chamado triado não volta para Novo.'],
                ['anchor' => 'quadro.coluna', 'title' => 'Arraste para ordenar', 'text' => 'Dentro da coluna, arrastar muda a ordem em que a equipe atende.', 'side' => 'right', 'rule' => 'Só o gestor muda a ordem.'],
            ]),

            new Tour('painel', self::TOPIC_MANAGE, 'Como ler o painel analítico', 'Números, cliques que aprofundam e o Excel.', ['reports.overview'], self::LAUNCH, [
                ['anchor' => 'painel.numeros', 'title' => 'Os números principais', 'text' => 'Em aberto é a situação de agora. Os outros são do período, comparados com o período anterior de mesmo tamanho.', 'side' => 'bottom'],
                ['anchor' => 'painel.filtros', 'title' => 'Recorte', 'text' => 'Escolha o período e os filtros. Os números se atualizam sozinhos a cada minuto.', 'side' => 'bottom'],
                ['anchor' => 'painel.catalogo', 'title' => 'Clique para aprofundar', 'text' => 'Clique numa barra para ver a categoria por dentro: subcategorias e depois sub-tópicos. As equipes e as unidades também filtram ao clicar.', 'side' => 'right'],
                ['anchor' => 'painel.chegada', 'title' => 'Quando chega', 'text' => 'Os dias e horários com mais chamados: ajuda a montar a escala.', 'side' => 'top'],
                ['anchor' => 'painel.excel', 'title' => 'Leve para o Excel', 'text' => 'Exporta todos os blocos com o recorte da tela.', 'side' => 'bottom'],
            ]),

            new Tour('catalogos', self::TOPIC_ADMIN, 'Como montar o catálogo', 'Categorias em três níveis, equipes e unidades.', ['admin.catalogs'], self::LAUNCH, [
                ['anchor' => 'catalogo.abas', 'title' => 'Os cadastros', 'text' => 'Categorias, equipes, unidades, causas, dificuldades e motivos de rejeição ficam todos aqui.', 'side' => 'bottom'],
                ['anchor' => 'catalogo.arvore', 'title' => 'Três níveis', 'text' => 'Categoria › subcategoria › sub-tópico. Os selos mostram o que cada item define; o resto vem do nível de cima.', 'rule' => 'No máximo três níveis. Item já usado não se apaga: desative.'],
                ['anchor' => 'catalogo.novo', 'title' => 'Crie', 'text' => 'Nova categoria aqui; subcategoria e sub-tópico pelo botão da própria linha.', 'side' => 'bottom'],
            ]),

            new Tour('modal-catalogo', self::TOPIC_ADMIN, 'Como configurar um item do catálogo', 'Equipe, natureza, anexo e perguntas próprias.', ['admin.catalogs'], self::LAUNCH, [
                ['anchor' => 'catalogo.icone', 'title' => 'Escolha o ícone', 'text' => 'Busque em português, como "impressora" ou "rede", e clique no ícone.', 'side' => 'bottom', 'needs' => 'catalogo.icone'],
                ['anchor' => 'catalogo.regras', 'title' => 'Regras do item', 'text' => 'A equipe que executa, a natureza sugerida, se exige anexo e se pede tela e código de erro.', 'side' => 'bottom', 'rule' => '"Herdar de cima" usa o que estiver definido no nível acima.'],
                ['anchor' => 'catalogo.perguntas', 'title' => 'Perguntas ao solicitante', 'text' => 'Ex.: num pedido de desenvolvimento, pergunte o objetivo e o escopo. Elas aparecem na abertura e ficam na ficha.', 'side' => 'top', 'rule' => 'Até 8 perguntas. Desligado, usa as do nível de cima.'],
            ], modal: 'catalogo-item', intro: ['title' => 'Item do catálogo', 'text' => 'Nesta janela você define o nome e as regras do item.']),

            new Tour('base-conhecimento', self::TOPIC_TICKETS, 'Como usar a base de conhecimento', 'Procure antes de abrir um chamado.', ['knowledge.index'], self::LAUNCH, [
                ['anchor' => 'kb.busca', 'title' => 'Procure', 'text' => 'Escreva o problema do seu jeito. Os artigos vêm de chamados já resolvidos.', 'side' => 'bottom'],
                ['anchor' => 'kb.artigo', 'title' => 'Leia e avalie', 'text' => 'Abra o artigo e diga se ajudou: os que não ajudam são revistos.', 'rule' => 'Alguns artigos são só para a equipe técnica.'],
            ]),

            new Tour('modal-pendencias', self::TOPIC_HELP, 'O aviso de pendências', 'O que venceu ou está para vencer com você.', ['*'], self::LAUNCH, [
                ['anchor' => 'pendencias.lista', 'title' => 'Vá direto resolver', 'text' => '"Abrir" leva direto ao chamado.', 'side' => 'top', 'rule' => 'Entra o que já venceu ou vence até o próximo dia útil, e o que espera a sua resposta.'],
                ['anchor' => 'pendencias.confirmar', 'title' => 'Confirme que viu', 'text' => 'Depois de confirmar, o aviso só volta no dia seguinte.', 'side' => 'top', 'rule' => 'Sem confirmar, ele reaparece em qualquer tela. Se você abrir uma pendência, ele espera 30 minutos.'],
            ], modal: 'pendencias', intro: ['title' => 'Suas pendências', 'text' => 'Esta janela abre todo dia enquanto houver algo vencido ou vencendo com você.']),

            new Tour('busca-telas', self::TOPIC_HELP, 'Como usar a busca', 'Ache uma tela, um chamado ou um tutorial.', ['*'], self::LAUNCH, [
                ['anchor' => 'busca.abrir', 'title' => 'Procure', 'text' => 'Clique na lupa ou aperte Ctrl+K em qualquer tela.', 'side' => 'bottom'],
                ['anchor' => 'demo.busca-digitar', 'title' => 'Escreva do seu jeito', 'text' => 'O nome da tela ou o número do chamado. Acento não atrapalha.', 'side' => 'bottom', 'rule' => 'Só aparecem as telas que você pode abrir.'],
                ['anchor' => 'demo.busca-resultado', 'title' => 'Escolha', 'text' => 'Use as setas e Enter, ou clique. Os tutoriais também aparecem.', 'side' => 'top'],
            ]),

            // Sempre o último. Não vence: serve também a quem entrar no sistema daqui a anos.
            new Tour(self::HELP, self::TOPIC_HELP, 'Onde ficam os tutoriais', 'Como rever um tutorial e saber o que há de novo.', ['*'], '2099-12-31', [
                ['anchor' => 'tour.ajuda', 'title' => 'Os tutoriais ficam aqui', 'text' => 'Clique no "?" em qualquer tela para ver ou rever os tutoriais dela. O ponto amarelo avisa que há algum novo.', 'side' => 'bottom'],
                ['anchor' => 'demo.tutoriais-lista', 'title' => 'Escolha na lista', 'text' => 'Ela vem separada por tema. O selo "Novo" marca o que você ainda não viu.'],
            ]),
        ];
    }

    public function find(string $key): ?Tour
    {
        foreach ($this->all() as $tour) {
            if ($tour->key === $key) {
                return $tour;
            }
        }

        return null;
    }

    /** @return list<Tour> */
    public function forRoute(?string $route): array
    {
        return array_values(array_filter($this->all(), fn (Tour $tour) => $route !== null && array_intersect([$route, '*'], $tour->routes) !== []));
    }
}
