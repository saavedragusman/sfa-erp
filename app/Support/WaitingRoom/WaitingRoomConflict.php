<?php

declare(strict_types=1);

namespace App\Support\WaitingRoom;

use App\Exceptions\Domain\DoctorBusyException;
use App\Exceptions\Domain\PatientAlreadyInWaitingRoomException;
use Illuminate\Database\QueryException;
use Throwable;

/**
 * Translates PostgreSQL partial-UNIQUE violations (SQLSTATE 23505) on `waiting_room_entries`
 * into domain exceptions, leaving any other database failure intact.
 */
final class WaitingRoomConflict
{
    private const SQLSTATE_UNIQUE_VIOLATION = '23505';

    private const ACTIVE_PATIENT_CONSTRAINT = 'waiting_room_entries_active_patient_unique';

    private const BUSY_DOCTOR_CONSTRAINT = 'waiting_room_entries_busy_doctor_unique';

    public function translate(QueryException $exception, ?int $patientId = null, ?int $doctorId = null): Throwable
    {
        if (($exception->errorInfo[0] ?? null) !== self::SQLSTATE_UNIQUE_VIOLATION) {
            return $exception;
        }

        $message = $exception->getMessage();

        if ($patientId !== null && str_contains($message, self::ACTIVE_PATIENT_CONSTRAINT)) {
            return PatientAlreadyInWaitingRoomException::forPatient($patientId);
        }

        if ($doctorId !== null && str_contains($message, self::BUSY_DOCTOR_CONSTRAINT)) {
            return DoctorBusyException::forDoctor($doctorId);
        }

        return $exception;
    }
}
