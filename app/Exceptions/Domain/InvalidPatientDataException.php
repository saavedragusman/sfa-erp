<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-09: a patient always has a name. The database only rejects a blank one with a CHECK violation, so
 * the Action refuses it first with a translatable domain exception.
 */
final class InvalidPatientDataException extends DomainException
{
    public const RULE = 'BR-09';

    public static function blankName(): self
    {
        return new self('The patient needs a name.');
    }

    public static function unknownSpecies(string $species): self
    {
        return new self("Unknown patient species: \"{$species}\".");
    }

    public static function unknownSex(string $sex): self
    {
        return new self("Unknown patient sex: \"{$sex}\".");
    }

    public static function malformedBirthdate(string $birthdate): self
    {
        return new self("The patient birthdate is not a valid date: \"{$birthdate}\".");
    }
}
