<?php

declare(strict_types=1);

namespace App\Actions\Directory;

use App\DTOs\Directory\OwnerWithPatientData;
use App\DTOs\Directory\RegisteredOwnerWithPatient;
use App\Models\Owner;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * BR-07: registers an owner and its first patient in a single transaction, so the clinic never leaves a
 * tutor whose patient failed halfway.
 *
 * Both permissions are checked before the transaction opens: without `patients.create` the actor is
 * refused up front instead of creating an owner whose patient then fails. A patient failure rolls back
 * the owner, its user account and the post-commit set-password notification of BR-08.
 */
final class RegisterOwnerWithPatientAction
{
    public function __construct(
        private readonly RegisterOwnerAction $owners,
        private readonly RegisterPatientAction $patients,
    ) {}

    public function execute(User $actor, OwnerWithPatientData $data): RegisteredOwnerWithPatient
    {
        $gate = Gate::forUser($actor);

        $gate->authorize('create', Owner::class);
        $gate->authorize('create', Patient::class);

        return DB::transaction(function () use ($actor, $data): RegisteredOwnerWithPatient {
            $owner = $this->owners->execute($actor, $data->owner);
            $patient = $this->patients->execute($actor, $data->patient->toPatientData((int) $owner->getKey()));

            return new RegisteredOwnerWithPatient($owner, $patient);
        });
    }
}
