<?php

declare(strict_types=1);

namespace App\Filament\Resources\Catalog\Pages;

use App\Actions\Catalog\UpsertServiceAction;
use App\DTOs\Catalog\ServiceData;
use App\Filament\Resources\Catalog\Pages\Concerns\HandlesServiceActionErrors;
use App\Filament\Resources\Catalog\ServiceResource;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateService extends CreateRecord
{
    use HandlesServiceActionErrors;
    use ResolvesNumericRecord;

    protected static string $resource = ServiceResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return self::runServiceAction(
            fn (): Model => app(UpsertServiceAction::class)->execute(self::serviceActor(), ServiceData::fromForm($data)),
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Servicio creado.';
    }
}
