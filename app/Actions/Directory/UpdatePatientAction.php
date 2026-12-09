<?php

declare(strict_types=1);

namespace App\Actions\Directory;

use App\DTOs\Directory\PatientData;
use App\Exceptions\Domain\InvalidPatientBirthdateException;
use App\Exceptions\Domain\InvalidPatientDataException;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\User;
use App\Settings\ClinicSettings;
use App\Support\Directory\MicrochipConflict;
use App\Support\Directory\MicrochipNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * BR-09: edits a patient with the same normalization and the same birthdate guard as the registration.
 * A patient only changes owner towards an owner that exists, so the file never loses its tutor.
 */
final class UpdatePatientAction
{
    public function __construct(
        private readonly MicrochipNormalizer $microchips,
        private readonly MicrochipConflict $conflicts,
        private readonly ClinicSettings $settings,
    ) {}

    public function execute(User $actor, Patient $patient, PatientData $data): Patient
    {
        Gate::forUser($actor)->authorize('update', $patient);

        $name = $this->assertName($data->name);
        $microchip = $this->microchips->normalize($data->microchip);
        $birthdate = $this->assertBirthdate($data->birthdate);

        try {
            return DB::transaction(function () use ($patient, $data, $name, $microchip, $birthdate): Patient {
                $ownerId = $data->ownerId;

                if ($ownerId !== (int) $patient->owner_id) {
                    $ownerId = (int) Owner::query()->findOrFail($ownerId)->getKey();
                }

                $patient->fill([
                    'owner_id' => $ownerId,
                    'name' => $name,
                    'species' => $data->species,
                    'breed' => $data->breed,
                    'sex' => $data->sex,
                    'birthdate' => $birthdate,
                    'color' => $data->color,
                    'microchip' => $microchip,
                    'notes' => $data->notes,
                ])->save();

                return $patient;
            });
        } catch (QueryException $exception) {
            throw $this->conflicts->translate($exception, $microchip);
        }
    }

    private function assertName(string $name): string
    {
        $trimmed = trim($name);

        if ($trimmed === '') {
            throw InvalidPatientDataException::blankName();
        }

        return $trimmed;
    }

    /**
     * BR-09: "today" is the clinic day, because the server stores dates whose boundary is Venezuela.
     */
    private function assertBirthdate(?CarbonImmutable $birthdate): ?CarbonImmutable
    {
        if ($birthdate === null) {
            return null;
        }

        $today = CarbonImmutable::today($this->settings->timezone);

        if ($birthdate->startOfDay()->greaterThan($today)) {
            throw InvalidPatientBirthdateException::inFuture($birthdate->toDateString());
        }

        return $birthdate;
    }
}
