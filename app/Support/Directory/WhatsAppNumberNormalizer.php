<?php

declare(strict_types=1);

namespace App\Support\Directory;

use App\Exceptions\Domain\InvalidWhatsAppNumberException;

/**
 * BR-06: the WhatsApp of an owner is required and stored in E.164 (`+584141234567`), the only form that
 * the messaging integrations of later phases can dial without guessing the country or the operator.
 */
final class WhatsAppNumberNormalizer
{
    private const PATTERN = '/^\+[1-9][0-9]{7,14}$/';

    public function normalize(string $raw): string
    {
        $cleaned = str_replace([' ', '-', '(', ')'], '', trim($raw));

        if (preg_match(self::PATTERN, $cleaned) !== 1) {
            throw InvalidWhatsAppNumberException::forValue($raw);
        }

        return $cleaned;
    }
}
