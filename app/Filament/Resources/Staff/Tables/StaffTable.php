<?php

declare(strict_types=1);

namespace App\Filament\Resources\Staff\Tables;

use App\Actions\Settings\DeactivateStaffMemberAction;
use App\Enums\RoleName;
use App\Exceptions\Domain\CannotDeactivateStaffException;
use App\Exceptions\Domain\InvalidStaffRolesException;
use App\Models\User;
use App\Support\Staff\StaffRoles;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class StaffTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Correo')->searchable()->sortable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RoleName::from($state)->label()),
                TextColumn::make('deactivated_at')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state === null ? 'Activo' : 'Inactivo')
                    ->color(fn (mixed $state): string => $state === null ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'active' => 'Activos',
                        'inactive' => 'Inactivos',
                        'all' => 'Todos',
                    ])
                    ->default('active')
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? 'active') {
                        'active' => $query->whereNull('deactivated_at'),
                        'inactive' => $query->whereNotNull('deactivated_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Desactivar miembro del personal')
                    ->modalDescription('No podrá iniciar sesión ni recibir nuevas asignaciones. Su historial clínico y de auditoría se conserva.')
                    ->successNotificationTitle('Personal desactivado')
                    ->visible(fn (User $record): bool => self::canDeactivate($record))
                    ->action(function (User $record): void {
                        $actor = auth()->user();

                        if (! $actor instanceof User) {
                            return;
                        }

                        try {
                            app(DeactivateStaffMemberAction::class)->execute($actor, $record);
                        } catch (AuthorizationException) {
                            Notification::make()->danger()->title('No tienes permiso para realizar esta acción.')->send();
                        } catch (InvalidStaffRolesException) {
                            Notification::make()->danger()->title('Solo el personal puede desactivarse.')->send();
                        } catch (CannotDeactivateStaffException) {
                            Notification::make()->danger()->title('No se puede desactivar: es tu propia cuenta, un miembro ya inactivo o el último administrador activo.')->send();
                        }
                    }),
            ]);
    }

    private static function canDeactivate(User $record): bool
    {
        $actor = auth()->user();

        if (! $actor instanceof User || $actor->is($record) || ! $record->isActive()) {
            return false;
        }

        $gate = Gate::forUser($actor);

        if ($gate->denies('deactivateStaff', $record)) {
            return false;
        }

        return ! app(StaffRoles::class)->holdsAdmin($record) || $gate->allows('assignAdminRole', User::class);
    }
}
