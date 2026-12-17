<?php

declare(strict_types=1);

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;

/**
 * Staff sign-in screen. Authentication, throttling and validation stay in Filament's Login page;
 * only the presentation changes to match the tutor password page (DESIGN.md §2–§5).
 */
class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    protected static string $layout = 'filament.auth.layout';
}
