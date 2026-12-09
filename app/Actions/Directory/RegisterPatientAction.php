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
 * BR-09: registers a patient of an existing owner with an optional microchip of fifteen numeric digits
 * and a birthdate that is never in the future.
 *
 * The database constraints are the last line of defence, not the first: the microchip is normalized and
 * the birthdate is compared against the clinic timezone before the insert, so the domain exceptions
 * carry a stable message for the UI.
 */
final class RegisterPatientAction
{
    public function __construct(
        private readonly MicrochipNormalizer $microchips,
        private readonly MicrochipConflict $conflicts,
        private readonly ClinicSettings $settings,
    ) {}

    public function execute(User $actor, PatientData $data): Patient
    {
        Gate::forUser($actor)->authorize('create', Patient::class);

        $name = $this->assertName($data->name);
        $microchip = $this->microchips->normalize($data->microchip);
        $birthdate = $this->assertBirthdate($data->birthdate);

        try {
            return DB::transaction(function () use ($data, $name, $microchip, $birthdate): Patient {
                // BR-09: the patient always belongs to an owner that exists right now.
                $owner = Owner::query()->findOrFail($data->ownerId);

                $patient = new Patient;
                $patient->fill([
                    'owner_id' => $owner->getKey(),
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
