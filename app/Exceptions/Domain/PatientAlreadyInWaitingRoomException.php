<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

final class PatientAlreadyInWaitingRoomException extends DomainException
{
    public const RULE = 'BR-18';

    public static function forPatient(int $patientId): self
    {
        return new self("Patient #{$patientId} already has an active waiting room entry.");
    }
}
