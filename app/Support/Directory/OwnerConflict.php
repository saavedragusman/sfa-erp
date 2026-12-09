<?php

declare(strict_types=1);

namespace App\Support\Directory;

use App\Exceptions\Domain\DuplicateOwnerException;
use Illuminate\Database\QueryException;
use Throwable;

/**
 * Maps the PostgreSQL unique violations (SQLSTATE 23505) of the owner documents and emails to domain
 * exceptions. Any other database error is returned untouched, so an unexpected failure is never
 * reported as a duplicate.
 */
final class OwnerConflict
{
    private const SQLSTATE_UNIQUE_VIOLATION = '23505';

    private const DOCUMENT_CONSTRAINT = 'owners_document_id_unique';

    /**
     * @var list<string>
     */
    private const EMAIL_CONSTRAINTS = ['owners_email_unique', 'users_email_unique'];

    public function translate(QueryException $exception, string $documentId, ?string $email): Throwable
    {
        if (($exception->errorInfo[0] ?? null) !== self::SQLSTATE_UNIQUE_VIOLATION) {
            return $exception;
        }

        $message = $exception->getMessage();

        if (str_contains($message, self::DOCUMENT_CONSTRAINT)) {
            return DuplicateOwnerException::forDocumentId($documentId);
        }

        foreach (self::EMAIL_CONSTRAINTS as $constraint) {
            if ($email !== null && str_contains($message, $constraint)) {
                return DuplicateOwnerException::forEmail($email);
            }
        }

        return $exception;
    }
}
