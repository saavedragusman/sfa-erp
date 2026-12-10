<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\DTOs\Catalog\ServiceData;
use App\Exceptions\Domain\InvalidServiceException;
use App\Models\Service;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;
use Brick\Math\RoundingMode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * BR-63: creates or edits a service, keeping the price as an exact decimal with two decimals and the
 * duration strictly positive. The database constraints are the last line of defence, not the first.
 */
final class UpsertServiceAction
{
    private const SQLSTATE_UNIQUE_VIOLATION = '23505';

    private const SCALE = 2;

    public function execute(User $actor, ServiceData $data, ?Service $service = null): Service
    {
        $gate = Gate::forUser($actor);

        if ($service === null) {
            $gate->authorize('create', Service::class);
        } else {
            $gate->authorize('update', $service);
        }

        $name = trim($data->name);
        $price = $this->normalizePrice($data->priceUsd);

        if ($data->durationMinutes <= 0) {
            throw InvalidServiceException::nonPositiveDuration($data->durationMinutes);
        }

        try {
            return DB::transaction(function () use ($service, $name, $data, $price): Service {
                $saved = $service ?? new Service;
                $saved->fill([
                    'name' => $name,
                    'category' => $data->category,
                    'price_usd' => $price,
                    'duration_minutes' => $data->durationMinutes,
                    'description' => $data->description,
                ])->save();

                return $saved;
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === self::SQLSTATE_UNIQUE_VIOLATION) {
                throw InvalidServiceException::duplicateName($name);
            }

            throw $exception;
        }
    }

    /**
     * Returns the price as a plain decimal with exactly two decimals, or fails when it is not a
     * decimal that fits `numeric(14,2)`.
     */
    private function normalizePrice(string $price): string
    {
        $trimmed = trim($price);

        if (preg_match('/^-?\d{1,12}(\.\d{1,2})?$/', $trimmed) !== 1) {
            throw InvalidServiceException::malformedPrice($price);
        }

        try {
            $value = BigDecimal::of($trimmed);
        } catch (MathException) {
            throw InvalidServiceException::malformedPrice($price);
        }

        if ($value->isNegative()) {
            throw InvalidServiceException::negativePrice($price);
        }

        return (string) $value->toScale(self::SCALE, RoundingMode::HalfUp);
    }
}
