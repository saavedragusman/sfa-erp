<?php

declare(strict_types=1);

namespace App\Support\Directory;

use App\Exceptions\Domain\DuplicateMicrochipException;
use Illuminate\Database\QueryException;
use Throwable;

/**
 * Maps the PostgreSQL unique violation (SQLSTATE 23505) of `patients_microchip_unique` to a domain
 * exception. Any other database error is returned untouched, so an unexpected failure is never
 * reported as a duplicate.
 */
final class MicrochipConflict
{
    private const SQLSTATE_UNIQUE_VIOLATION = '23505';

    private const MICROCHIP_CONSTRAINT = 'patients_microchip_unique';

    public function translate(QueryException $exception, ?string $microchip): Throwable
    {
        if ($microchip === null) {
            return $exception;
        }

        if (($exception->errorInfo[0] ?? null) !== self::SQLSTATE_UNIQUE_VIOLATION) {
            return $exception;
        }

        if (! str_contains($exception->getMessage(), self::MICROCHIP_CONSTRAINT)) {
            return $exception;
        }

        return DuplicateMicrochipException::forMicrochip($microchip);
    }
}
