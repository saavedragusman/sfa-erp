<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use App\Enums\RoleName;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Local/testing load seeder for F1 k6 benchmarks (never called from DatabaseSeeder).
 */
class WaitingRoomLoadSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('WaitingRoomLoadSeeder can only run in local or testing environments.');
        }

        $this->call(RolesAndPermissionsSeeder::class);

        $passwordHash = Hash::make('password');

        /** @var list<User> $doctors */
        $doctors = [];
        for ($i = 1; $i <= 4; $i++) {
            $doctor = User::query()->updateOrCreate(
                ['email' => "load-doc-{$i}@sfa.test"],
                [
                    'name' => "Dr. Carga {$i}",
                    'password' => $passwordHash,
                    'deactivated_at' => null,
                ],
            );
            $doctor->syncRoles([RoleName::Doctor->value]);
            $doctors[] = $doctor;
        }

        /** @var list<User> $receptionists */
        $receptionists = [];
        for ($i = 1; $i <= 2; $i++) {
            $receptionist = User::query()->updateOrCreate(
                ['email' => "load-recep-{$i}@sfa.test"],
                [
                    'name' => "Recepción Carga {$i}",
                    'password' => $passwordHash,
                    'deactivated_at' => null,
                ],
            );
            $receptionist->syncRoles([RoleName::Reception->value]);
            $receptionists[] = $receptionist;
        }

        $clinicalService = Service::query()->firstOrCreate(
            ['name' => 'Consulta general (Carga)'],
            [
                'category' => ServiceCategory::Clinical,
                'price_usd' => '25.00',
                'duration_minutes' => 30,
            ],
        );

        $groomingService = Service::query()->firstOrCreate(
            ['name' => 'Baño y corte (Carga)'],
            [
                'category' => ServiceCategory::Grooming,
                'price_usd' => '20.00',
                'duration_minutes' => 60,
            ],
        );

        Service::query()->firstOrCreate(
            ['name' => 'Toma de muestra (Carga)'],
            [
                'category' => ServiceCategory::Other,
                'price_usd' => '10.00',
                'duration_minutes' => 15,
            ],
        );

        /** @var list<Patient> $patients */
        $patients = [];
        for ($i = 1; $i <= 200; $i++) {
            $docNumber = 90000000 + $i;
            $phoneSuffix = str_pad((string) $i, 7, '0', STR_PAD_LEFT);

            $owner = Owner::query()->firstOrCreate(
                ['document_id' => "V-{$docNumber}"],
                [
                    'full_name' => "Tutor Carga {$i}",
                    'whatsapp' => "+58414{$phoneSuffix}",
                    'email' => null,
                ],
            );

            $patient = Patient::query()->firstOrCreate(
                ['owner_id' => $owner->getKey(), 'name' => "Paciente {$i}"],
                [
                    'species' => $i % 3 === 0 ? PatientSpecies::Cat : PatientSpecies::Dog,
                    'breed' => $i % 3 === 0 ? 'Siamés' : 'Mestizo',
                    'sex' => $i % 2 === 0 ? PatientSex::Female : PatientSex::Male,
                ],
            );

            $patients[] = $patient;
        }

        $now = CarbonImmutable::now('UTC');
        $completedExisting = WaitingRoomEntry::query()
            ->where('status', WaitingRoomStatus::Completed->value)
            ->count();

        if ($completedExisting < 1000) {
            $needed = 1000 - $completedExisting;
            $rows = [];

            for ($i = 0; $i < $needed; $i++) {
                $daysAgo = $i < 20 ? 0 : (($i % 29) + 1);
                $checkedIn = $now->subDays($daysAgo)->subMinutes(30 + ($i % 180));
                $calledAt = $checkedIn->addMinutes(5);
                $completedAt = $calledAt->addMinutes(15);

                $rows[] = [
                    'patient_id' => $patients[$i % 200]->getKey(),
                    'service_id' => $clinicalService->getKey(),
                    'doctor_id' => $doctors[$i % 4]->getKey(),
                    'groomer_name' => null,
                    'checked_in_by' => $receptionists[$i % 2]->getKey(),
                    'priority' => ($i % 5 === 0) ? WaitingRoomPriority::Priority->value : WaitingRoomPriority::Normal->value,
                    'status' => WaitingRoomStatus::Completed->value,
                    'notes' => null,
                    'checked_in_at' => $checkedIn->toDateTimeString(),
                    'called_at' => $calledAt->toDateTimeString(),
                    'completed_at' => $completedAt->toDateTimeString(),
                    'cancelled_at' => null,
                    'created_at' => $checkedIn->toDateTimeString(),
                    'updated_at' => $completedAt->toDateTimeString(),
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                WaitingRoomEntry::query()->insert($chunk);
            }
        }

        // Clear any leftover active entries on load-test patients so re-running is idempotent for k6.
        $loadPatientIds = array_map(fn (Patient $p): int => $p->getKey(), $patients);
        WaitingRoomEntry::query()
            ->whereIn('patient_id', $loadPatientIds)
            ->whereIn('status', [WaitingRoomStatus::Waiting->value, WaitingRoomStatus::InConsultation->value])
            ->delete();

        // Seed 12 active entries on patients 0..11, leaving patients 12..199 available for concurrent check-ins.
        for ($i = 0; $i < 12; $i++) {
            $patient = $patients[$i];
            $isInConsult = $i < 2;
            $isOpenUrgency = $i === 2;
            $isGrooming = $i === 3;

            WaitingRoomEntry::create([
                'patient_id' => $patient->getKey(),
                'service_id' => $isGrooming ? $groomingService->getKey() : $clinicalService->getKey(),
                'doctor_id' => ($isOpenUrgency || $isGrooming) ? null : $doctors[$i % 4]->getKey(),
                'groomer_name' => $isGrooming ? 'Sofía Spa' : null,
                'checked_in_by' => $receptionists[$i % 2]->getKey(),
                'priority' => $isOpenUrgency
                    ? WaitingRoomPriority::Urgent->value
                    : (($i % 4 === 0) ? WaitingRoomPriority::Priority->value : WaitingRoomPriority::Normal->value),
                'status' => $isInConsult ? WaitingRoomStatus::InConsultation->value : WaitingRoomStatus::Waiting->value,
                'notes' => $isOpenUrgency ? 'Urgencia de prueba de carga' : null,
                'checked_in_at' => $now->subMinutes(20 - $i),
                'called_at' => $isInConsult ? $now->subMinutes(5 - $i) : null,
            ]);
        }
    }
}
