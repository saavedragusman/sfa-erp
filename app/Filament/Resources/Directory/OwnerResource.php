<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory;

use App\Filament\Resources\Directory\Pages\CreateOwner;
use App\Filament\Resources\Directory\Pages\EditOwner;
use App\Filament\Resources\Directory\Pages\ListOwners;
use App\Filament\Resources\Directory\RelationManagers\PatientsRelationManager;
use App\Filament\Resources\Directory\Schemas\OwnerForm;
use App\Filament\Resources\Directory\Tables\OwnersTable;
use App\Models\Owner;
use BackedEnum;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Screen over RegisterOwnerAction / UpdateOwnerAction (BR-06, BR-08). The Actions stay the authority;
 * the responses here only hide what the actor cannot do. An owner is never deleted, so those responses
 * deny unconditionally.
 */
class OwnerResource extends Resource
{
    protected static ?string $model = Owner::class;

    protected static ?string $slug = 'owners';

    protected static ?string $modelLabel = 'tutor';

    protected static ?string $pluralModelLabel = 'Tutores';

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Operación Clínica';

    protected static ?int $navigationSort = 2;

    /**
     * The patient count and the account are loaded with the row, so the table never lazy loads (BR-06).
     *
     * @return Builder<Owner>
     */
    public static function getEloquentQuery(): Builder
    {
        return Owner::query()
            ->withCount('patients')
            ->with('user');
    }

    // Filament allows any ability the policy does not define, so every response is explicit.
    public static function getViewAnyAuthorizationResponse(): Response
    {
        return Gate::inspect('viewAny', Owner::class);
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return Gate::inspect('create', Owner::class);
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return Gate::inspect('update', $record);
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Response::deny();
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return Response::deny();
    }

    public static function form(Schema $schema): Schema
    {
        return OwnerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OwnersTable::configure($table);
    }

    /**
     * @return array<class-string<RelationManager>>
     */
    public static function getRelations(): array
    {
        return [
            PatientsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwners::route('/'),
            'create' => CreateOwner::route('/create'),
            'edit' => EditOwner::route('/{record}/edit'),
        ];
    }
}
