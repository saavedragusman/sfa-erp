<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Clinical behavior settings per clinic (CONSTITUTION.md §1, BR-04).
 */
final class ClinicalSettings extends Settings
{
    /** When true, doctors only view patients assigned via waiting room (F1), appointments (F2) or consultations (F3). */
    public bool $doctor_patient_isolation;

    public static function group(): string
    {
        return 'clinical';
    }
}
