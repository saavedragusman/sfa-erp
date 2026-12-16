<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

final class DoctorBusyException extends DomainException
{
    public const RULE = 'BR-22';

    public static function forDoctor(int $doctorId): self
    {
        return new self("Doctor #{$doctorId} already has a patient in consultation.");
    }
}
