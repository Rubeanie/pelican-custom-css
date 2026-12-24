import { forceLinting, forEachDiagnostic, linter, setDiagnosticsEffect } from '@codemirror/lint';
import { Compartment, Prec, StateEffect } from '@codemirror/state';
import { EditorView, showPanel } from '@codemirror/view';
import createElement from 'crelt';
import { lint } from './lint.js';

const compartment = new Compartment();

/** Marks the mistakes in the code and lists them under it, while they get fixed. */
export function showList(view, strings, onSave) {
    configure(view, [
        linter(findMistakes, { delay: 250 }),
        // Lowest, so the find bar stays next to the code
        Prec.lowest(showPanel.of(() => createPanel(view, strings, onSave))),
    ]);
    forceLinting(view);

    const [first] = findMistakes(view);

    if (first) {
        goTo(view, first.to);
    }
}

export function hideList(view) {
    configure(view, []);
}

function configure(view, extensions) {
    view.dispatch({
        effects: compartment.get(view.state)
            ? compartment.reconfigure(extensions)
            : StateEffect.appendConfig.of(compartment.of(extensions)),
    });
}

function findMistakes({ state }) {
    return lint(state.doc.toString()).map((mistake, index) => ({
        ...mistake,
        severity: 'error',
        renderMessage: () => createMessage(mistake),
        markClass: `cm-mistake-${index + 1}`, // its row gets it too, so editor.blade.php can link them
    }));
}

/** Returns the mistakes with their current positions, which move along while typing. */
function getMistakes(view) {
    const mistakes = [];

    forEachDiagnostic(view.state, (mistake, from, to) => mistakes.push({ ...mistake, from, to }));

    return mistakes.sort((a, b) => a.from - b.from);
}

function createPanel(view, strings, onSave) {
    const status = createElement('p', { role: 'status' });
    const list = createElement('ul');
    const saveButton = createElement('button', {
        type: 'button',
        class: 'fi-btn fi-size-sm',
        onclick() {
            onSave(list.hasChildNodes());
            view.focus();
        },
    });

    const render = () => {
        const rows = getMistakes(view).map((mistake) => createRow(view, strings, mistake));
        const message = rows.length ? strings.not_saved : strings.fixed;

        // Screen readers announce every change to it
        if (status.textContent !== message) {
            status.textContent = message;
        }

        saveButton.textContent = rows.length ? strings.save_anyway : strings.save;

        const hadFocus = list.contains(document.activeElement);

        // Without this the list shrinks after a fix, and a second click there would hit "Save anyway"
        list.style.setProperty('--height', `${list.offsetHeight}px`);
        list.replaceChildren(...rows);

        if (hadFocus) {
            (list.querySelector('.fi-btn') ?? list.querySelector('button') ?? saveButton).focus();
        }
    };

    render();

    return {
        dom: createElement('div', { class: 'cm-mistakes' }, createElement('header', status, saveButton), list),
        update({ docChanged, transactions }) {
            if (docChanged || transactions.some(({ effects }) => effects.some((effect) => effect.is(setDiagnosticsEffect)))) {
                render();
            }
        },
    };
}

function createRow(view, strings, { from, to, message, hint, fix, markClass }) {
    const line = strings.line.replace(':line', view.state.doc.lineAt(from).number);

    const applyFix = ({ pointerType }) => {
        view.dispatch({
            changes: { from, to, insert: fix },
            selection: { anchor: from + fix.length },
            scrollIntoView: true,
        });
        forceLinting(view);

        // A mouse user can undo or go on typing. With keys or touch, stay in the list for the next fix.
        if (pointerType === 'mouse') {
            view.focus();
        }
    };

    return createElement(
        'li',
        { class: markClass },
        createElement(
            'button',
            { type: 'button', onclick: () => goTo(view, to) },
            createElement('small', line),
            createMessage({ message, hint }),
        ),
        fix &&
            createElement(
                'button',
                { type: 'button', class: 'fi-btn fi-size-xs', 'aria-label': `${strings.fix} (${line})`, onclick: applyFix },
                strings.fix,
            ),
    );
}

function createMessage({ message, hint }) {
    return createElement('span', { class: 'cm-mistake-message' }, message, hint && createElement('small', hint));
}

/** Puts the cursor there, ready to type. */
function goTo(view, position) {
    view.dispatch({
        selection: { anchor: position },
        effects: EditorView.scrollIntoView(position, { yMargin: 80 }),
    });
    view.focus();
}
