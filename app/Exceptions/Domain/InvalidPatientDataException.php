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
}
