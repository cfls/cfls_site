// Orden alfabético francés (fr-BE), igual que App\Support\FrenchSort en PHP:
// ignora mayúsculas, acentos, guiones, apóstrofos y aclaraciones entre
// paréntesis; el espacio separa palabras; los números se comparan por valor.
// El back-end ya entrega las listas ordenadas: usar esto solo si se ordena
// en el navegador.

const collator = new Intl.Collator('fr-BE', { numeric: true });

export function normalizeFrench(text) {
    const original = String(text ?? '');
    const plain = original
        .replace(/\([^()]*\)/g, ' ')
        .replace(/['’ʼ`´\-‐‑–—]/g, '')
        .replace(/\s+/g, ' ')
        .trim();

    return plain !== '' ? plain : original.trim();
}

export function compareFrench(a, b) {
    return collator.compare(normalizeFrench(a), normalizeFrench(b))
        || collator.compare(String(a ?? '').trim(), String(b ?? '').trim());
}

export function sortFrench(items, by = (item) => item) {
    return [...items].sort((a, b) => compareFrench(by(a), by(b)));
}

window.sortFrench = sortFrench;
