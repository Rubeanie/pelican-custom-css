<?php

namespace Rubeanie\CustomCss;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Rubeanie\CustomCss\Filament\Admin\Pages\CustomCss;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomCssPlugin implements Plugin
{
    public const FILE = 'custom-css.css';

    public function getId(): string
    {
        return 'custom-css';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->pages([CustomCss::class])
            ->authenticatedRoutes(fn () => Route::get('custom-css/editor.js', [self::class, 'script']));
    }

    public function boot(Panel $panel): void {}

    /** Renders the <link> to the stylesheet, or nothing while there is no CSS. */
    public static function renderStylesheet(): string
    {
        $disk = Storage::disk('public');

        if (!$disk->exists(self::FILE)) {
            return '';
        }

        $url = asset('storage/' . self::FILE) . '?v=' . $disk->checksum(self::FILE);

        return self::view('stylesheet', ['url' => $url])->render();
    }

    /**
     * Finds the view by its path, because Pelican can still show the page after disabling the plugin, without its views.
     *
     * @param  array<string, string>  $data
     */
    public static function view(string $name, array $data = []): View
    {
        return view()->file(plugin_path('custom-css', 'resources', 'views', "$name.blade.php"), $data);
    }

    public function script(): BinaryFileResponse
    {
        // The response carries a session cookie, so only the browser may cache it
        return response()
            ->file(plugin_path($this->getId(), 'dist', 'editor.js'), ['Content-Type' => 'text/javascript'])
            ->setCache(['private' => true, 'max_age' => 31536000, 'immutable' => true]);
    }
}
