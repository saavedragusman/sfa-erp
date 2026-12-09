<?php

declare(strict_types=1);

use App\Models\Owner;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function insertOwner(array $overrides = []): void
{
    // A nested transaction is a savepoint, so a rejected row does not poison the test transaction.
    DB::transaction(fn () => DB::table('owners')->insert(array_merge([
        'document_id' => 'V-12345678',
        'full_name' => 'Ana Pérez',
        'whatsapp' => '+584141234567',
        'email' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides)));
}

function ownerSqlStateOf(Closure $statement): ?string
{
    try {
        $statement();
    } catch (QueryException $exception) {
        return (string) $exception->getCode();
    }

    return null;
}

it('BR-06 rejects duplicate normalized document_id at database level', function () {
    insertOwner();

    expect(ownerSqlStateOf(fn () => insertOwner()))->toBe('23505');
});

it('BR-06 rejects duplicate email case-insensitively via citext', function () {
    insertOwner(['email' => 'Ana@Example.com']);

    expect(ownerSqlStateOf(fn () => insertOwner(['document_id' => 'V-87654321', 'email' => 'ana@example.com'])))->toBe('23505');
});

it('BR-06 allows multiple owners without email', function () {
    insertOwner(['document_id' => 'V-11111111']);
    insertOwner(['document_id' => 'V-22222222']);

    expect(Owner::query()->whereNull('email')->count())->toBe(2);
});

it('BR-06 rejects malformed document_id at database level', function (string $documentId) {
    expect(ownerSqlStateOf(fn () => insertOwner(['document_id' => $documentId])))->toBe('23514');
})->with(['V12345678', 'X-12345678', 'v-12345678', '', 'V-']);

it('BR-06 rejects non-E.164 whatsapp at database level', function (string $whatsapp) {
    expect(ownerSqlStateOf(fn () => insertOwner(['whatsapp' => $whatsapp])))->toBe('23514');
})->with(['04141234567', '+58 414 1234567', 'abc', '+01234567', '+123']);

it('BR-06 rejects a blank full_name at database level', function (string $name) {
    expect(ownerSqlStateOf(fn () => insertOwner(['full_name' => $name])))->toBe('23514');
})->with(['', '   ']);

it('BR-06 restricts deleting a user linked to an owner', function () {
    $user = User::factory()->create();
    insertOwner(['user_id' => $user->getKey()]);

    // ON DELETE RESTRICT raises restrict_violation (23001); 23503 belongs to NO ACTION.
    expect(ownerSqlStateOf(fn () => DB::transaction(fn () => DB::table('users')->where('id', $user->getKey())->delete())))->toBe('23001');
});

it('BR-06 rejects one user linked to two owners', function () {
    $user = User::factory()->create();
    insertOwner(['user_id' => $user->getKey()]);

    expect(ownerSqlStateOf(fn () => insertOwner(['document_id' => 'V-87654321', 'user_id' => $user->getKey()])))->toBe('23505');
});
