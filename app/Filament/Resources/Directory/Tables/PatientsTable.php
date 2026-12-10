<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Tables;

use App\Enums\PatientSex;
use App\Enums\PatientSpecies;
use App\Support\Directory\MicrochipNormalizer;
use DateTimeInterface;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PatientsTable
{
    public static function configure(Table $table): Table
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
                TextColumn::make('breed')
                    ->label('Raza')
                    ->placeholder('—'),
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
                TextColumn::make('owner.full_name')
                    ->label('Tutor')
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
