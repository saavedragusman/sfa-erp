<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

final class CannotDeactivateStaffException extends DomainException
{
    public const RULE = 'BR-61';

    public static function selfDeactivation(): self
    {
        return new self('A staff member cannot deactivate their own account.');
    }

    public static function lastActiveAdmin(): self
    {
        return new self('The last active admin cannot be deactivated.');
    }

    public static function alreadyDeactivated(): self
    {
        return new self('The staff member is already deactivated.');
    }
}
