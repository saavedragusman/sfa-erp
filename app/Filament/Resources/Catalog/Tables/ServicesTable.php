<?php

declare(strict_types=1);

namespace App\Filament\Resources\Catalog\Tables;

use App\Actions\Catalog\DeactivateServiceAction;
use App\Actions\Catalog\RestoreServiceAction;
use App\Enums\ServiceCategory;
use App\Filament\Resources\Catalog\Pages\Concerns\HandlesServiceActionErrors;
use App\Models\Service;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ServicesTable
{
    use HandlesServiceActionErrors;

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Categoría')
                    ->badge()
                    ->formatStateUsing(fn (ServiceCategory $state): string => $state->label()),
                TextColumn::make('price_usd')
                    ->label('Precio')
                    ->formatStateUsing(fn (mixed $state): string => self::formatPrice((string) $state))
                    ->alignEnd(),
                TextColumn::make('duration_minutes')
                    ->label('Duración')
                    ->formatStateUsing(fn (mixed $state): string => (int) $state.' min')
                    ->alignEnd(),
            ])
            // BR-63: "Desactivar" is a soft delete; the filter uses the product word (archivados)
            // and sits above the table so archived services and their Restaurar action are reachable.
            ->filters([
                TrashedFilter::make()
                    ->label('Archivados')
                    ->placeholder('Activos')
                    ->trueLabel('Con archivados')
                    ->falseLabel('Solo archivados'),
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Service $record): bool => ! $record->trashed()),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Desactivar servicio')
                    ->modalDescription('Dejará de estar disponible para nuevas citas y entradas de sala. Su historial se conserva.')
                    ->successNotificationTitle('Servicio desactivado')
                    ->visible(fn (Service $record): bool => ! $record->trashed())
                    ->action(function (Service $record): void {
                        self::runServiceAction(fn (): Service => app(DeactivateServiceAction::class)->execute(self::serviceActor(), $record));
                    }),
                Action::make('restore')
                    ->label('Restaurar')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->requiresConfirmation()
                    ->modalHeading('Restaurar servicio')
                    ->modalDescription('Volverá a estar disponible para nuevas citas y entradas de sala.')
                    ->successNotificationTitle('Servicio restaurado')
                    ->visible(fn (Service $record): bool => $record->trashed())
                    ->action(function (Service $record): void {
                        self::runServiceAction(fn (): Service => app(RestoreServiceAction::class)->execute(self::serviceActor(), $record));
                    }),
            ]);
    }

    /**
     * `$ 25,00`: dot for thousands and comma for decimals, built from the exact decimal string so it
     * never goes through a float.
     */
    private static function formatPrice(string $price): string
    {
        $normalized = (string) BigDecimal::of($price)->toScale(2, RoundingMode::HalfUp);
        $parts = explode('.', $normalized);
        $integer = $parts[0];
        $decimals = $parts[1] ?? '00';

        $sign = str_starts_with($integer, '-') ? '-' : '';
        $grouped = implode('.', str_split(strrev(ltrim($integer, '-')), 3));

        return '$ '.$sign.strrev($grouped).','.$decimals;
    }
}
