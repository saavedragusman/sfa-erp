<?php

declare(strict_types=1);

namespace App\Filament\Resources\Directory\Pages;

use App\Actions\Directory\UpdateOwnerAction;
use App\DTOs\Directory\OwnerData;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use App\Filament\Resources\Directory\OwnerResource;
use App\Filament\Resources\Directory\Pages\Concerns\HandlesDirectoryActionErrors;
use App\Models\Owner;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOwner extends EditRecord
{
    use HandlesDirectoryActionErrors;
    use ResolvesNumericRecord;

    protected static string $resource = OwnerResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return self::runDirectoryAction(function () use ($record, $data): Model {
            /** @var Owner $record */
            return app(UpdateOwnerAction::class)->execute(self::directoryActor(), $record, OwnerData::fromForm($data));
        });
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Tutor actualizado.';
    }
}
