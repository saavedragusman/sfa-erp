<?php

declare(strict_types=1);

namespace App\Filament\Resources\Catalog\Pages;

use App\Actions\Catalog\UpsertServiceAction;
use App\DTOs\Catalog\ServiceData;
use App\Filament\Resources\Catalog\Pages\Concerns\HandlesServiceActionErrors;
use App\Filament\Resources\Catalog\ServiceResource;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use App\Models\Service;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditService extends EditRecord
{
    use HandlesServiceActionErrors;
    use ResolvesNumericRecord;

    protected static string $resource = ServiceResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return self::runServiceAction(function () use ($record, $data): Model {
            /** @var Service $record */
            return app(UpsertServiceAction::class)->execute(self::serviceActor(), ServiceData::fromForm($data), $record);
        });
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Servicio actualizado.';
    }
}
