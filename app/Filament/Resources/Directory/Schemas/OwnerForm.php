<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OwnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ...self::identityFields(),
            Textarea::make('address')
                ->label('Dirección')
                ->rows(2),
            Textarea::make('notes')
                ->label('Notas')
                ->rows(2),
        ]);
    }

    /**
     * The tutor identity typed by reception: reused by the full form and by the quick registration
     * header action (BR-07), so the Venezuelan formats are asked once.
     *
     * @return array<int, TextInput>
     */
    public static function identityFields(): array
    {
        return [
            TextInput::make('document_id')
                ->label('Cédula o RIF')
                ->required()
                ->regex('/^[VEJvej]-?[0-9.]+$/')
                ->helperText('Formato V-12345678, E-12345678 o J-123456789.'),
            TextInput::make('full_name')
                ->label('Nombre completo')
                ->required()
                ->maxLength(150),
            TextInput::make('whatsapp')
                ->label('WhatsApp')
                ->required()
                ->helperText('Formato internacional, por ejemplo +584141234567.'),
            TextInput::make('email')
                ->label('Correo')
                ->email()
                ->helperText('Opcional. Si lo agregas, el tutor recibe un enlace para definir su contraseña.'),
        ];
    }
}
