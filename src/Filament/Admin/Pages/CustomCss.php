<?php

namespace Rubeanie\CustomCss\Filament\Admin\Pages;

use App\Enums\EditorLanguages;
use App\Enums\TablerIcon;
use App\Filament\Components\Forms\Fields\MonacoEditor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Rubeanie\CustomCss\CustomCssPlugin;

/**
 * @property Schema $form
 */
class CustomCss extends Page
{
    use HasUnsavedDataChangesAlert;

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
        $disk = Storage::disk('public');
        $css = $disk->exists(CustomCssPlugin::FILE) ? $disk->get(CustomCssPlugin::FILE) : '';

        // Opening it as empty would make the next save replace CSS nobody saw
        abort_if($css === null, 500, trans('custom-css::strings.read_failed'));

        // The editor uses normal line endings, so a file from Windows would look changed
        $this->form->fill(['css' => str_replace("\r\n", "\n", $css)]);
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
                // Has the class of Pelican's editor too, so a border from a theme goes around both
                Group::make([
                    MonacoEditor::make('css')
                        ->label(trans('custom-css::strings.title'))
                        ->hiddenLabel()
                        ->language(EditorLanguages::css),
                    Html::make(fn () => CustomCssPlugin::view('issues', ['script' => $this->script()])),
                ])->id('custom-css-editor')->extraAttributes(['class' => 'custom-css-editor fme-wrapper']),
                Html::make(fn () => CustomCssPlugin::view('help')),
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
                ->livewireTarget('save')
                // The browser checks the CSS first. If that breaks, save without it.
                ->alpineClickHandler(function () {
                    $script = Js::from($this->script());

                    return <<<JS
                        import({$script})
                            .then(({ save }) => save(\$wire))
                            .catch((error) => (console.error(error), \$wire.save()))
                        JS;
                }),
        ];
    }

    protected function hasUnsavedDataChangesAlert(): bool
    {
        return true;
    }

    /** Returns the new stylesheet's <link>, or null when saving failed. */
    public function save(bool $reload = true): ?string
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

        if (!$saved) {
            return null;
        }

        $this->rememberData();

        if ($reload) {
            $this->redirect(static::getUrl());
        }

        return CustomCssPlugin::renderStylesheet();
    }

    private function script(): string
    {
        return static::getUrl() . '/editor.js?v=' . md5_file(plugin_path('custom-css', 'dist', 'editor.js'));
    }
}
