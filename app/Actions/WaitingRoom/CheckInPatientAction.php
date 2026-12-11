<?php

declare(strict_types=1);

namespace App\Actions\WaitingRoom;

use App\DTOs\WaitingRoom\CheckInPatientData;
use App\Enums\ServiceCategory;
use App\Enums\WaitingRoomPriority;
use App\Enums\WaitingRoomStatus;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Models\WaitingRoomEntry;
use App\Support\WaitingRoom\DoctorEligibility;
use App\Support\WaitingRoom\WaitingRoomConflict;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Checks a patient into the waiting room enforcing active-entry uniqueness (BR-18), catalog
 * service validation, priority bounds, and active assignee rules (BR-19, BR-61, DEC-01, DEC-19).
 */
final class CheckInPatientAction
{
    public function __construct(
        private readonly DoctorEligibility $eligibility,
        private readonly WaitingRoomConflict $conflict,
    ) {}

    public function execute(User $actor, CheckInPatientData $data): WaitingRoomEntry
    {
        Gate::forUser($actor)->authorize('create', WaitingRoomEntry::class);

        $priority = WaitingRoomPriority::tryFrom($data->priority);

        if ($priority === null) {
            throw ValidationException::withMessages([
                'priority' => 'La prioridad debe ser Normal (1), Prioritario (2) o Urgencia (3).',
            ]);
        }

        if (! Patient::query()->whereKey($data->patientId)->exists()) {
            throw ValidationException::withMessages([
                'patient_id' => 'La mascota seleccionada no existe.',
            ]);
        }

        $service = Service::query()->whereKey($data->serviceId)->first();

        if (! $service instanceof Service) {
            throw ValidationException::withMessages([
                'service_id' => 'El servicio seleccionado no existe o está archivado.',
            ]);
        }

        [$doctorId, $groomerName] = $this->resolveAssignee($service, $priority, $data);
        $notes = $this->normalizeNotes($data->notes);

        try {
            return DB::transaction(fn (): WaitingRoomEntry => WaitingRoomEntry::create([
                'patient_id' => $data->patientId,
                'service_id' => $service->getKey(),
                'doctor_id' => $doctorId,
                'groomer_name' => $groomerName,
                'checked_in_by' => $actor->getKey(),
                'priority' => $priority,
                'status' => WaitingRoomStatus::Waiting,
                'notes' => $notes,
                'checked_in_at' => now(),
            ]));
        } catch (QueryException $exception) {
            throw $this->conflict->translate($exception, patientId: $data->patientId);
        }
    }

    /**
     * @return array{0: int|null, 1: string|null}
     */
    private function resolveAssignee(Service $service, WaitingRoomPriority $priority, CheckInPatientData $data): array
    {
        $groomerName = $this->normalizeGroomerName($data->groomerName);

        return match ($service->category) {
            ServiceCategory::Clinical => $this->resolveClinicalAssignee($priority, $data->doctorId, $groomerName),
            ServiceCategory::Grooming => $this->resolveGroomingAssignee($data->doctorId, $groomerName),
            ServiceCategory::Other => $this->resolveOtherAssignee($data->doctorId, $groomerName),
        };
    }

    /**
     * @return array{0: int|null, 1: null}
     */
    private function resolveClinicalAssignee(WaitingRoomPriority $priority, ?int $doctorId, ?string $groomerName): array
    {
        if ($groomerName !== null) {
            throw ValidationException::withMessages([
                'groomer_name' => 'Un servicio clínico no admite peluquero.',
            ]);
        }

        if ($doctorId === null) {
            if ($priority === WaitingRoomPriority::Urgent) {
                return [null, null];
            }

            throw ValidationException::withMessages([
                'doctor_id' => 'Los servicios clínicos requieren un médico asignado salvo en urgencia abierta.',
            ]);
        }

        $this->assertValidDoctor($doctorId);

        return [$doctorId, null];
    }

    /**
     * @return array{0: null, 1: string}
     */
    private function resolveGroomingAssignee(?int $doctorId, ?string $groomerName): array
    {
        if ($doctorId !== null) {
            throw ValidationException::withMessages([
                'doctor_id' => 'Los servicios de peluquería no se asignan a un médico.',
            ]);
        }

        if ($groomerName === null) {
            throw ValidationException::withMessages([
                'groomer_name' => 'Indica el nombre del peluquero responsable.',
            ]);
        }

        if (mb_strlen($groomerName) > 120) {
            throw ValidationException::withMessages([
                'groomer_name' => 'El nombre del peluquero no puede superar 120 caracteres.',
            ]);
        }

        return [null, $groomerName];
    }

    /**
     * @return array{0: int|null, 1: null}
     */
    private function resolveOtherAssignee(?int $doctorId, ?string $groomerName): array
    {
        if ($groomerName !== null) {
            throw ValidationException::withMessages([
                'groomer_name' => 'Solo los servicios de peluquería admiten peluquero.',
            ]);
        }

        if ($doctorId !== null) {
            $this->assertValidDoctor($doctorId);
        }

        return [$doctorId, null];
    }

    private function assertValidDoctor(int $doctorId): void
    {
        $doctor = User::query()->with('roles')->find($doctorId);

        if (! $doctor instanceof User || ! $this->eligibility->isActiveDoctor($doctor)) {
            throw ValidationException::withMessages([
                'doctor_id' => 'El médico seleccionado no está activo o no tiene perfil médico.',
            ]);
        }
    }

    private function normalizeGroomerName(?string $raw): ?string
    {
        $trimmed = trim((string) $raw);

        return $trimmed === '' ? null : $trimmed;
    }

    private function normalizeNotes(?string $raw): ?string
    {
        $trimmed = trim((string) $raw);

        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > 500) {
            throw ValidationException::withMessages([
                'notes' => 'La observación no puede superar 500 caracteres.',
            ]);
        }

        return $trimmed;
    }
}
