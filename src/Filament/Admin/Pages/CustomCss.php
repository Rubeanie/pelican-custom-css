<?php

namespace Rubeanie\CustomCss\Filament\Admin\Pages;

use App\Enums\TablerIcon;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Rubeanie\CustomCss\CustomCssPlugin;

/**
 * @property Schema $form
 */
class CustomCss extends Page
{
    protected static string|BackedEnum|null $navigationIcon = TablerIcon::FileTypeCss;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return user()?->can('update customCss') ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return trans('custom-css::strings.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return trans('admin/dashboard.advanced');
    }

    public function getTitle(): string
    {
        return trans('custom-css::strings.title');
    }

    public function mount(): void
    {
        $this->form->fill(['css' => Storage::disk('public')->get(CustomCssPlugin::FILE)]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedSchema::make('form')]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                CodeEditor::make('css')
                    ->label(trans('custom-css::strings.title'))
                    ->hiddenLabel()
                    ->language(Language::Css)
                    ->helperText(trans('custom-css::strings.help', ['query' => '?custom-css=off'])),
            ]);
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->hiddenLabel()
                ->icon(TablerIcon::DeviceFloppy)
                ->tooltip(trans('filament-panels::resources/pages/edit-record.form.actions.save.label'))
                ->keyBindings(['mod+s'])
                // Check the CSS in the browser first. If the check can't load, save without it.
                ->alpineClickHandler(function () {
                    $url = Js::from(static::getUrl() . '/lint.js?v=' . md5_file(plugin_path('custom-css', 'dist', 'lint.js')));

                    return <<<JS
                        import({$url})
                            .then(({ default: lint, show }) => {
                                const problems = lint(\$wire.data.css ?? '')

                                if (problems.length) {
                                    // On its own, so the list still opens if this fails
                                    setTimeout(() => show(problems))
                                }

                                return problems
                            })
                            .catch(() => [])
                            .then((problems) => \$wire.mountAction('save', { problems }))
                        JS;
                })
                ->modalHidden(fn (array $arguments) => blank($arguments['problems'] ?? null))
                ->modalHeading(trans('custom-css::strings.problems'))
                ->modalDescription(fn (array $arguments) => $this->listProblems($arguments['problems'] ?? []))
                ->modalSubmitActionLabel(trans('custom-css::strings.save_anyway'))
                ->slideOver() // keeps the code visible
                ->modalWidth(Width::Medium)
                ->action(fn () => $this->save()),
        ];
    }

    /** @param  array<array{line: int, message: string}>  $problems */
    private function listProblems(array $problems): HtmlString
    {
        $lines = collect($problems)
            ->map(fn (array $problem) => e(trans('custom-css::strings.problem', $problem)))
            ->implode('<br>');

        // The linter puts a cursor on each of these lines, which makes them active
        return new HtmlString($lines . '<style>
            .cm-editor .cm-activeLine { background: var(--danger-300) !important; }
            .dark .cm-editor .cm-activeLine { background: var(--danger-900) !important; }
        </style>');
    }

    /** Without this, a link could open the save panel with its own text in it. */
    public function getDefaultActionUrlIdentifier(): ?string
    {
        return null;
    }

    public function save(): void
    {
        $css = $this->form->getState()['css'];
        $disk = Storage::disk('public');

        $saved = blank($css)
            ? $disk->delete(CustomCssPlugin::FILE)
            : $disk->put(CustomCssPlugin::FILE, $css);

        Notification::make()
            ->title(trans($saved ? 'custom-css::strings.saved' : 'custom-css::strings.save_failed'))
            ->status($saved ? 'success' : 'danger')
            ->send();

        if ($saved) {
            $this->redirect(static::getUrl());
        }
    }
}
