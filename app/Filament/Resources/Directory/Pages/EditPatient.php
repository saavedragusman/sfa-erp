<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Pages;

use App\Actions\Directory\UpdatePatientAction;
use App\DTOs\Directory\PatientData;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use App\Filament\Resources\Directory\Pages\Concerns\HandlesDirectoryActionErrors;
use App\Filament\Resources\Directory\PatientResource;
use App\Models\Patient;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPatient extends EditRecord
{
    use HandlesDirectoryActionErrors;
    use ResolvesNumericRecord;

    protected static string $resource = PatientResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return self::runDirectoryAction(function () use ($record, $data): Model {
            /** @var Patient $record */
            return app(UpdatePatientAction::class)
                ->execute(self::directoryActor(), $record, PatientData::fromForm($data, (int) ($data['owner_id'] ?? 0)));
        });
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Mascota actualizada.';
    }
}
