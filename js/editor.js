import { loadCodeMirror } from './codemirror/index.js';
import { lint } from './lint.js';

// Filament calls this to share its CodeMirror, see loadCodeMirror()
export { default } from './codemirror/index.js';

let listModule;

/** Saves the CSS, or lists its mistakes when it has any. */
export async function save($wire, strings, anyway = false) {
    const editor = Alpine.raw(Alpine.$data(document.querySelector('.cm-editor')).editor);

    if (!anyway && lint(editor.state.doc.toString()).length) {
        // Not a normal import, because it needs CodeMirror to be loaded first
        listModule ??= loadCodeMirror(editor).then(() => import('./list.js'));

        const { showList } = await listModule;

        return showList(editor, strings, (anyway) => save($wire, strings, anyway));
    }

    // The recovery link has to go back to the normal page
    const reload = location.search.includes('custom-css=off');
    // Filament reports a failed request. Don't let it look like the check couldn't load
    const link = await $wire.save(reload).catch(() => null);

    if (link !== null && !reload) {
        (await listModule)?.hideList(editor);
        replaceStylesheet(link);
    }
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
