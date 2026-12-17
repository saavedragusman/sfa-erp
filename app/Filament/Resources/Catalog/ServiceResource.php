<?php

declare(strict_types=1);

namespace App\Filament\Resources\Catalog;

use App\Filament\Resources\Catalog\Pages\CreateService;
use App\Filament\Resources\Catalog\Pages\EditService;
use App\Filament\Resources\Catalog\Pages\ListServices;
use App\Filament\Resources\Catalog\Schemas\ServiceForm;
use App\Filament\Resources\Catalog\Tables\ServicesTable;
use App\Models\Service;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Screen over the catalog Actions (BR-63). The Actions stay the authority; the responses here only
 * hide what the actor cannot do. Archived services are reached through the table's TrashedFilter, so
 * the record query stays untouched. Filament allows any ability the policy omits, so every response is
 * explicit.
 */
class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $slug = 'services';

    protected static ?string $modelLabel = 'servicio';

    protected static ?string $pluralModelLabel = 'Servicios';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Gestión';

    protected static ?int $navigationSort = 1;

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return Gate::inspect('viewAny', Service::class);
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return Gate::inspect('create', Service::class);
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return Gate::inspect('update', $record);
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return Gate::inspect('delete', $record);
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return Gate::inspect('deleteAny', Service::class);
    }

    public static function form(Schema $schema): Schema
    {
        return ServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
