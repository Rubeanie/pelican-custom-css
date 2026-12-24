import { getCSSLanguageService, TextDocument } from 'vscode-css-languageservice';

const service = getCSSLanguageService();

// Leave out advice on style
service.configure({
    lint: { emptyRules: 'ignore', vendorPrefix: 'ignore', propertyIgnoredDueToDisplay: 'ignore' },
});

// Strings, url()s, escapes and finished comments match first, so nothing inside them counts
const TOKENS = /"(?:[^"\\\n]|\\[^])*"|'(?:[^'\\\n]|\\[^])*'|\burl\((?:[^"'()\\]|\\[^])*\)|\\[^]|\/\*(?:[^]*?\*\/)?|\*\/(?!\*)|\}\s*;|[{}"']/gi;

/** Finds mistakes that make browsers drop CSS but that the checker misses, or reports far from where they are. */
function findUnbalanced(css) {
    const open = [];

    for (const { 0: token, index: offset } of css.matchAll(TOKENS)) {
        if (token === '{') {
            open.push({ offset, message: '} expected', isError: true });
        } else if (token.startsWith('}')) {
            open.pop();

            // Harmless inside a rule, but between rules it takes the next one with it
            if (token.endsWith(';') && open.length === 0) {
                return [{ offset, message: 'unexpected ; after }', isError: true }];
            }
        } else if (token === '*/') {
            return [{ offset, message: 'unexpected */', isError: true }];
        } else if (['/*', '"', "'"].includes(token)) {
            return [{ offset, message: `${token === '/*' ? '*/' : token} expected`, isError: true }];
        }
    }

    return open.slice(-1);
}

/** Returns up to 20 mistakes as [{ line, message }], stopping at the first syntax error. */
export default function lint(source) {
    const css = source.replace(/\r\n?/g, '\n');
    const document = TextDocument.create('custom.css', 'css', 1, css);

    const problems = service
        .doValidation(document, service.parseStylesheet(document))
        .map(({ range, code, message, severity }) => {
            let offset = document.offsetAt(range.start);

            // A missing semicolon is only noticed at the next property, so go back over that and any comments
            if (code === 'css-semicolonexpected') {
                offset = css
                    .slice(0, offset)
                    .replace(/(?<![\w-])[\w-]+\s*$/, '')
                    .replace(/(?:\s*\/\*(?:[^*]|\*(?!\/))*\*\/)+\s*$/, '')
                    .trimEnd().length;
            }

            return { offset, message, isError: severity === 1 };
        })
        .concat(findUnbalanced(css))
        .sort((a, b) => a.offset - b.offset);

    // What follows a syntax error is often only a result of it
    const firstError = problems.findIndex(({ isError }) => isError);

    return problems
        .slice(0, firstError + 1 || undefined)
        .slice(0, 20)
        .map(({ offset, message }) => ({ line: css.slice(0, offset).split('\n').length, message }));
}

/** Goes to the lines with a mistake. The editor highlights every line that has a cursor. */
export function show(problems) {
    const editor = Alpine.raw(Alpine.$data(document.querySelector('.cm-editor')).editor);
    const { doc, selection } = editor.state;
    const { constructor: Selection } = selection;

    editor.dispatch({
        selection: Selection.create(problems.map(({ line }) => Selection.cursor(doc.line(line).to))),
        scrollIntoView: true,
    });

    // Back to one cursor before typing, or it would edit every line
    editor.contentDOM.addEventListener(
        'focus',
        () => editor.dispatch({ selection: { anchor: editor.state.selection.main.head } }),
        { once: true },
    );
}
