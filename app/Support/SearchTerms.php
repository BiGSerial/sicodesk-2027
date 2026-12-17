<?php

namespace App\Support;

/** Palavras de um texto livre que servem para achar coisa parecida: as curtas e as que aparecem em todo chamado só trazem ruído. */
final class SearchTerms
{
    private const COMMON = ['quando', 'depois', 'antes', 'ainda', 'sempre', 'nenhum', 'nenhuma', 'mesmo', 'mesma', 'sobre', 'estava', 'estou', 'aparece', 'apareceu', 'acontece', 'aconteceu',
        'mensagem', 'sistema', 'sicode', 'problema', 'consigo', 'funciona', 'botão', 'clico', 'clicar', 'minha', 'todos', 'todas', 'porque', 'preciso'];

    public static function from(string $text): string
    {
        preg_match_all('/[\p{L}\d]{5,}/u', mb_strtolower($text), $words);

        return implode(' ', array_slice(array_unique(array_diff($words[0], self::COMMON)), 0, 20));
    }
}
