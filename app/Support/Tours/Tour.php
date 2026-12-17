<?php

namespace App\Support\Tours;

use Illuminate\Support\Carbon;

/** Um tutorial: onde aparece, até quando abre sozinho e os passos. Declarado no TourRegistry. */
final class Tour
{
    /**
     * @param string $topic tema que agrupa os tutoriais na lista do "?" (constantes do TourRegistry)
     * @param string $summary o que a pessoa aprende, em uma frase (lista do "?")
     * @param list<string>                                                                           $routes  rotas em que aparece ('*' = todas)
     * @param list<array{anchor: string, title: string, text: string, rule?: string, side?: string, needs?: string}> $steps   `anchor` = valor de `data-tour` na tela ou na simulação
     * @param string|null                                                                            $until   último dia em que abre sozinho; null = nunca abre sozinho, só pela lista do "?"
     * @param int                                                                                    $version suba quando o recurso mudar: reaparece para todos
     * @param string|null $modal nome do modal (`data-tour-modal`, ou `tour` no <x-ops.modal>): abre quando ele abrir, e os passos ficam dentro dele
     * @param array{title: string, text: string}|null $intro o que é o modal: primeiro passo, com ele inteiro à vista (na simulação, é o `intro` da cena)
     */
    public function __construct(
        public readonly string $key,
        public readonly string $topic,
        public readonly string $title,
        public readonly string $summary,
        public readonly array $routes,
        public readonly ?string $until,
        public readonly array $steps,
        public readonly int $version = 1,
        public readonly ?string $modal = null,
        public readonly ?array $intro = null,
    ) {
    }

    /** Simulação do tutorial (obra fictícia, formulário e encerramento), se houver: resources/views/tours/<chave>.blade.php. */
    public function demoView(): ?string
    {
        return view()->exists('tours.' . $this->key) ? 'tours.' . $this->key : null;
    }

    public function isFresh(): bool
    {
        return $this->until !== null && Carbon::parse($this->until)->endOfDay()->isFuture();
    }
}
