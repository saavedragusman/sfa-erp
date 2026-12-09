<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-06: an owner needs a non-blank name, and its optional email must be a real address. The database
 * only enforces the name; the format of the email is the Action's job.
 */
final class InvalidOwnerDataException extends DomainException
{
    public const RULE = 'BR-06';

    public static function blankName(): self
    {
        return new self('The owner needs a full name.');
    }

    public static function malformedEmail(string $email): self
    {
        return new self("The owner email is not a valid address: \"{$email}\".");
    }
}
