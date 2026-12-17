<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory;

use App\Filament\Resources\Directory\Pages\CreatePatient;
use App\Filament\Resources\Directory\Pages\EditPatient;
use App\Filament\Resources\Directory\Pages\ListPatients;
use App\Filament\Resources\Directory\Schemas\PatientForm;
use App\Filament\Resources\Directory\Tables\PatientsTable;
use App\Models\Patient;
use App\Models\User;
use App\Queries\Clinical\AccessiblePatientsQuery;
use BackedEnum;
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
 * Screen over RegisterPatientAction / UpdatePatientAction (BR-09). The tutor is loaded with the row, so
 * the table never lazy loads it, and a patient is never deleted: those responses deny unconditionally.
 */
class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;

    protected static ?string $slug = 'patients';

    protected static ?string $modelLabel = 'mascota';

    protected static ?string $pluralModelLabel = 'Mascotas';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Operación Clínica';

    protected static ?int $navigationSort = 3;

    /**
     * @return Builder<Patient>
     */
    public static function getEloquentQuery(): Builder
    {
        $actor = auth()->user();

        if ($actor instanceof User) {
            return app(AccessiblePatientsQuery::class)->forUser($actor);
        }

        return Patient::query()->with('owner');
    }

    // Filament allows any ability the policy does not define, so every response is explicit.
    public static function getViewAnyAuthorizationResponse(): Response
    {
        return Gate::inspect('viewAny', Patient::class);
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return Gate::inspect('create', Patient::class);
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
        return PatientForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PatientsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPatients::route('/'),
            'create' => CreatePatient::route('/create'),
            'edit' => EditPatient::route('/{record}/edit'),
        ];
    }
}
