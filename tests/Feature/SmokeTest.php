<?php

use Ameax\FilamentSettings\Facades\Settings;
use Ameax\FilamentSettings\FilamentSettingsPlugin;
use Ameax\FilamentSettings\Filament\Pages\ManageSettings;
use Ameax\FilamentSettings\Models\Setting;
use Ameax\FilamentSettings\Services\SettingsService;
use Filament\Panel;
use Illuminate\Support\Facades\Schema;

it('registers the service, config, views and translations', function () {
    expect(app('settings'))->toBeInstanceOf(SettingsService::class)
        ->and(config('filament-settings.definitions'))->toBeArray()->not->toBeEmpty()
        ->and(view()->exists('filament-settings::pages.manage-settings'))->toBeTrue()
        ->and(__('filament-settings::settings.title'))->not->toBe('filament-settings::settings.title');
});

it('runs the package migration', function () {
    expect(Schema::hasTable('settings'))->toBeTrue()
        ->and(Schema::hasColumns('settings', ['key', 'value', 'type', 'group', 'tab', 'order', 'metadata']))->toBeTrue();
});

it('returns the default for a missing setting', function () {
    expect(Settings::get('missing.key', 'fallback'))->toBe('fallback');
});

it('stores and reads a string setting through the facade', function () {
    Settings::set('app.name', 'Acme');
    SettingsService::clearCache();

    expect(Settings::get('app.name'))->toBe('Acme')
        ->and(Setting::query()->where('key', 'app.name')->value('group'))->toBe('general');
});

it('casts typed values', function (string $type, mixed $value) {
    $setting = new Setting(['key' => "test.{$type}", 'type' => $type]);
    $setting->value = $value;
    $setting->save();

    expect(Setting::query()->where('key', "test.{$type}")->first()->value)->toBe($value);
})->with([
    'boolean' => ['boolean', true],
    'integer' => ['integer', 42],
    'float' => ['float', 1.5],
    'json' => ['json', ['a' => 1, 'b' => [2, 3]]],
    'encrypted' => ['encrypted', 'secret-value'],
]);

it('encrypts encrypted values at rest', function () {
    $setting = new Setting(['key' => 'test.secret', 'type' => 'encrypted']);
    $setting->value = 'plain';
    $setting->save();

    expect($setting->fresh()->raw_value)->not->toBe('plain')
        ->and($setting->fresh()->value)->toBe('plain');
});

it('validates against the configured rules', function () {
    expect(Settings::validate('app.name', 'Acme'))->toBeTrue()
        ->and(Settings::validate('app.name', ''))->toBeFalse()
        ->and(Settings::validate('undefined.key', 'anything'))->toBeTrue();
});

it('registers the settings page on a Filament panel', function () {
    $panel = Panel::make()->id('test')->plugin(FilamentSettingsPlugin::make());

    expect($panel->getPages())->toContain(ManageSettings::class)
        ->and(FilamentSettingsPlugin::make()->getId())->toBe('filament-settings');
});

it('renders checkbox fields with wire:model.live only when the definition is live', function (bool $live, string $expected) {
    $html = view('filament-settings::partials.setting-field', [
        'key' => 'localesEnabled',
        'setting' => [
            'type' => 'checkbox',
            'label' => 'Enabled Locales',
            'options' => ['de' => 'German', 'en' => 'English'],
            'live' => $live,
        ],
        'data' => ['localesEnabled' => ['de']],
        'errors' => new \Illuminate\Support\ViewErrorBag,
    ])->render();

    expect($html)->toContain($expected.'="data.localesEnabled"');

    if (! $live) {
        expect($html)->not->toContain('wire:model.live');
    }
})->with([
    'live' => [true, 'wire:model.live'],
    'not live' => [false, 'wire:model'],
]);
