<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Filament\Auth\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;

require_once __DIR__.'/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Filament::setCurrentPanel('vet');
});

it('BR-01 renders the staff sign-in page styled like the tutor password page', function () {
    $this->get('/vet/login')
        ->assertOk()
        ->assertSee('Acceso del personal')
        ->assertSee('Inicia sesión')
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('wire:submit="authenticate"', false)
        ->assertSee('¿Olvidaste tu contraseña?');
});

it('BR-01 signs active staff in through the custom login page', function () {
    $admin = userWithRole(RoleName::Admin);

    Livewire::test(Login::class)
        ->set('data.email', $admin->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($admin);
});

it('BR-01 reports failed credentials on the login form without signing in', function () {
    $admin = userWithRole(RoleName::Admin);

    Livewire::test(Login::class)
        ->set('data.email', $admin->email)
        ->set('data.password', 'wrong-password')
        ->call('authenticate')
        ->assertHasErrors(['data.email']);

    $this->assertGuest();
});

it('BR-01 shows the validation message under each login field that fails', function () {
    Livewire::test(Login::class)
        ->set('data.email', '')
        ->set('data.password', '')
        ->call('authenticate')
        ->assertHasErrors(['data.email', 'data.password'])
        ->assertSeeHtml('id="email-error"')
        ->assertSeeHtml('id="password-error"')
        ->assertSeeHtml('aria-describedby="email-error"')
        ->assertSeeHtml('aria-describedby="password-error"');
});
