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
use Illuminate\Support\Facades\Storage;
use Rubeanie\CustomCss\CustomCssPlugin;
use Rubeanie\CustomCss\Rules\ClosedCss;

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
                    ->rule(new ClosedCss())
                    ->helperText(trans('custom-css::strings.recovery', ['query' => '?custom-css=off'])),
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
                ->action('save')
                ->keyBindings(['mod+s']),
        ];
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
