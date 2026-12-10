<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\RelationManagers;

use App\Actions\Directory\RegisterPatientAction;
use App\Actions\Directory\UpdatePatientAction;
use App\DTOs\Directory\PatientData;
use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use App\Filament\Resources\Directory\Pages\Concerns\HandlesDirectoryActionErrors;
use App\Filament\Resources\Directory\Schemas\PatientForm;
use App\Models\Owner;
use App\Models\Patient;
use App\Support\Directory\MicrochipNormalizer;
use DateTimeInterface;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PatientsRelationManager extends RelationManager
{
    use HandlesDirectoryActionErrors;

    protected static string $relationship = 'patients';

    protected static ?string $title = 'Mascotas';

    protected static ?string $modelLabel = 'mascota';

    protected static ?string $pluralModelLabel = 'Mascotas';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Schema $schema): Schema
    {
        // The tutor is the owner of this page, so the form never asks for it again.
        return $schema->components(PatientForm::fields());
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('species')
                    ->label('Especie')
                    ->badge()
                    ->formatStateUsing(fn (PatientSpecies $state): string => $state->label()),
                TextColumn::make('sex')
                    ->label('Sexo')
                    ->formatStateUsing(fn (PatientSex $state): string => $state->label()),
                TextColumn::make('birthdate')
                    ->label('Nacimiento')
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof DateTimeInterface
                        ? $state->format('d/m/Y')
                        : (is_string($state) ? $state : '')),
                TextColumn::make('microchip')
                    ->label('Microchip')
                    ->placeholder('—')
                    ->formatStateUsing(fn (mixed $state): ?string => is_string($state)
                        ? app(MicrochipNormalizer::class)->format($state)
                        : null),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Registrar mascota')
                    ->using(fn (array $data): Model => $this->handleRecordCreation($data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(fn (Model $record, array $data): Model => $this->handleRecordUpdate($record, $data)),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return self::runDirectoryAction(fn (): Model => app(RegisterPatientAction::class)
            ->execute(self::directoryActor(), PatientData::fromForm($data, $this->ownerId())));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return self::runDirectoryAction(function () use ($record, $data): Model {
            /** @var Patient $record */
            return app(UpdatePatientAction::class)
                ->execute(self::directoryActor(), $record, PatientData::fromForm($data, $this->ownerId()));
        });
    }

    private function ownerId(): int
    {
        /** @var Owner $owner */
        $owner = $this->getOwnerRecord();

        return (int) $owner->getKey();
    }
}
