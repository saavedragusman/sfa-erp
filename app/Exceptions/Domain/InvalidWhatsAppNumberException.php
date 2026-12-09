<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-06: the WhatsApp number is mandatory and must be in E.164 format.
 */
final class InvalidWhatsAppNumberException extends DomainException
{
    public const RULE = 'BR-06';

    public static function forValue(string $value): self
    {
        return new self("The WhatsApp number \"{$value}\" is not in E.164 format (for example +584141234567).");
    }
}
