import { getDefaultCSSDataProvider } from 'vscode-css-languageservice';

const properties = getDefaultCSSDataProvider().provideProperties().map(({ name }) => name);

/** Returns the property a typo was probably meant to be. The checker has its own guess, but for "felx" that's "fill". */
export function suggest(typo) {
    const limit = Math.min(3, typo.length / 2);

    const [closest] = properties
        .filter((name) => Math.abs(name.length - typo.length) <= limit)
        .map((name) => ({ name, edits: countEdits(typo.toLowerCase(), name) }))
        .filter(({ edits }) => edits <= limit)
        .sort((a, b) => a.edits - b.edits);

    return closest?.name;
}

/** Counts the letters to add, remove, replace or swap to turn one word into the other. */
function countEdits(from, to) {
    const edits = [Array.from({ length: to.length + 1 }, (_, index) => index)];

    for (let i = 1; i <= from.length; i++) {
        edits[i] = [i];

        for (let j = 1; j <= to.length; j++) {
            const isSwapped = from[i - 1] === to[j - 2] && from[i - 2] === to[j - 1];

            edits[i][j] = Math.min(
                edits[i - 1][j] + 1,
                edits[i][j - 1] + 1,
                edits[i - 1][j - 1] + (from[i - 1] === to[j - 1] ? 0 : 1),
                isSwapped ? edits[i - 2][j - 2] + 1 : Infinity,
            );
        }
    }

    return edits[from.length][to.length];
}
