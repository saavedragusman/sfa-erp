<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-09: the microchip is unique, because a chip identifies one animal and two patients may never
 * claim it.
 */
final class DuplicateMicrochipException extends DomainException
{
    public const RULE = 'BR-09';

    public static function forMicrochip(string $microchip): self
    {
        return new self("Another patient already uses the microchip \"{$microchip}\".");
    }
}
