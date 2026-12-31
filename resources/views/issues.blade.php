{{-- Looks and works like the problems in VS Code. Monaco gives the monaco-component class its colors, for light and dark. --}}
<div
    wire:ignore
    x-load
    x-load-src="{{ $script }}"
    x-data="customCssIssues({ changeTo: @js(trans('custom-css::strings.check.change_to')) })"
    x-bind:class="{ 'is-ready': isReady, 'is-open': isOpen }"
    class="custom-css-issues monaco-component"
>
    <div class="custom-css-issues-bar">
        <button type="button" x-on:click="isOpen = ! isOpen" x-bind:aria-expanded="isOpen">
            <span
                x-bind:class="hasErrors() ? 'codicon-error' : issues.length ? 'codicon-warning' : 'codicon-check'"
                class="codicon"
                aria-hidden="true"
            ></span>
            <span x-text="@js(array_map(fn ($count) => trans_choice('custom-css::strings.check.issues', $count), range(0, 20)))[issues.length]"></span>
            <span x-bind:class="isOpen ? 'codicon-chevron-down' : 'codicon-chevron-up'" class="codicon" aria-hidden="true"></span>
        </button>

        <span x-text="isStopped ? @js(trans('custom-css::strings.check.not_saved')) : ''" role="status"></span>

        <button
            type="button"
            x-show="isStopped"
            x-on:click="save(hasErrors())"
            x-text="hasErrors() ? @js(trans('custom-css::strings.check.save_anyway')) : @js(trans('custom-css::strings.check.save'))"
            class="custom-css-issues-save"
        ></button>
    </div>

    <ul x-show="isOpen">
        <li x-show="! issues.length">{{ trans('custom-css::strings.check.empty') }}</li>

        <template x-for="issue in issues">
            <li>
                <span x-bind:class="issue.isError ? 'codicon-error' : 'codicon-warning'" class="codicon" aria-hidden="true"></span>

                <button
                    type="button"
                    x-on:click="open(issue, $event)"
                    x-bind:title="[issue.message, issue.hint].filter(Boolean).join('\n')"
                    class="custom-css-issues-message"
                >
                    <span x-text="issue.isError ? @js(trans('custom-css::strings.check.error')) : @js(trans('custom-css::strings.check.warning'))" class="fi-sr-only"></span>
                    <span x-text="issue.message"></span>
                    <small x-text="issue.hint"></small>
                    <small x-text="`[Ln ${issue.startLineNumber}, Col ${issue.startColumn}]`"></small>
                </button>

                <template x-if="issue.fixes.length">
                    <button
                        type="button"
                        x-on:click="showFixes(issue)"
                        title="{{ trans('custom-css::strings.check.show_fixes') }}"
                        aria-label="{{ trans('custom-css::strings.check.show_fixes') }}"
                        class="custom-css-issues-fix codicon codicon-light-bulb"
                    ></button>
                </template>
            </li>
        </template>
    </ul>
</div>

<style>
    /*
     * Keeps everyday CSS, like * { font-family: ... } or button { ... }, from breaking the editor and the issues.
     * This selector outranks one for plain elements, but any class outranks it, so styling them on purpose works.
     */
    html body div div div :where(.custom-css-editor, .custom-css-editor *) {
        all: revert-layer;
    }

    /*
     * The editor fills the screen, minus the 15.5rem everything else takes, and makes room when the list opens.
     * Pelican sets a fixed height on the element itself, so this needs !important. With :where(), Custom CSS can still change it.
     */
    :where(.custom-css-editor .fme-wrapper) {
        height: max(16rem, 100dvh - 15.5rem) !important;
    }

    :where(.custom-css-editor:has(.is-open) .fme-wrapper) {
        height: max(16rem, 100dvh - 15.5rem - var(--issues-height)) !important;
    }

    /*
     * The block around the editor has the same class, so that a theme's border goes around the issues too.
     * The editor takes only its height from there, and the block the rest. The id outranks any theme.
     */
    #custom-css-editor {
        height: auto !important;
        max-height: none !important;
    }

    #custom-css-editor .fme-wrapper {
        width: 100% !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        outline: 0 !important;
        box-shadow: none !important;
    }

    /* In a layer, so a theme outranks it, and Custom CSS outranks both */
    @layer components {
        .fi-sc:has(> * > * > .custom-css-editor) {
            gap: 0.75rem;
        }

        .custom-css-editor {
            --issues-height: 7.5rem;

            overflow: hidden; /* So rounded corners cut off what's inside too */

            .fi-sc {
                gap: 0;
            }
        }

        /* The menu with fixes is measured without its border, which cuts off the text */
        .fme-wrapper .action-widget {
            box-sizing: content-box;
        }

        .custom-css-issues {
            border-top: 1px solid color-mix(in oklab, currentcolor 20%, transparent);
            background: var(--vscode-editor-background);
            color: var(--vscode-foreground);
            font: 0.8125rem / 1.5rem -apple-system, BlinkMacSystemFont, "Segoe WPC", "Segoe UI", sans-serif;

            &:not(.is-ready) {
                visibility: hidden;
            }

            button {
                cursor: pointer;

                &:focus-visible {
                    outline: 1px solid var(--vscode-focusBorder);
                    outline-offset: -1px;
                }
            }

            .codicon-error {
                color: var(--vscode-problemsErrorIcon-foreground);
            }

            .codicon-warning {
                color: var(--vscode-problemsWarningIcon-foreground);
            }

            ul {
                height: var(--issues-height);
                overflow-y: auto;
            }

            li {
                display: grid;
                grid-template-columns: auto 1fr;
                align-items: center;
                padding: 0 0.75rem;

                > .codicon {
                    grid-area: 1 / 1;
                }

                &:hover {
                    background: var(--vscode-list-hoverBackground);
                }

                &:focus-within {
                    background: var(--vscode-list-inactiveSelectionBackground);
                }
            }

            small {
                margin-inline-start: 0.375rem;
                font-size: inherit;
                opacity: 0.7;
            }
        }

        .custom-css-issues-bar {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0 0.375rem;
            font-size: 0.75rem;

            button {
                display: flex;
                align-items: center;
                gap: 0.25rem;
                padding: 0 0.375rem;

                &:hover {
                    background: var(--vscode-list-hoverBackground);
                }
            }

            [role="status"] {
                margin-inline-start: auto;
            }

            .custom-css-issues-save {
                color: var(--vscode-textLink-foreground);
            }
        }

        .custom-css-issues-message {
            overflow: hidden;
            padding-inline-start: 0.375rem;
            text-align: start;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* The light bulb takes the place of the icon. With a mouse only while pointing at the issue, like in VS Code. */
        .custom-css-issues-fix {
            height: 1.5rem;
            color: var(--vscode-editorLightBulb-foreground);
        }

        .custom-css-issues li:has(> .custom-css-issues-fix) > span.codicon {
            visibility: hidden;
        }

        @media (hover: hover) {
            .custom-css-issues li:not(:hover, :focus-within) {
                > .custom-css-issues-fix {
                    opacity: 0; /* Still reachable with the keyboard */
                }

                > span.codicon {
                    visibility: visible;
                }
            }
        }

        @media (hover: none) {
            .custom-css-issues-message {
                padding-block: 0.375rem;
                white-space: normal;
            }
        }
    }
</style>
