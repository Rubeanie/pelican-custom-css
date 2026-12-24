<?php

namespace Rubeanie\CustomCss;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Route;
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
            ->authenticatedRoutes(fn () => Route::get('custom-css/lint.js', $this->lint(...))->name('custom-css.lint'));
    }

    public function boot(Panel $panel): void {}

    private function lint(): BinaryFileResponse
    {
        // The response carries a session cookie, so only the browser may cache it
        return response()
            ->file(plugin_path($this->getId(), 'dist', 'lint.js'), ['Content-Type' => 'text/javascript'])
            ->setPrivate()
            ->setMaxAge(31536000)
            ->setImmutable();
    }
}
