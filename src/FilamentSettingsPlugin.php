<?php

namespace Ameax\FilamentSettings;

use Ameax\FilamentSettings\Filament\Pages\ManageSettings;
use Filament\Contracts\Plugin;
use Filament\Panel;

class FilamentSettingsPlugin implements Plugin
{
    public function getId(): string
    {
        return 'filament-settings';
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            ManageSettings::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        $plugin = filament(app(static::class)->getId());

        if (! $plugin instanceof static) {
            throw new \LogicException('The filament-settings plugin is not registered on the current panel.');
        }

        return $plugin;
    }
}