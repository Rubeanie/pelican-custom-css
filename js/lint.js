import { DiagnosticSeverity, getCSSLanguageService, TextDocument } from 'vscode-css-languageservice';
import { suggest } from './suggest.js';

const service = getCSSLanguageService();

// Leave out advice on style
service.configure({
    lint: { emptyRules: 'ignore', vendorPrefix: 'ignore', propertyIgnoredDueToDisplay: 'ignore' },
});

/** Returns the mistakes as [{ from, to, message, hint, fix }], up to the first syntax error. */
export function lint(css) {
    const document = TextDocument.create('custom.css', 'css', 1, css);

    const mistakes = service.doValidation(document, service.parseStylesheet(document)).map((diagnostic) => {
        let from = document.offsetAt(diagnostic.range.start);
        let to = document.offsetAt(diagnostic.range.end);
        const isError = diagnostic.severity === DiagnosticSeverity.Error;
        const message = diagnostic.message[0].toUpperCase() + diagnostic.message.slice(1);

        const next = diagnostic.code === 'css-semicolonexpected' ? findNextDeclaration(css, from) : undefined;

        if (next !== undefined) {
            const word = findWordBefore(css, next);

            // If it's there, an unclosed quote or bracket swallowed it, which has an error of its own
            if (!word.text.endsWith(';')) {
                return { ...word, message: 'Missing ; at the end', fix: `${word.text};`, isError };
            }
        }

        if (from === to || (diagnostic.code === 'css-rparentexpected' && css[from] !== ';')) {
            ({ from, to } = findWordBefore(css, from));
        }

        return { from, to, message, isError, isTypo: diagnostic.code === 'unknownProperties' };
    });

    // Ours come first where both found something, because they say more
    const sorted = [...findSyntaxErrors(css), ...mistakes].sort((a, b) => a.from - b.from);
    // What follows a syntax error is often only a result of it
    const firstError = sorted.findIndex(({ isError }) => isError);

    return sorted
        .slice(0, firstError + 1 || undefined)
        .slice(0, 20) // editor.blade.php counts on this
        .map((mistake) => (mistake.isTypo ? addSuggestion(css, mistake) : mistake));
}

function addSuggestion(css, mistake) {
    const fix = suggest(css.slice(mistake.from, mistake.to));

    return fix ? { ...mistake, fix, hint: `Did you mean '${fix}'?` } : mistake;
}

/** A missing semicolon is noticed at the colon of the next property, or at the start of the next line. */
function findNextDeclaration(css, position) {
    const before = css.slice(0, position);

    if (css[position] === ':') {
        return trimComments(before).replace(/(?<![\w-])[\w-]+$/, '').length;
    }

    return before.split('\n').at(-1).trim() === '' ? position : undefined;
}

/** Something missing is only noticed at what comes next, so this finds the word before that, skipping comments. */
function findWordBefore(css, position) {
    const before = trimComments(css.slice(0, position));
    const text = before.split(/[\s:]/).at(-1);

    return { text, from: before.length - text.length, to: before.length };
}

/** Removes the comments and spaces at the end. */
function trimComments(css) {
    return css.replace(/(?:\s*\/\*(?:[^*]|\*(?!\/))*\*\/)+\s*$/, '').trimEnd();
}

// Strings, url()s, escapes and finished comments match first, so nothing inside them counts.
// A // comment ends before a } that closes something else, or a real comment.
const TOKENS =
    /"(?:[^"\\\n]|\\[^])*"|'(?:[^'\\\n]|\\[^])*'|\burl\((?:[^"'()\\]|\\[^])*\)|\\[^]|\/\*(?:[^]*?\*\/)?|(?<!:)\/\/(?:\{[^{}\n]*\}|(?!\/\*|\*\/)[^{}\n])*|\*\/(?!\*)|\}\s*;|[{}"']/gi;

/** Finds errors that make browsers drop CSS but that the checker misses, or reports far from where they are. */
function findSyntaxErrors(css) {
    const open = [];

    for (const { 0: token, index: from } of css.matchAll(TOKENS)) {
        const error = (message, fix) => ({ from, to: from + token.length, message, fix, isError: true });

        if (token === '{') {
            open.push(error('This { is never closed'));
        } else if (token.startsWith('}')) {
            open.pop();

            // Harmless inside a rule, but between rules it takes the next one with it
            if (token.endsWith(';') && open.length === 0) {
                return [error('The ; after } makes browsers skip the next rule', '}')];
            }
        } else if (token.startsWith('//')) {
            return [error('Comments need /* */ in CSS', `/* ${token.slice(2).trim()} */`)];
        } else if (token === '*/') {
            return [error('This */ has no /* before it')];
        } else if (['/*', '"', "'"].includes(token)) {
            return [error(`This ${token} is never closed`)];
        } else if (/^\/\*[^]*\n[ \t]*\/\*/.test(token)) {
            // It ran on into the next comment, and took the rules in between with it
            return [{ ...error('This /* is never closed'), to: from + 2 }];
        }
    }

    return open.slice(-1);
}
