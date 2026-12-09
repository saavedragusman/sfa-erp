<?php

declare(strict_types=1);

namespace App\DTOs\Directory;

use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Validated patient form state before the owner is known (BR-09). The quick registration of BR-07 uses
 * it because the patient is typed before the owner exists, and `toPatientData()` binds it afterwards.
 *
 * The values arrive as typed by the operator: the microchip normalizer and the birthdate guard run
 * inside the Actions, so the DTO never guesses.
 */
final readonly class NewPatientData
{
    public function __construct(
        public string $name,
        public PatientSpecies $species,
        public ?string $breed = null,
        public PatientSex $sex = PatientSex::Unknown,
        public ?CarbonImmutable $birthdate = null,
        public ?string $color = null,
        public ?string $microchip = null,
        public ?string $notes = null,
    ) {}

    /**
     * A patient never changes owner while it is being registered, so the owner id is added here.
     */
    public function toPatientData(int $ownerId): PatientData
    {
        return new PatientData(
            ownerId: $ownerId,
            name: $this->name,
            species: $this->species,
            breed: $this->breed,
            sex: $this->sex,
            birthdate: $this->birthdate,
            color: $this->color,
            microchip: $this->microchip,
            notes: $this->notes,
        );
    }

    /**
     * @param  array<string, mixed>  $data  Validated patient form state.
     */
    public static function fromForm(array $data): self
    {
        $breed = $data['breed'] ?? null;
        $color = $data['color'] ?? null;
        $microchip = $data['microchip'] ?? null;
        $notes = $data['notes'] ?? null;
        $species = $data['species'] ?? null;
        $sex = $data['sex'] ?? null;
        $birthdate = $data['birthdate'] ?? null;

        return new self(
            name: (string) ($data['name'] ?? ''),
            species: $species instanceof PatientSpecies ? $species : PatientSpecies::from((string) $species),
            breed: $breed === null || $breed === '' ? null : (string) $breed,
            sex: $sex instanceof PatientSex ? $sex : ($sex === null || $sex === '' ? PatientSex::Unknown : PatientSex::from((string) $sex)),
            birthdate: self::birthdate($birthdate),
            color: $color === null || $color === '' ? null : (string) $color,
            microchip: $microchip === null || $microchip === '' ? null : (string) $microchip,
            notes: $notes === null || $notes === '' ? null : (string) $notes,
        );
    }

    private static function birthdate(mixed $birthdate): ?CarbonImmutable
    {
        if ($birthdate instanceof CarbonImmutable) {
            return $birthdate;
        }

        if ($birthdate instanceof DateTimeInterface) {
            return CarbonImmutable::instance($birthdate);
        }

        if (! is_string($birthdate) || trim($birthdate) === '') {
            return null;
        }

        // A date from a form is a calendar day; the timezone belongs to the clinic, not to the payload.
        return CarbonImmutable::parse($birthdate)->startOfDay();
    }
}
