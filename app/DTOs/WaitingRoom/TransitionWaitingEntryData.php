<?php

declare(strict_types=1);

namespace App\DTOs\WaitingRoom;

use App\Enums\WaitingRoomStatus;

final readonly class TransitionWaitingEntryData
{
    public function __construct(
        public WaitingRoomStatus $targetStatus,
    ) {}
}
