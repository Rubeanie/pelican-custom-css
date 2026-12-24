/**
 * The list has to run on the same CodeMirror as Filament's editor, but Filament only shares it with language modules.
 * So have it load this script as one. After that, state.cjs and view.cjs stand in for the real packages.
 */
export default function share(modules) {
    globalThis.customCssCodeMirror = modules;
}

export async function loadCodeMirror(editor) {
    const url = editor.dom.closest('[x-load-src]').getAttribute('x-load-src');
    const { default: codeEditor } = await import(url);

    await Object.assign(codeEditor({ language: import.meta.url }), {
        $el: editor.dom,
        editor: { dispatch() {} },
    }).loadLanguageExtension();
}
