<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Tables;

use App\Support\Directory\VenezuelanDocumentNormalizer;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OwnersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_id')
                    ->label('Cédula / RIF')
                    ->searchable()
                    ->formatStateUsing(fn (mixed $state): string => is_string($state)
                        ? app(VenezuelanDocumentNormalizer::class)->format($state)
                        : ''),
                TextColumn::make('full_name')
                    ->label('Tutor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('whatsapp')
                    ->label('WhatsApp')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->placeholder('—'),
                // The badge reads `user_id`, so it never loads the account relation just to show it.
                TextColumn::make('user_id')
                    ->label('Cuenta')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state === null ? 'Sin cuenta' : 'Con cuenta')
                    ->color(fn (mixed $state): string => $state === null ? 'gray' : 'success'),
                TextColumn::make('patients_count')
                    ->label('Mascotas')
                    ->default(0)
                    ->alignEnd(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
