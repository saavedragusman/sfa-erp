<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Auth\ActiveEloquentUserProvider;
use App\Support\Auth\PasswordPolicy;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => PasswordPolicy::rule());

        // BR-61: the user provider refuses credentials of a deactivated staff member.
        Auth::provider('active-eloquent', fn (Application $app, array $config): ActiveEloquentUserProvider => new ActiveEloquentUserProvider(
            $app->make(Hasher::class),
            (string) $config['model'],
        ));
    }
}
