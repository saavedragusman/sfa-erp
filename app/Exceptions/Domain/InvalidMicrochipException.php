<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-09: the microchip of a patient is optional, but when it exists it is exactly fifteen numeric
 * digits.
 */
final class InvalidMicrochipException extends DomainException
{
    public const RULE = 'BR-09';

    public static function forValue(string $value): self
    {
        return new self("The microchip \"{$value}\" must have exactly 15 numeric digits.");
    }
}
