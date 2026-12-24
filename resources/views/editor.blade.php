{{ trans('custom-css::strings.help') }}

<x-filament::link href="https://github.com/Rubeanie/pelican-custom-css#readme" target="_blank">
    {{ trans('custom-css::strings.help_link') }}
</x-filament::link>

<style>
    /* Fills the screen and scrolls inside, so saving stays in reach */
    .cm-editor {
        height: max(18rem, 100dvh - 14rem);

        /* CodeMirror sets the height of the code, which leaves the column too short when that's less than the editor */
        .cm-gutters {
            height: max-content !important;
        }
    }

    /* Filament sets these with !important in a later layer, so only an earlier one can change them */
    @layer base {
        .cm-editor .cm-gutters {
            min-height: 100% !important;
        }

        .cm-editor .cm-scroller {
            min-height: 0 !important;
        }
    }
</style>
