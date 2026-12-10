<?php

declare(strict_types=1);

namespace App\Actions\Directory;

use App\DTOs\Directory\PatientData;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\User;
use App\Support\Directory\MicrochipConflict;
use App\Support\Directory\MicrochipNormalizer;
use App\Support\Directory\PatientRules;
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
        private readonly PatientRules $rules,
    ) {}

    public function execute(User $actor, Patient $patient, PatientData $data): Patient
    {
        Gate::forUser($actor)->authorize('update', $patient);

        $name = $this->rules->assertName($data->name);
        $microchip = $this->microchips->normalize($data->microchip);
        $birthdate = $this->rules->assertBirthdate($data->birthdate);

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
}
