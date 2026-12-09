<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Pages;

use App\Actions\Directory\RegisterOwnerWithPatientAction;
use App\DTOs\Directory\OwnerWithPatientData;
use App\DTOs\Directory\RegisteredOwnerWithPatient;
use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use App\Filament\Resources\Directory\OwnerResource;
use App\Filament\Resources\Directory\Pages\Concerns\HandlesDirectoryActionErrors;
use App\Filament\Resources\Directory\Schemas\OwnerForm;
use App\Models\Owner;
use App\Models\Patient;
use App\Settings\ClinicSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class ListOwners extends ListRecords
{
    use HandlesDirectoryActionErrors;

    protected static string $resource = OwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            // BR-07: one transaction for the tutor and its first patient, only for actors allowed to
            // create both. The Action re-checks the permissions, so hiding it is not the guard.
            Action::make('quick_register')
                ->label('Alta rápida (tutor + mascota)')
                ->icon(Heroicon::OutlinedBolt)
                ->modalHeading('Alta rápida de tutor y mascota')
                ->modalSubmitActionLabel('Registrar')
                ->successNotificationTitle('Tutor y mascota registrados')
                ->schema([
                    Section::make('Tutor')
                        ->schema(OwnerForm::identityFields())
                        ->columns(2),
                    Section::make('Mascota')
                        ->schema([
                            TextInput::make('patient_name')
                                ->label('Nombre')
                                ->required()
                                ->maxLength(120),
                            Select::make('species')
                                ->label('Especie')
                                ->required()
                                ->options(PatientSpecies::options()),
                            Select::make('sex')
                                ->label('Sexo')
                                ->options(PatientSex::options())
                                ->default(PatientSex::Unknown->value),
                            DatePicker::make('birthdate')
                                ->label('Fecha de nacimiento')
                                ->maxDate(CarbonImmutable::today(app(ClinicSettings::class)->timezone))
                                ->helperText('No puede ser futura.'),
                            TextInput::make('microchip')
                                ->label('Microchip')
                                ->helperText('Microchip de 15 dígitos (opcional).'),
                        ])
                        ->columns(2),
                ])
                ->visible(fn (): bool => Gate::allows('create', Owner::class) && Gate::allows('create', Patient::class))
                ->action(function (array $data): void {
                    // The quick form names the patient explicitly; the DTO reads the patient `name`.
                    $state = $data;
                    $state['name'] = $data['patient_name'] ?? null;

                    self::runDirectoryAction(fn (): RegisteredOwnerWithPatient => app(RegisterOwnerWithPatientAction::class)
                        ->execute(self::directoryActor(), OwnerWithPatientData::fromForm($state)));
                }),
        ];
    }
}
