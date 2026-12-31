import { DiagnosticSeverity, getCSSLanguageService, TextDocument } from 'vscode-css-languageservice';

const service = getCSSLanguageService();

/** Runs VS Code's check, and adds what it misses. Returns [{ from, to, message, hint, fixes, isError }], errors first. */
export function lint(css) {
    const document = TextDocument.create('custom.css', 'css', 1, css);
    const stylesheet = service.parseStylesheet(document);

    const diagnostics = service.doValidation(document, stylesheet).map((diagnostic) => ({
        diagnostic,
        from: document.offsetAt(diagnostic.range.start),
        to: document.offsetAt(diagnostic.range.end),
        isError: diagnostic.severity === DiagnosticSeverity.Error,
    }));

    const issues = untilFirstError(diagnostics).map((issue) => describe(css, issue));

    // Ours come first where both found something, because they say more
    return untilFirstError([...findSyntaxErrors(css), ...issues])
        .sort((a, b) => b.isError - a.isError)
        .slice(0, 20) // issues.blade.php and the texts in lang/ count on this
        .map(({ diagnostic, ...issue }) => {
            if (diagnostic?.code !== 'unknownProperties') {
                return issue;
            }

            const fixes = service
                .doCodeActions2(document, diagnostic.range, { diagnostics: [diagnostic] }, stylesheet)
                .map(({ edit }) => edit.documentChanges[0].edits[0].newText);

            return { ...issue, fixes, hint: fixes[0] && `Did you mean '${fixes[0]}'?` };
        });
}

/** What follows a syntax error is often only a result of it. */
function untilFirstError(issues) {
    const sorted = issues.sort((a, b) => a.from - b.from);
    const firstError = sorted.findIndex(({ isError }) => isError);

    return firstError < 0 ? sorted : sorted.slice(0, firstError + 1);
}

/** Words the issue, and moves it to where the mistake is instead of where it was noticed. */
function describe(css, { diagnostic, from, to, isError }) {
    const next = diagnostic.code === 'css-semicolonexpected' ? findNextDeclaration(css, from) : undefined;

    if (next !== undefined) {
        const { text, ...range } = findWordBefore(css, next);

        // If it's there, an unclosed quote or bracket swallowed it, which has an error of its own
        if (!text.endsWith(';')) {
            return { ...range, message: 'Missing ; at the end', fixes: [`${text};`], isError };
        }
    }

    // Move it back to the last word, which can be lines away. A ) missing before a ; is already in the right place.
    if (from === to || (diagnostic.code === 'css-rparentexpected' && css[from] !== ';')) {
        ({ from, to } = findWordBefore(css, from));
    }

    const message = diagnostic.message[0].toUpperCase() + diagnostic.message.slice(1);

    return { diagnostic, from, to, message, fixes: [], isError };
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
    return css.replace(/\/\*[^]*?\*\//g, (comment) => ' '.repeat(comment.length)).trimEnd();
}

// Strings, url()s, escapes and finished comments match first, so nothing inside them counts.
// A // is only a comment at the start of something, not in a value like a//b or after a colon.
// It ends before a } that closes something else, or a real comment.
const TOKENS =
    /"(?:[^"\\\n]|\\[^])*"|'(?:[^'\\\n]|\\[^])*'|\burl\((?:[^"'()\\]|\\[^])*\)|\\[^]|\/\*(?:[^]*?\*\/)?|(?<![^\s;{}]|:\s*)\/\/(?:\{[^{}\n]*\}|(?!\/\*|\*\/)[^{}\n])*|\*\/(?!\*)|\}\s*;|[{}"']/gi;

/** Finds errors that make browsers drop CSS but that the checker misses, or reports far from where they are. */
function findSyntaxErrors(css) {
    const open = [];

    for (const { 0: token, index: from } of css.matchAll(TOKENS)) {
        const to = from + token.length;
        const error = (message, ...fixes) => ({ from, to, message, fixes, isError: true });

        if (token === '{') {
            open.push(error('This { is never closed'));
        } else if (token.startsWith('}')) {
            open.pop();

            // Harmless inside a rule or at the end, but between rules it takes the next one with it
            if (token.endsWith(';') && open.length === 0 && css.slice(to).trim()) {
                return [error('The ; after } makes browsers skip the next rule', '}')];
            }
        } else if (token.startsWith('//')) {
            return [error('Comments need /* */ in CSS', `/* ${token.slice(2).trim()} */`)];
        } else if (token === '*/') {
            return [error('This */ has no /* before it')];
        } else if (['/*', '"', "'"].includes(token)) {
            return [error(`This ${token} is never closed`)];
        } else if (/^\/\*[^{]*\{[^]*?\n[ \t]*\/\*/.test(token)) {
            // It ran on into the next comment, and took the rules in between with it
            return [{ ...error('This /* is never closed'), to: from + 2 }];
        }
    }

    return open.slice(-1);
}
