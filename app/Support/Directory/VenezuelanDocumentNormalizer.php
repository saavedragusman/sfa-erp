<?php

declare(strict_types=1);

namespace App\Support\Directory;

use App\Exceptions\Domain\InvalidDocumentIdException;

/**
 * BR-06: the document id of an owner is stored in a single canonical form (`V-12345678`), so the same
 * person typed as `v-12.345.678` is recognised as a duplicate instead of creating a second owner.
 *
 * A RIF check digit is part of the same number: `j-12345678-9` is stored as `J-123456789`, exactly as
 * the feature document specifies.
 */
final class VenezuelanDocumentNormalizer
{
    public function normalize(string $raw): string
    {
        $cleaned = mb_strtoupper(str_replace([' ', '.'], '', trim($raw)));

        if (preg_match('/^([VEJ])-(.+)$/', $cleaned, $matches) !== 1) {
            throw InvalidDocumentIdException::forValue($raw);
        }

        $digits = (string) preg_replace('/\D/', '', $matches[2]);

        if ($digits === '') {
            throw InvalidDocumentIdException::forValue($raw);
        }

        return $matches[1].'-'.$digits;
    }

    /**
     * Presentation form for the UI (DESIGN.md §6): groups the digits in thousands, `V-12.345.678`.
     */
    public function format(string $normalized): string
    {
        $value = $this->normalize($normalized);

        [$prefix, $digits] = explode('-', $value, 2);

        $grouped = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $digits);

        return $prefix.'-'.$grouped;
    }
}
