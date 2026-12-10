<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-06 / BR-08: once an owner has an account, `users.email` is required, so the owner email cannot be
 * emptied until the account is handled explicitly.
 */
final class CannotRemoveOwnerEmailException extends DomainException
{
    public const RULE = 'BR-06';

    public static function hasAccount(): self
    {
        return new self('An owner with a user account cannot drop its email: the account requires one.');
    }
}
