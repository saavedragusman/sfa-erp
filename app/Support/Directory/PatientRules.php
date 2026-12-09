<?php

declare(strict_types=1);

namespace App\Support\Directory;

use App\Exceptions\Domain\InvalidPatientBirthdateException;
use App\Exceptions\Domain\InvalidPatientDataException;
use App\Settings\ClinicSettings;
use Carbon\CarbonImmutable;

/**
 * BR-09 rules shared by the register and update Actions, so the name guard and the birthdate boundary
 * can never drift between creating a patient and editing it.
 */
final class PatientRules
{
    public function __construct(private readonly ClinicSettings $settings) {}

    public function assertName(string $name): string
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            throw InvalidPatientDataException::blankName();
        }

        return $trimmed;
    }

    /**
     * BR-09: "today" is the clinic day, because the server stores dates whose boundary is Venezuela.
     */
    public function assertBirthdate(?CarbonImmutable $birthdate): ?CarbonImmutable
    {
        if ($birthdate === null) {
            return null;
        }

        $today = CarbonImmutable::today($this->settings->timezone);

        if ($birthdate->startOfDay()->greaterThan($today)) {
            throw InvalidPatientBirthdateException::inFuture($birthdate->toDateString());
        }

        return $birthdate;
    }
}
