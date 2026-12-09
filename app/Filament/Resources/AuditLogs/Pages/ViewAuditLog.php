<?php

declare(strict_types=1);

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use App\Filament\Resources\Concerns\ResolvesNumericRecord;
use Filament\Resources\Pages\ViewRecord;

class ViewAuditLog extends ViewRecord
{
    use ResolvesNumericRecord;

    protected static string $resource = AuditLogResource::class;
}
