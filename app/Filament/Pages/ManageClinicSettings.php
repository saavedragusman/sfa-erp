<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\Settings\UpdateClinicalSettingsAction;
use App\Actions\Settings\UpdateClinicSettingsAction;
use App\DTOs\Settings\ClinicalSettingsData;
use App\DTOs\Settings\ClinicSettingsData;
use App\Models\User;
use App\Settings\ClinicalSettings;
use App\Settings\ClinicSettings;
use BackedEnum;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * @property-read Schema $form
 *
 * Screen over UpdateClinicSettingsAction. The Action stays the authority (settings.manage).
 */
class ManageClinicSettings extends Page
{
    protected static ?string $slug = 'clinic-settings';

    protected static ?string $title = 'Ajustes de la clínica';

    protected static ?string $navigationLabel = 'Ajustes';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.manage-clinic-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && Gate::forUser($user)->allows('manage', ClinicSettings::class);
    }

    public function mount(): void
    {
        $this->form->fill(array_merge(
            app(ClinicSettings::class)->toArray(),
            ['doctor_patient_isolation' => app(ClinicalSettings::class)->doctor_patient_isolation],
        ));
    }

    public function form(Schema $schema): Schema
    {
        $zones = DateTimeZone::listIdentifiers();

        return $schema
            ->statePath('data')
            ->components([
                TextInput::make('name')->label('Nombre de la clínica')->required()->maxLength(255),
                TextInput::make('rif')->label('RIF')->maxLength(30),
                TextInput::make('phone')->label('Teléfono')->tel()->maxLength(30),
                TextInput::make('slogan')
                    ->label('Lema')
                    ->maxLength(120)
                    ->helperText('Se imprime bajo el nombre en las páginas públicas.'),
                TextInput::make('contact_email')
                    ->label('Correo de contacto')
                    ->email()
                    ->maxLength(120)
                    ->helperText('Se imprime en los documentos y en los correos a los tutores.'),
                TextInput::make('website')
                    ->label('Sitio web')
                    ->url()
                    ->maxLength(120)
                    ->placeholder('https://…'),
                Textarea::make('address')->label('Dirección')->maxLength(255),
                FileUpload::make('logo_path')
                    ->label('Logo')
                    ->image()
                    ->disk('public')
                    ->directory('branding')
                    ->maxSize(2048),
                ColorPicker::make('primary_color')->label('Color principal')->required()->regex('/^#[0-9a-fA-F]{6}$/'),
                Select::make('timezone')
                    ->label('Zona horaria')
                    ->options(array_combine($zones, $zones))
                    ->searchable()
                    ->required(),
                Section::make('Clínica')
                    ->description('Reglas operativas de visibilidad médica (BR-04).')
                    ->schema([
                        Toggle::make('doctor_patient_isolation')
                            ->label('Aislamiento de cartera médica')
                            ->helperText('Cuando está activo, cada médico solo ve los pacientes que tiene asignados en sala de espera.'),
                    ]),
            ]);
    }

    public function save(): void
    {
        /** @var User $actor */
        $actor = auth()->user();

        $state = $this->form->getState();
        $clinicalSettings = app(ClinicalSettings::class);
        $requestedIsolation = (bool) ($state['doctor_patient_isolation'] ?? $clinicalSettings->doctor_patient_isolation);

        try {
            app(UpdateClinicSettingsAction::class)->execute($actor, ClinicSettingsData::fromForm($state));

            if ($requestedIsolation !== $clinicalSettings->doctor_patient_isolation) {
                app(UpdateClinicalSettingsAction::class)->execute($actor, new ClinicalSettingsData($requestedIsolation));
            }
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title('No se guardó')->body(collect($exception->errors())->flatten()->implode(' '))->send();

            return;
        }

        Notification::make()->success()->title('Ajustes guardados')->send();

        $this->redirect(static::getUrl());
    }

    /**
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Guardar')->submit('save')];
    }
}
