<?php

declare(strict_types=1);

use App\DTOs\Directory\NewPatientData;
use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use App\Exceptions\Domain\InvalidPatientDataException;

it('BR-09 rejects an unknown species or sex in the form payload with a domain exception', function (array $payload) {
    expect(fn () => NewPatientData::fromForm($payload))->toThrow(InvalidPatientDataException::class);
})->with([
    'unknown species' => [['name' => 'Firulais', 'species' => 'dragon']],
    'unknown sex' => [['name' => 'Firulais', 'species' => 'dog', 'sex' => 'other']],
    'malformed birthdate' => [['name' => 'Firulais', 'species' => 'dog', 'birthdate' => 'no-es-fecha']],
]);

it('BR-09 reads a valid form payload into the typed patient DTO', function () {
    $data = NewPatientData::fromForm([
        'name' => '  Firulais  ',
        'species' => 'dog',
        'sex' => 'male',
        'birthdate' => '2020-05-04',
        'microchip' => '',
        'breed' => '',
    ]);

    expect($data->species)->toBe(PatientSpecies::Dog)
        ->and($data->sex)->toBe(PatientSex::Male)
        ->and($data->birthdate?->toDateString())->toBe('2020-05-04')
        ->and($data->microchip)->toBeNull()
        ->and($data->breed)->toBeNull();
});
