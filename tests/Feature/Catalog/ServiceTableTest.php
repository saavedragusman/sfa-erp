<?php

declare(strict_types=1);

use App\Models\Service;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function insertService(array $overrides = []): void
{
    // A nested transaction is a savepoint, so a rejected row does not poison the test transaction.
    DB::transaction(fn () => DB::table('services')->insert(array_merge([
        'name' => 'Consulta general',
        'category' => 'clinical',
        'price_usd' => '25.00',
        'duration_minutes' => 30,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides)));
}

function serviceSqlStateOf(Closure $statement): ?string
{
    try {
        $statement();
    } catch (QueryException $exception) {
        return (string) $exception->getCode();
    }

    return null;
}

it('BR-63 rejects negative price_usd at database level', function (string $price) {
    expect(serviceSqlStateOf(fn () => insertService(['price_usd' => $price])))->toBe('23514');
})->with(['-0.01', '-25.00']);

it('BR-63 rejects non-positive duration_minutes at database level', function (int $minutes) {
    expect(serviceSqlStateOf(fn () => insertService(['duration_minutes' => $minutes])))->toBe('23514');
})->with([0, -30]);

it('BR-63 rejects unknown service category at database level', function (string $category) {
    expect(serviceSqlStateOf(fn () => insertService(['category' => $category])))->toBe('23514');
})->with(['canine', 'Clinical', '']);

it('BR-63 rejects duplicate active service name case-insensitively', function () {
    insertService();

    expect(serviceSqlStateOf(fn () => insertService(['name' => 'CONSULTA GENERAL'])))->toBe('23505');
});

it('BR-63 allows reusing a service name after soft-deleting the previous one', function () {
    insertService(['name' => 'Peluquería básica']);

    Service::query()->where('name', 'Peluquería básica')->sole()->delete();

    insertService(['name' => 'Peluquería básica', 'category' => 'grooming']);

    expect(Service::withTrashed()->where('name', 'Peluquería básica')->count())->toBe(2)
        ->and(Service::query()->where('name', 'Peluquería básica')->count())->toBe(1);
});

it('BR-63 rejects a blank service name at database level', function (string $name) {
    expect(serviceSqlStateOf(fn () => insertService(['name' => $name])))->toBe('23514');
})->with(['', '   ']);
