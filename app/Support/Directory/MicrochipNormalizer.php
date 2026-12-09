<?php

declare(strict_types=1);

namespace App\Support\Directory;

use App\Exceptions\Domain\InvalidMicrochipException;

/**
 * BR-09: a microchip is stored as exactly fifteen numeric digits, so a value read with separators
 * (`941-000-012 345 678` or `941 000 012 345 678`) is recognised as the same chip instead of failing
 * the unique index or creating a second patient.
 */
final class MicrochipNormalizer
{
    private const PATTERN = '/^[0-9]{15}$/';

    private const GROUP_SIZE = 3;

    public function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $cleaned = (string) preg_replace('/[\s-]+/', '', trim($raw));

        if ($cleaned === '') {
            return null;
        }

        if (preg_match(self::PATTERN, $cleaned) !== 1) {
            throw InvalidMicrochipException::forValue($raw);
        }

        return $cleaned;
    }

    /**
     * Presentation form for the UI (DESIGN.md §6): groups the digits in threes, `941 000 012 345 678`.
     */
    public function format(?string $microchip): ?string
    {
        $normalized = $this->normalize($microchip);

        if ($normalized === null) {
            return null;
        }

        return implode(' ', str_split($normalized, self::GROUP_SIZE));
    }
}
