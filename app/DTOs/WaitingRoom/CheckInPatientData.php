<?php

declare(strict_types=1);

namespace App\DTOs\WaitingRoom;

final readonly class CheckInPatientData
{
    public function __construct(
        public int $patientId,
        public int $serviceId,
        public int $priority,
        public ?int $doctorId = null,
        public ?string $groomerName = null,
        public ?string $notes = null,
    ) {}

    /**
     * @param  array<string, mixed>  $state
     */
    public static function fromForm(array $state): self
    {
        $doctorId = $state['doctor_id'] ?? null;
        $groomerName = isset($state['groomer_name']) ? trim((string) $state['groomer_name']) : null;
        $notes = isset($state['notes']) ? trim((string) $state['notes']) : null;

        return new self(
            patientId: (int) ($state['patient_id'] ?? 0),
            serviceId: (int) ($state['service_id'] ?? 0),
            priority: (int) ($state['priority'] ?? 0),
            doctorId: is_numeric($doctorId) && (int) $doctorId > 0 ? (int) $doctorId : null,
            groomerName: $groomerName === '' ? null : $groomerName,
            notes: $notes === '' ? null : $notes,
        );
    }
}
