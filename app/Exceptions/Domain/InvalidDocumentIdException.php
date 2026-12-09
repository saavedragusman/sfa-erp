<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-06: a Venezuelan document id is `V`, `E` or `J` followed by digits.
 */
final class InvalidDocumentIdException extends DomainException
{
    public const RULE = 'BR-06';

    public static function forValue(string $value): self
    {
        return new self("The document id \"{$value}\" is not a Venezuelan id (V-, E- or J- followed by digits).");
    }
}
