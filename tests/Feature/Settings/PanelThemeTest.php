<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Settings\ClinicSettings;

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
