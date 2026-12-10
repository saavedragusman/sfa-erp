<?php

declare(strict_types=1);

namespace App\Exceptions\Domain;

use DomainException;

/**
 * BR-06: the normalized document id and the email (`citext`, only when it exists) are unique, and an
 * owner email never collides with the email of a user account (DEC-10).
 */
final class DuplicateOwnerException extends DomainException
{
    public const RULE = 'BR-06';

    public static function forDocumentId(string $documentId): self
    {
        return new self("Another owner already uses the document id \"{$documentId}\".");
    }

    public static function forEmail(string $email): self
    {
        return new self("The email \"{$email}\" already belongs to another owner or user account.");
    }
}
