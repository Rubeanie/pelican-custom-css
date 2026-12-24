import { getCSSLanguageService, TextDocument } from 'vscode-css-languageservice';

const service = getCSSLanguageService();

// Only point out mistakes, not style
service.configure({
    validate: true,
    lint: {
        emptyRules: 'ignore',
        vendorPrefix: 'ignore',
        propertyIgnoredDueToDisplay: 'ignore',
        fontFaceProperties: 'ignore',
        hexColorLength: 'warning',
        argumentsInColorFunction: 'warning',
    },
});

/** Returns the first mistakes as [{ line, message }]. */
export default function lint(css) {
    const document = TextDocument.create('custom.css', 'css', 1, css);
    const problems = service
        .doValidation(document, service.parseStylesheet(document))
        .sort((a, b) => a.range.start.line - b.range.start.line);

    // Whatever follows a syntax error is often only a result of it
    const error = problems.findIndex(({ severity }) => severity === 1);

    return problems
        .slice(0, Math.min(error < 0 ? 20 : error + 1, 20))
        .map(({ range, code, message }) => {
            let before = css.slice(0, document.offsetAt(range.start));

            // The parser only notices a missing semicolon at the next property, so go back to the line without it
            if (code === 'css-semicolonexpected') {
                before = before.replace(/\s*[\w-]*\s*$/, '');
            }

            return { line: before.split('\n').length, message };
        });
}
