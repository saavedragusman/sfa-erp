<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Settings\ClinicSettings;
use Filament\Support\Enums\Width;

require_once __DIR__.'/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();

    // The settings migrations do not run inside RefreshDatabase, so the clinic values are set here.
    $settings = app(ClinicSettings::class);
    $settings->primary_color = '#4A749C';
    $settings->save();
});

function panelHtml(): string
{
    $html = test()->actingAs(userWithRole(RoleName::Admin))->get('/vet')->assertOk()->getContent();

    return is_string($html) ? $html : '';
}

function buildManifest(string $path): array
{
    $contents = file_get_contents(public_path('build/'.$path));

    return $contents === false ? [] : (array) json_decode($contents, true);
}

it('BR-62 emits the clinic brand token into the panel head', function () {
    $html = panelHtml();

    expect($html)->toContain('--brand-primary: #4A749C');
});

it('BR-62 serves the panel theme built from the design tokens', function () {
    $manifest = buildManifest('manifest.json');

    expect(panelHtml())->toContain((string) $manifest['resources/css/filament/vet/theme.css']['file']);
});

it('BR-62 keeps the panel in the light design palette without a dark mode switcher', function () {
    expect(filament()->getPanel('vet')->hasDarkMode())->toBeFalse();
});

it('BR-62 lets the panel content use the full available width like prototype 05', function () {
    expect(filament()->getPanel('vet')->getMaxContentWidth())->toBe(Width::Full)
        ->and(panelHtml())->toContain('fi-width-full');
});

it('BR-62 keeps the sidebar at 260px to give the content more room', function () {
    expect(filament()->getPanel('vet')->getSidebarWidth())->toBe('260px')
        ->and(panelHtml())->toContain('--sidebar-width: 260px');
});

it('BR-62 styles sidebar labels with the brand calm token so they stay legible on ink', function () {
    $theme = file_get_contents(resource_path('css/filament/vet/theme.css'));

    expect($theme)
        ->toContain(".fi-sidebar-item-label {\n    color: var(--brand-calm);")
        ->toContain('.fi-sidebar-item.fi-active > .fi-sidebar-item-btn > .fi-sidebar-item-label');
});

it('BR-62 configures fixed sidebar with embedded brand, navigation groups, global search shortcut and notifications popover', function () {
    $panel = filament()->getPanel('vet');

    expect($panel->isSidebarCollapsibleOnDesktop())->toBeFalse()
        ->and($panel->getGlobalSearchKeyBindings())->toContain('command+k', 'ctrl+k')
        ->and($panel->getNavigationGroups())->toContain('Operación Clínica', 'Gestión', 'Sistema');

    $html = panelHtml();

    expect($html)
        ->toContain('fi-vet-brand')
        ->toContain('aria-label="Notificaciones"')
        ->toContain('popovertarget="vet-notifications-popover"')
        ->toContain('popover="auto"')
        ->toContain('Sin notificaciones por ahora')
        ->toContain('Operación Clínica')
        ->toContain('Gestión')
        ->toContain('Sistema')
        ->not->toContain('<dialog');
});
