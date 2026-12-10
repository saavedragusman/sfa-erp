<?php

declare(strict_types=1);

namespace App\DTOs\Directory;

use App\Models\Owner;
use App\Models\Patient;

/**
 * Result of the quick registration (BR-07): the tutor and the patient that were persisted together, so
 * the caller never re-reads one of them from a guessed id.
 */
final readonly class RegisteredOwnerWithPatient
{
    public function __construct(
        public Owner $owner,
        public Patient $patient,
    ) {}
}
