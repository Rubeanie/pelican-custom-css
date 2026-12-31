import { getDefaultCSSDataProvider } from 'vscode-css-languageservice';
import { lint } from './lint.js';

const provider = getDefaultCSSDataProvider();

/** Adds the CSS that Pelican's Monaco is too old to suggest and explain. */
const cssData = {
    version: 1.1,
    properties: provider.provideProperties(),
    atDirectives: provider.provideAtDirectives(),
    pseudoClasses: provider.providePseudoClasses(),
    pseudoElements: provider.providePseudoElements(),
};

/** The component on the page, see issues.blade.php. Pelican's save button is outside it, so that calls save() below. */
let current;

/** Saves the CSS, unless the check stops it. */
export async function save($wire) {
    // On a slow connection, someone can save before the check is ready
    for (let tries = 0; !current?.isReady && tries < 60; tries++) {
        await wait();
    }

    return current ? current.save() : $wire.save();
}

const wait = () => new Promise((resolve) => setTimeout(resolve, 50));

export default function customCssIssues({ changeTo }) {
    // Kept out of the component, because Monaco can't work with Alpine's proxies
    let editor;
    let checkedVersion;
    let disconnect = () => {};

    return {
        issues: [],
        isReady: false,
        isOpen: false,
        isStopped: false,

        async init() {
            current = this;

            const field = document.querySelector('.custom-css-editor .fme-wrapper');

            // Pelican sets this once Monaco has loaded
            while (!field.editor) {
                await wait();

                if (!field.isConnected) {
                    return;
                }
            }

            editor = field.editor;
            this.connect();
            this.check();
            this.isReady = true;
        },

        destroy() {
            disconnect();
            current = undefined;
        },

        /** Puts our check in place of Monaco's, which is older and reports valid CSS, like nesting, as a mistake. */
        connect() {
            const { cssDefaults } = monaco.languages.css;
            const { options } = cssDefaults;

            cssDefaults.setOptions({
                ...options,
                validate: false,
                data: { useDefaultDataProvider: true, dataProviders: { vscode: cssData } },
            });
            // Pelican's field cuts off what sticks out of the editor, like a message above the first line
            editor.updateOptions({ fixedOverflowWidgets: true });
            // On Windows, Monaco would save new CSS with Windows line endings
            editor.getModel().setEOL(monaco.editor.EndOfLineSequence.LF);

            let timer;

            editor.onDidChangeModelContent(() => {
                clearTimeout(timer);
                timer = setTimeout(() => this.check(), 200);
            });

            const fixProvider = monaco.languages.registerCodeActionProvider('css', {
                provideCodeActions: (model, range) => ({
                    // Right after typing, the issues may not match the text yet
                    actions: model === editor.getModel() && model.getVersionId() === checkedVersion ? this.getFixes(range) : [],
                    dispose() {},
                }),
            });

            // Monaco stays loaded when someone goes to another page, like Pelican's file editor
            disconnect = () => {
                clearTimeout(timer);
                editor.dispose();
                fixProvider.dispose();
                cssDefaults.setOptions(options);
            };
        },

        check() {
            const model = editor.getModel();
            const getRange = (from, to) => monaco.Range.fromPositions(model.getPositionAt(from), model.getPositionAt(to));

            const issues = lint(model.getValue()).map(({ from, to, ...issue }) => ({ ...issue, ...getRange(from, to) }));

            const markers = issues.map(({ message, hint, isError, ...issue }) => ({
                ...issue,
                message: hint ? `${message}\n${hint}` : message,
                severity: monaco.MarkerSeverity[isError ? 'Error' : 'Warning'],
            }));

            checkedVersion = model.getVersionId();
            monaco.editor.setModelMarkers(model, 'custom-css', markers);
            this.issues = issues;
        },

        hasErrors() {
            return this.issues.some(({ isError }) => isError);
        },

        /** Errors stop it, because browsers then skip more than the line they're on. */
        async save(anyway = false) {
            if (this.isReady && !anyway) {
                this.check();

                if (this.hasErrors()) {
                    this.isStopped = true;
                    this.isOpen = true;
                    // Opening the list makes the editor smaller, so measure it again before scrolling to the error
                    await this.$nextTick();
                    editor.layout();
                    this.select(this.issues[0]);
                    editor.focus();

                    return;
                }
            }

            // The recovery link has to go back to the normal page
            const reload = location.search.includes('custom-css=off');
            // Filament already reports a failed request. Passing it on would make the save button save again.
            const link = await this.$wire.save(reload).catch(() => null);

            if (link === null) {
                return;
            }

            if (!reload) {
                replaceStylesheet(link);
            }

            if (this.isStopped) {
                this.isStopped = false;
                this.isOpen &&= this.issues.length > 0;
                editor.focus();
            }
        },

        select(issue) {
            editor.setSelection(issue);
            editor.revealRangeInCenterIfOutsideViewport(issue);
        },

        /** A click selects the issue in the code. A double click or Enter also puts the cursor there. */
        open(issue, { detail }) {
            this.select(issue);

            // The number of clicks, 0 for Enter
            if (detail !== 1) {
                editor.focus();
            }
        },

        showFixes(issue) {
            this.select(issue);
            editor.focus();
            editor.trigger('custom-css', 'editor.action.quickFix');
        },

        getFixes(range) {
            return this.issues
                .filter((issue) => monaco.Range.areIntersectingOrTouching(issue, range))
                .flatMap((issue) =>
                    issue.fixes.map((text, index) => ({
                        title: changeTo.replace(':fix', () => text),
                        kind: 'quickfix',
                        isPreferred: index === 0,
                        edit: {
                            edits: [{ resource: editor.getModel().uri, textEdit: { range: monaco.Range.lift(issue), text } }],
                        },
                    })),
                );
        },
    };
}

/** Applies the saved CSS without a reload, so the cursor and the undo history stay. */
function replaceStylesheet(link) {
    const old = document.querySelectorAll('link[href*="/storage/custom-css.css"]');
    const removeOld = () => old.forEach((element) => element.remove());

    if (link) {
        document.head.insertAdjacentHTML('beforeend', link);
        document.head.lastElementChild.onload = removeOld;
    } else {
        removeOld();
    }
}
