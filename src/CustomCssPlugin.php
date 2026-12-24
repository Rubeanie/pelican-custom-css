<?php

namespace Rubeanie\CustomCss;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Rubeanie\CustomCss\Filament\Admin\Pages\CustomCss;

class CustomCssPlugin implements Plugin
{
    public const FILE = 'custom-css.css';

    public function getId(): string
    {
        return 'custom-css';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([CustomCss::class]);
    }

    public function boot(Panel $panel): void {}
}
