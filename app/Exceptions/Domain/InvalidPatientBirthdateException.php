<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-09: the birthdate of a patient is optional and never in the future, compared against the clinic
 * timezone and not against the server clock.
 */
final class InvalidPatientBirthdateException extends DomainException
{
    public const RULE = 'BR-09';

    public static function inFuture(string $date): self
    {
        return new self("The patient birthdate cannot be in the future: \"{$date}\".");
    }
}
