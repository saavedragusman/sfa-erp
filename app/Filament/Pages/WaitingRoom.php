<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\Permission;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Screen 05 / 06 (BR-18 to BR-22): reactive waiting room page. Never polls at page level; only
 * `WaitingRoomBoard` polls with `wire:poll.5s.visible` (CONSTITUTION.md §7).
 */
class WaitingRoom extends Page
{
    protected static ?string $slug = 'waiting-room';

    protected static ?string $title = 'Sala de espera';

    protected static ?string $navigationLabel = 'Sala de espera';

    protected static BackedEnum|string|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Operación Clínica';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.waiting-room';

    public string $mode = 'board';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->isActive()
            && $user->checkPermissionTo(Permission::WaitingRoomView->value);
    }

    public function mount(): void
    {
        $this->mode = $this->canViewAll() ? 'board' : 'doctor';
    }

    public function switchMode(string $mode): void
    {
        if ($mode === 'board' && $this->canViewAll()) {
            $this->mode = 'board';

            return;
        }

        if ($mode === 'doctor' && $this->canCall()) {
            $this->mode = 'doctor';
        }
    }

    public function canViewAll(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->checkPermissionTo(Permission::WaitingRoomViewAll->value);
    }

    public function canCall(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->checkPermissionTo(Permission::WaitingRoomCall->value);
    }

    public function canCheckIn(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->checkPermissionTo(Permission::WaitingRoomCheckIn->value);
    }
}
