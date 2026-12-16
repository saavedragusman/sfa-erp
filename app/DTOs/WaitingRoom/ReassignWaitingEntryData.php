<?php

declare(strict_types=1);

namespace App\DTOs\WaitingRoom;

final readonly class ReassignWaitingEntryData
{
    public function __construct(
        public int $doctorId,
    ) {}
}
