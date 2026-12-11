<?php

use App\Support\FrenchSort;

function frenchSorted(array $words): array
{
    shuffle($words);
    usort($words, [FrenchSort::class, 'compare']);

    return $words;
}

it('ordena como un diccionario francés', function () {
    $expected = ['Père', 'Petit (hiérarchie)', 'Petite-fille', 'Petit-fils', 'Poisson', "Quelqu'un"];

    expect(frenchSorted($expected))->toBe($expected);
});

it('ignora los acentos', function () {
    $expected = ['Eau', 'École', 'Écouter', 'Effacer', 'Élève', 'Être', 'Évier', 'Noël', 'Nœud', 'Noir'];

    expect(frenchSorted($expected))->toBe($expected);
});

it('ignora mayúsculas y minúsculas', function () {
    expect(frenchSorted(['banane', 'Abricot', 'CERISE']))->toBe(['Abricot', 'banane', 'CERISE']);
});

it('ignora los guiones', function () {
    $expected = ['Grand', 'Grande', 'Grandeur', 'Grandir', 'Grand-mère', 'Grand-père'];

    expect(frenchSorted($expected))->toBe($expected);
});

it('ignora los apóstrofos, rectos y tipográficos', function () {
    expect(frenchSorted(['Signer', "S'il vous plaît", 'Sœur', 'Sourd']))->toBe(['Signer', "S'il vous plaît", 'Sœur', 'Sourd'])
        ->and(frenchSorted(['Aussi', 'Aujourd’hui']))->toBe(['Aujourd’hui', 'Aussi']);
});

it('pone primero la palabra corta cuando hay espacios', function () {
    $expected = ["Ce n'est pas grave", "Ce n'est rien", 'Célibataire', 'Commencer'];

    expect(frenchSorted($expected))->toBe($expected);
});

it('ignora las aclaraciones entre paréntesis', function () {
    expect(FrenchSort::normalize('Petit (hiérarchie)'))->toBe('Petit')
        ->and(FrenchSort::normalize('Été (2 mains) (2)'))->toBe('Été')
        ->and(FrenchSort::normalize('(Pause)'))->toBe('(Pause)');

    expect(frenchSorted(['Pomme', 'Petit (hiérarchie)', 'Petite']))->toBe(['Petit (hiérarchie)', 'Petite', 'Pomme']);
});

it('ordena las variantes de una misma palabra entre sí', function () {
    $expected = ['Été', 'Été (1)', 'Été (2)', 'Été (main droite)', 'Été (main gauche)', 'Étoile'];

    expect(frenchSorted($expected))->toBe($expected);
});

it('compara los números por su valor', function () {
    $expected = ['Leçon 1', 'Leçon 2', 'Leçon 10', 'Leçon 21'];

    expect(frenchSorted($expected))->toBe($expected);
});

it('no modifica el texto original', function () {
    $words = ["Quelqu'un", 'Petit-fils', 'École'];
    $copy = $words;

    usort($copy, [FrenchSort::class, 'compare']);

    expect($copy)->toEqualCanonicalizing($words);
});

it('da claves que MySQL puede ordenar byte a byte', function () {
    $words = ['Père', 'Petit (hiérarchie)', 'Petite-fille', 'Petit-fils', 'Poisson', "Quelqu'un"];
    $keys = array_map([FrenchSort::class, 'key'], $words);
    $sorted = $keys;
    sort($sorted, SORT_STRING);

    expect($sorted)->toBe($keys)
        ->and(max(array_map('strlen', $keys)))->toBeLessThanOrEqual(FrenchSort::KEY_LENGTH);
});
