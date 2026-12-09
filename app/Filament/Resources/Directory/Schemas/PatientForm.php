<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Schemas;

use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use App\Models\Owner;
use App\Settings\ClinicSettings;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ...self::fields(),
            Select::make('owner_id')
                ->label('Tutor')
                ->required()
                ->searchable()
                ->options(fn (): array => Owner::query()
                    ->orderBy('full_name')
                    ->pluck('full_name', 'id')
                    ->map(fn (mixed $name): string => (string) $name)
                    ->all()),
        ]);
    }

    /**
     * The patient fields without its owner, reused by the relation manager of the owner file, where the
     * tutor is already known (BR-09).
     *
     * @return array<int, Component>
     */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->label('Nombre')
                ->required()
                ->maxLength(120),
            Select::make('species')
                ->label('Especie')
                ->required()
                ->options(PatientSpecies::options()),
            TextInput::make('breed')
                ->label('Raza')
                ->maxLength(120),
            Select::make('sex')
                ->label('Sexo')
                ->options(PatientSex::options())
                ->default(PatientSex::Unknown->value),
            DatePicker::make('birthdate')
                ->label('Fecha de nacimiento')
                ->maxDate(CarbonImmutable::today(app(ClinicSettings::class)->timezone))
                ->helperText('No puede ser futura.'),
            TextInput::make('color')
                ->label('Color')
                ->maxLength(120),
            TextInput::make('microchip')
                ->label('Microchip')
                ->helperText('15 dígitos, opcional. Acepta espacios o guiones.'),
            Textarea::make('notes')
                ->label('Notas')
                ->rows(2),
        ];
    }
}
