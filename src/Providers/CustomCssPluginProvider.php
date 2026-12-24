<?php

namespace Rubeanie\CustomCss\Providers;

use App\Enums\TablerIcon;
use App\Models\Role;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Rubeanie\CustomCss\CustomCssPlugin;
use Rubeanie\CustomCss\Filament\Admin\Pages\CustomCss;

class CustomCssPluginProvider extends ServiceProvider
{
    public function boot(): void
    {
        Role::registerCustomPermissions(['customCss' => ['update']]);
        Role::registerCustomModelIcon('customCss', TablerIcon::FileTypeCss);

        // Hooks run in the order they were added. Themes also use HEAD_END, so add ours once the page is rendering.
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_START,
            fn () => FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, $this->stylesheet(...)),
        );
    }

    private function stylesheet(): string
    {
        $disk = Storage::disk('public');

        if ($this->isTurnedOff() || !$disk->exists(CustomCssPlugin::FILE)) {
            return '';
        }

        $url = asset('storage/' . CustomCssPlugin::FILE) . '?v=' . $disk->checksum(CustomCssPlugin::FILE);

        // data-navigate-track makes Livewire reload the page when the version changes.
        return '<link rel="stylesheet" href="' . e($url) . '" data-navigate-track>';
    }

    private function isTurnedOff(): bool
    {
        // Guests can use it too, in case the CSS breaks the login page.
        return request()->query('custom-css') === 'off'
            && (!user() || CustomCss::canAccess());
    }
}
