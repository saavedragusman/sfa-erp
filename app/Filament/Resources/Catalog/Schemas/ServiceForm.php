<?php

declare(strict_types=1);

namespace App\Filament\Resources\Catalog\Schemas;

use App\Enums\ServiceCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Nombre')
                ->required()
                ->maxLength(150),
            Select::make('category')
                ->label('Categoría')
                ->options(ServiceCategory::options())
                ->required(),
            TextInput::make('price_usd')
                ->label('Precio (USD)')
                ->required()
                ->regex('/^\d{1,12}(\.\d{1,2})?$/')
                ->helperText('Precio en USD, máximo 2 decimales.'),
            TextInput::make('duration_minutes')
                ->label('Duración')
                ->required()
                ->numeric()
                ->integer()
                ->helperText('Duración en minutos.'),
            Textarea::make('description')
                ->label('Descripción')
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }
}
