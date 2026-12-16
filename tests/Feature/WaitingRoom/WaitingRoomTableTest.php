<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function wrSqlStateOf(Closure $statement): ?string
{
    try {
        $statement();
    } catch (QueryException $exception) {
        return (string) ($exception->errorInfo[0] ?? $exception->getCode());
    }

    return null;
}

/**
 * @return array{owner_id: int, patient_id: int, second_patient_id: int, service_id: int, doctor_id: int, second_doctor_id: int, receptionist_id: int}
 */
function wrSeedBaseFixtures(): array
{
    $now = now();

    $doctorId = (int) DB::table('users')->insertGetId([
        'name' => 'Dr. Uno',
        'email' => 'doc1@example.com',
        'password' => 'hash',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $secondDoctorId = (int) DB::table('users')->insertGetId([
        'name' => 'Dr. Dos',
        'email' => 'doc2@example.com',
        'password' => 'hash',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $receptionistId = (int) DB::table('users')->insertGetId([
        'name' => 'Recepción',
        'email' => 'recep@example.com',
        'password' => 'hash',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $ownerId = (int) DB::table('owners')->insertGetId([
        'document_id' => 'V-11111111',
        'full_name' => 'Ana García',
        'whatsapp' => '+584141111111',
        'email' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $patientId = (int) DB::table('patients')->insertGetId([
        'owner_id' => $ownerId,
        'name' => 'Kira',
        'species' => 'dog',
        'sex' => 'female',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $secondPatientId = (int) DB::table('patients')->insertGetId([
        'owner_id' => $ownerId,
        'name' => 'Michi',
        'species' => 'cat',
        'sex' => 'male',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $serviceId = (int) DB::table('services')->insertGetId([
        'name' => 'Consulta general',
        'category' => 'clinical',
        'price_usd' => '25.00',
        'duration_minutes' => 30,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return [
        'owner_id' => $ownerId,
        'patient_id' => $patientId,
        'second_patient_id' => $secondPatientId,
        'service_id' => $serviceId,
        'doctor_id' => $doctorId,
        'second_doctor_id' => $secondDoctorId,
        'receptionist_id' => $receptionistId,
    ];
}

function wrInsertEntry(array $fixtures, array $overrides = []): int
{
    $now = now();

    return (int) DB::transaction(fn () => DB::table('waiting_room_entries')->insertGetId(array_merge([
        'patient_id' => $fixtures['patient_id'],
        'service_id' => $fixtures['service_id'],
        'doctor_id' => $fixtures['doctor_id'],
        'groomer_name' => null,
        'checked_in_by' => $fixtures['receptionist_id'],
        'priority' => 1,
        'status' => 'waiting',
        'checked_in_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ], $overrides)));
}

it('BR-18 enforces one active waiting room entry per patient at database level', function () {
    $fixtures = wrSeedBaseFixtures();

    wrInsertEntry($fixtures, ['status' => 'waiting']);

    expect(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['status' => 'waiting', 'doctor_id' => $fixtures['second_doctor_id']])))->toBe('23505')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['status' => 'in_consultation', 'doctor_id' => $fixtures['second_doctor_id'], 'called_at' => now()->addMinute()])))->toBe('23505');
});

it('BR-18 allows a new waiting room entry for a patient after the previous one is completed or cancelled', function () {
    $fixtures = wrSeedBaseFixtures();
    $t0 = now()->subHour();

    wrInsertEntry($fixtures, [
        'status' => 'completed',
        'checked_in_at' => $t0,
        'called_at' => $t0->copy()->addMinutes(5),
        'completed_at' => $t0->copy()->addMinutes(20),
    ]);

    wrInsertEntry($fixtures, [
        'status' => 'cancelled',
        'checked_in_at' => $t0->copy()->addMinutes(25),
        'cancelled_at' => $t0->copy()->addMinutes(26),
    ]);

    $activeId = wrInsertEntry($fixtures, ['status' => 'waiting']);

    expect($activeId)->toBeGreaterThan(0)
        ->and(DB::table('waiting_room_entries')->where('patient_id', $fixtures['patient_id'])->count())->toBe(3);
});

it('BR-22 enforces at most one in_consultation entry per doctor at database level', function () {
    $fixtures = wrSeedBaseFixtures();
    $now = now();

    wrInsertEntry($fixtures, [
        'patient_id' => $fixtures['patient_id'],
        'doctor_id' => $fixtures['doctor_id'],
        'status' => 'in_consultation',
        'checked_in_at' => $now->copy()->subMinutes(10),
        'called_at' => $now,
    ]);

    expect(wrSqlStateOf(fn () => wrInsertEntry($fixtures, [
        'patient_id' => $fixtures['second_patient_id'],
        'doctor_id' => $fixtures['doctor_id'],
        'status' => 'in_consultation',
        'checked_in_at' => $now->copy()->subMinutes(5),
        'called_at' => $now,
    ])))->toBe('23505');

    // Multiple waiting entries for the same doctor and multiple in_consultation with null doctor_id are allowed.
    $waitingId = wrInsertEntry($fixtures, [
        'patient_id' => $fixtures['second_patient_id'],
        'doctor_id' => $fixtures['doctor_id'],
        'status' => 'waiting',
    ]);

    expect($waitingId)->toBeGreaterThan(0);

    $thirdPatientId = (int) DB::table('patients')->insertGetId([
        'owner_id' => $fixtures['owner_id'],
        'name' => 'Coco',
        'species' => 'dog',
        'sex' => 'male',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $fourthPatientId = (int) DB::table('patients')->insertGetId([
        'owner_id' => $fixtures['owner_id'],
        'name' => 'Nala',
        'species' => 'dog',
        'sex' => 'female',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    wrInsertEntry($fixtures, [
        'patient_id' => $thirdPatientId,
        'doctor_id' => null,
        'groomer_name' => 'Sofía Spa',
        'status' => 'in_consultation',
        'checked_in_at' => $now->copy()->subMinutes(10),
        'called_at' => $now,
    ]);

    $secondGroomingId = wrInsertEntry($fixtures, [
        'patient_id' => $fourthPatientId,
        'doctor_id' => null,
        'groomer_name' => 'Luis Spa',
        'status' => 'in_consultation',
        'checked_in_at' => $now->copy()->subMinutes(8),
        'called_at' => $now,
    ]);

    expect($secondGroomingId)->toBeGreaterThan(0);
});

it('BR-19 rejects priority and status outside allowed enum values at database level', function (array $overrides) {
    $fixtures = wrSeedBaseFixtures();

    expect(wrSqlStateOf(fn () => wrInsertEntry($fixtures, $overrides)))->toBe('23514');
})->with([
    'priority 0' => [['priority' => 0]],
    'priority 4' => [['priority' => 4]],
    'unknown status' => [['status' => 'triaged']],
]);

it('BR-19 rejects inconsistent timestamps and dual assignee at database level', function (Closure $overrideFactory) {
    $fixtures = wrSeedBaseFixtures();

    expect(wrSqlStateOf(fn () => wrInsertEntry($fixtures, $overrideFactory($fixtures))))->toBe('23514');
})->with([
    'blank groomer name' => [fn () => ['doctor_id' => null, 'groomer_name' => '   ']],
    'both doctor and groomer' => [fn (array $f) => ['doctor_id' => $f['doctor_id'], 'groomer_name' => 'Sofía']],
    'called_at before checked_in_at' => [fn () => [
        'checked_in_at' => now(),
        'called_at' => now()->subMinute(),
    ]],
    'completed_at without called_at' => [fn () => [
        'status' => 'completed',
        'called_at' => null,
        'completed_at' => now(),
    ]],
    'completed_at before called_at' => [fn () => [
        'status' => 'completed',
        'checked_in_at' => now()->subMinutes(10),
        'called_at' => now()->subMinutes(2),
        'completed_at' => now()->subMinutes(5),
    ]],
    'cancelled_at before checked_in_at' => [fn () => [
        'status' => 'cancelled',
        'checked_in_at' => now(),
        'cancelled_at' => now()->subMinute(),
    ]],
]);

it('BR-18 restricts deleting patient, service or user referenced by waiting_room_entries', function () {
    $fixtures = wrSeedBaseFixtures();
    wrInsertEntry($fixtures);

    expect(wrSqlStateOf(fn () => DB::transaction(fn () => DB::table('patients')->where('id', $fixtures['patient_id'])->delete())))->toBe('23001')
        ->and(wrSqlStateOf(fn () => DB::transaction(fn () => DB::table('services')->where('id', $fixtures['service_id'])->delete())))->toBe('23001')
        ->and(wrSqlStateOf(fn () => DB::transaction(fn () => DB::table('users')->where('id', $fixtures['doctor_id'])->delete())))->toBe('23001')
        ->and(wrSqlStateOf(fn () => DB::transaction(fn () => DB::table('users')->where('id', $fixtures['receptionist_id'])->delete())))->toBe('23001');
});

it('BR-18 rejects null patient_id, service_id or checked_in_by and unknown foreign keys', function () {
    $fixtures = wrSeedBaseFixtures();

    expect(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['patient_id' => null])))->toBe('23502')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['service_id' => null])))->toBe('23502')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['checked_in_by' => null])))->toBe('23502')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['patient_id' => 999999])))->toBe('23503')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['service_id' => 999999])))->toBe('23503')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['doctor_id' => 999999])))->toBe('23503')
        ->and(wrSqlStateOf(fn () => wrInsertEntry($fixtures, ['checked_in_by' => 999999])))->toBe('23503');
});

it('BR-18 rolls waiting_room_entries migration back and applies it again cleanly', function () {
    $file = 'database/migrations/2026_12_10_000100_create_waiting_room_entries_table.php';

    expect(Schema::hasTable('waiting_room_entries'))->toBeTrue()
        ->and(Artisan::call('migrate:rollback', ['--path' => $file, '--force' => true]))->toBe(0)
        ->and(Schema::hasTable('waiting_room_entries'))->toBeFalse()
        ->and(Artisan::call('migrate', ['--force' => true]))->toBe(0)
        ->and(Schema::hasTable('waiting_room_entries'))->toBeTrue();
});
