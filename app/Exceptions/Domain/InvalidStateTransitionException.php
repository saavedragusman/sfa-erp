<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use App\Enums\WaitingRoomStatus;
use DomainException;

final class InvalidStateTransitionException extends DomainException
{
    public const RULE = 'BR-21';

    public static function between(WaitingRoomStatus $from, WaitingRoomStatus $to): self
    {
        return new self("Waiting room entry cannot transition from '{$from->value}' to '{$to->value}'.");
    }

    public static function notWaitingForReassignment(WaitingRoomStatus $current): self
    {
        return new self("Waiting room entry in status '{$current->value}' cannot be reassigned.");
    }
}
