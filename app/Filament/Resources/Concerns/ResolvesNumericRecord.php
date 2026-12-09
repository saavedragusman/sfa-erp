<?php

declare(strict_types=1);

namespace App\Filament\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Record keys are bigints: a non-numeric segment must be a 404, never PostgreSQL's `22P02` mapped to a 500.
 */
trait ResolvesNumericRecord
{
    protected function resolveRecord(int|string $key): Model
    {
        if (! ctype_digit((string) $key)) {
            throw (new ModelNotFoundException)->setModel(static::getResource()::getModel(), [$key]);
        }

        return parent::resolveRecord($key);
    }
}
