<?php

declare(strict_types=1);

use App\Models\Patient;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function insertPatient(array $overrides = []): void
{
    DB::transaction(fn () => DB::table('patients')->insert(array_merge([
        'owner_id' => 1,
        'name' => 'Firulais',
        'species' => 'dog',
        'sex' => 'unknown',
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides)));
}

function seedPatientOwner(): int
{
    $owner = DB::table('owners')->insertGetId([
        'document_id' => 'V-12345678',
        'full_name' => 'Ana Pérez',
        'whatsapp' => '+584141234567',
        'email' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return (int) $owner;
}

function patientSqlStateOf(Closure $statement): ?string
{
    try {
        $statement();
    } catch (QueryException $exception) {
        return (string) $exception->getCode();
    }

    return null;
}

it('BR-09 rejects patient without owner_id at database level', function () {
    $ownerId = seedPatientOwner();

    expect(patientSqlStateOf(fn () => DB::transaction(fn () => DB::table('patients')->insert([
        'owner_id' => null,
        'name' => 'Firulais',
        'species' => 'dog',
        'sex' => 'unknown',
    ]))))->toBe('23502');

    expect($ownerId)->toBeGreaterThan(0);
});

it('BR-09 restricts deleting an owner who has patients', function () {
    $ownerId = seedPatientOwner();
    insertPatient(['owner_id' => $ownerId]);

    // ON DELETE RESTRICT raises restrict_violation (23001); 23503 belongs to NO ACTION.
    expect(patientSqlStateOf(fn () => DB::transaction(fn () => DB::table('owners')->where('id', $ownerId)->delete())))->toBe('23001');
});

it('BR-09 rejects duplicate microchip at database level', function () {
    $ownerId = seedPatientOwner();
    insertPatient(['owner_id' => $ownerId, 'microchip' => '941000012345678']);

    expect(patientSqlStateOf(fn () => insertPatient([
        'owner_id' => $ownerId,
        'name' => 'Michi',
        'species' => 'cat',
        'microchip' => '941000012345678',
    ])))->toBe('23505');
});

it('BR-09 rejects invalid microchip format at database level', function (string $microchip) {
    $ownerId = seedPatientOwner();

    expect(patientSqlStateOf(fn () => insertPatient(['owner_id' => $ownerId, 'microchip' => $microchip])))->toBe('23514');
})->with(['94100001234567', '94100001234567A', '1234']);

it('BR-09 rejects a microchip longer than the column width at database level', function (string $microchip) {
    $ownerId = seedPatientOwner();

    // varchar(15) rejects the value before the CHECK runs, so PostgreSQL answers 22001, not 23514.
    expect(patientSqlStateOf(fn () => insertPatient(['owner_id' => $ownerId, 'microchip' => $microchip])))->toBe('22001');
})->with(['9410000123456789', '941 000 012 345 678', '94100001234567890']);

it('BR-09 rejects future birthdate and unknown species or sex at database level', function (array $overrides) {
    $ownerId = seedPatientOwner();

    expect(patientSqlStateOf(fn () => insertPatient(array_merge(['owner_id' => $ownerId], $overrides))))->toBe('23514');
})->with([
    'future birthdate' => [['birthdate' => '2999-01-01']],
    'unknown species' => [['species' => 'dragon']],
    'unknown sex' => [['sex' => 'other']],
    'blank name' => [['name' => '   ']],
]);

it('BR-09 allows multiple patients without microchip', function () {
    $ownerId = seedPatientOwner();

    insertPatient(['owner_id' => $ownerId, 'name' => 'Firulais']);
    insertPatient(['owner_id' => $ownerId, 'name' => 'Michi', 'species' => 'cat']);

    expect(Patient::query()->whereNull('microchip')->count())->toBe(2);
});
