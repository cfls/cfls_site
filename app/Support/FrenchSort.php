<?php

namespace App\Support;

use Collator;

/**
 * Orden alfabético francés (fr-BE), como en un diccionario. Única fuente de
 * verdad del orden: en PHP se compara con key() y en MySQL con la columna
 * sort_key, que guarda ese mismo key(). El front-end la replica en
 * resources/js/frenchSort.js.
 *
 * - Ignora mayúsculas, acentos, guiones, apóstrofos y aclaraciones entre
 *   paréntesis: "Petit (hiérarchie)" < "Petite-fille" < "Petit-fils".
 * - El espacio separa palabras y una palabra corta va primero:
 *   "Ce n'est rien" < "Célibataire".
 * - Los números se comparan por valor: "Leçon 2" < "Leçon 10".
 * - Los empates se deshacen con el título completo, así las variantes
 *   ("Été (main gauche)", "Été (main droite)") también quedan ordenadas.
 */
class FrenchSort
{
    /** Tamaño de la columna sort_key. */
    public const KEY_LENGTH = 1024;

    private static ?Collator $collator = null;

    /** Texto que decide el orden alfabético: sin paréntesis, guiones ni apóstrofos. */
    public static function normalize(?string $text): string
    {
        $text = (string) $text;

        $plain = preg_replace('/\([^()]*\)/u', ' ', $text);                // aclaraciones
        $plain = preg_replace("/['’ʼ`´\-‐‑–—]/u", '', $plain);           // apóstrofos y guiones
        $plain = trim(preg_replace('/\s+/u', ' ', $plain));

        return $plain !== '' ? $plain : trim($text);
    }

    /**
     * Clave binaria: comparar dos claves con strcmp (o ORDER BY sobre VARBINARY)
     * da el orden francés. Las claves ICU no contienen bytes nulos, así que el
     * "\0" separa sin ambigüedad el orden principal del desempate.
     */
    public static function key(?string $text): string
    {
        $collator = self::collator();

        $key = $collator->getSortKey(self::normalize($text))
            . "\0"
            . $collator->getSortKey(trim((string) $text));

        return substr($key, 0, self::KEY_LENGTH);
    }

    public static function compare(?string $a, ?string $b): int
    {
        return strcmp(self::key($a), self::key($b)) <=> 0;
    }

    private static function collator(): Collator
    {
        if (! self::$collator) {
            self::$collator = new Collator('fr_BE');
            self::$collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);
        }

        return self::$collator;
    }
}
