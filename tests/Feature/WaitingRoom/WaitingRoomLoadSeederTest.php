<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\WaitingRoomLoadSeeder;

it('BR-18 refuses to run WaitingRoomLoadSeeder outside local and testing environments', function () {
    $app = app();
    $originalEnv = $app->environment();

    $app->detectEnvironment(fn (): string => 'production');

    try {
        expect(fn () => (new WaitingRoomLoadSeeder)->run())
            ->toThrow(RuntimeException::class);

        expect(User::query()->count())->toBe(0);
    } finally {
        $app->detectEnvironment(fn (): string => is_string($originalEnv) ? $originalEnv : 'testing');
    }
});
