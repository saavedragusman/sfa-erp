<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Pages;

use App\Actions\Directory\RegisterPatientAction;
use App\DTOs\Directory\PatientData;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use App\Filament\Resources\Directory\Pages\Concerns\HandlesDirectoryActionErrors;
use App\Filament\Resources\Directory\PatientResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePatient extends CreateRecord
{
    use HandlesDirectoryActionErrors;
    use ResolvesNumericRecord;

    protected static string $resource = PatientResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return self::runDirectoryAction(fn (): Model => app(RegisterPatientAction::class)
            ->execute(self::directoryActor(), PatientData::fromForm($data, (int) ($data['owner_id'] ?? 0))));
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Mascota registrada.';
    }
}
