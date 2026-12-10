<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Pages;

use App\Actions\Directory\RegisterOwnerAction;
use App\DTOs\Directory\OwnerData;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use App\Filament\Resources\Directory\OwnerResource;
use App\Filament\Resources\Directory\Pages\Concerns\HandlesDirectoryActionErrors;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOwner extends CreateRecord
{
    use HandlesDirectoryActionErrors;
    use ResolvesNumericRecord;

    protected static string $resource = OwnerResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return self::runDirectoryAction(
            fn (): Model => app(RegisterOwnerAction::class)->execute(self::directoryActor(), OwnerData::fromForm($data)),
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Tutor registrado.';
    }
}
