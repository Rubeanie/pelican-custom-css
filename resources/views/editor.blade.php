{{ trans('custom-css::strings.help') }}

<x-filament::link href="https://github.com/Rubeanie/pelican-custom-css#readme" target="_blank">
    {{ trans('custom-css::strings.help_link') }}
</x-filament::link>

{{-- Loads the check ahead of the first save --}}
<link rel="modulepreload" href="{{ $script }}">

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

    /*
     * Keeps everyday CSS, like * { font-family: ... } or button { ... }, from breaking the editor.
     * This selector outranks one for plain elements, but any class outranks it, so styling the editor on purpose works.
     */
    html body div div div :where(.cm-editor, .cm-editor *) {
        all: revert-layer;
    }

    .cm-editor {
        --mistake: color-mix(in oklab, var(--danger-500) 12%, transparent);
        --mistake-hover: color-mix(in oklab, var(--danger-500) 22%, transparent);

        .dark & {
            --mistake: color-mix(in oklab, var(--danger-950) 50%, transparent);
            --mistake-hover: var(--danger-950);
        }

        /* The icon for CSS properties is an empty box, which looks like a missing one */
        .cm-completionIcon {
            display: none;
        }

        .cm-lintRange {
            background: none;
            text-decoration: underline wavy var(--danger-500);
            text-underline-offset: 4px;
        }

        .cm-line:has(.cm-lintRange) {
            background: var(--mistake);
        }

        /* The problem stands out, with a quieter hint under it */
        .cm-mistake-message {
            font-weight: 500;

            small {
                display: block;
            }
        }

        small {
            color: var(--gray-600);
            font-size: 0.8125rem;
            font-weight: 400;

            .dark & {
                color: var(--gray-400);
            }
        }
    }

    .cm-mistakes {
        font-family: var(--font-family);
        font-size: 0.875rem;

        .dark & {
            color: white;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 3.25rem;
            padding: 0 0.75rem;
        }

        p {
            font-size: 1rem;
            font-weight: 600;
        }

        ul {
            min-height: min(var(--height), 25dvh);
            max-height: min(14rem, 25dvh);
            overflow-y: auto;
        }

        &:not(:hover) ul:empty {
            min-height: 0;
        }

        li {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-inline-end: 0.75rem;
        }

        ul:not(:empty),
        li + li,
        .cm-panels:has(.cm-search) & {
            border-top: 1px solid color-mix(in oklab, currentcolor 15%, transparent);
        }

        li > :first-child {
            display: flex;
            flex: 1;
            align-items: baseline;
            gap: 0.75rem;
            min-width: 0;
            padding: 0.625rem 0 0.625rem 0.75rem;
            overflow-wrap: anywhere;
            text-align: start;
            cursor: pointer;

            &:focus-visible {
                outline: 2px solid;
                outline-offset: -2px;
            }
        }

        li small:first-child {
            flex: none;
            min-width: 4.5rem;
        }
    }

    /* Pointing at a mistake highlights it in the code and in the list. There are 20 at most, see lint.js. */
    @foreach (range(1, 20) as $number)
        .cm-editor:has(li.cm-mistake-{{ $number }}:hover, .cm-line:hover .cm-mistake-{{ $number }}) :is(li.cm-mistake-{{ $number }}, .cm-line:has(.cm-mistake-{{ $number }})) {
            background: var(--mistake-hover);
        }
    @endforeach
</style>
