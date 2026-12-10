<?php

declare(strict_types=1);

namespace App\Actions\Directory;

use App\DTOs\Directory\OwnerData;
use App\Enums\RoleName;
use App\Exceptions\Domain\DuplicateOwnerException;
use App\Exceptions\Domain\InvalidOwnerDataException;
use App\Models\Owner;
use App\Models\User;
use App\Notifications\SetOwnerPasswordNotification;
use App\Support\Directory\OwnerConflict;
use App\Support\Directory\VenezuelanDocumentNormalizer;
use App\Support\Directory\WhatsAppNumberNormalizer;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * BR-06 and BR-08: registers an owner with a unique normalized document id, a mandatory E.164 WhatsApp
 * and an optional unique email. When the owner has an email it also gets an `owner` account, and the
 * set-password link is only queued after the transaction commits.
 *
 * The database constraints are the last line of defence, not the first: every value is normalized and
 * validated before the insert, so the domain exceptions carry a stable message for the UI.
 */
final class RegisterOwnerAction
{
    private const BROKER = 'owners';

    public function __construct(
        private readonly VenezuelanDocumentNormalizer $documents,
        private readonly WhatsAppNumberNormalizer $whatsapps,
        private readonly OwnerConflict $conflicts,
    ) {}

    public function execute(User $actor, OwnerData $data): Owner
    {
        Gate::forUser($actor)->authorize('create', Owner::class);

        $documentId = $this->documents->normalize($data->documentId);
        $whatsapp = $this->whatsapps->normalize($data->whatsapp);
        $fullName = $this->assertFullName($data->fullName);
        $email = $this->assertEmail($data->email);

        try {
            return DB::transaction(function () use ($documentId, $fullName, $whatsapp, $email, $data): Owner {
                // DEC-10: an owner email never shadows the account of a staff member.
                if ($email !== null && $this->accountEmailExists($email)) {
                    throw DuplicateOwnerException::forEmail($email);
                }

                $owner = new Owner;
                $owner->fill([
                    'document_id' => $documentId,
                    'full_name' => $fullName,
                    'whatsapp' => $whatsapp,
                    'email' => $email,
                    'address' => $data->address,
                    'notes' => $data->notes,
                    'user_id' => null,
                ])->save();

                if ($email !== null) {
                    $this->provisionAccount($owner, $fullName, $email);
                }

                return $owner;
            });
        } catch (QueryException $exception) {
            throw $this->conflicts->translate($exception, $documentId, $email);
        }
    }

    /**
     * BR-08: the account exists only when the owner has an email, and the set-password link is sent
     * exclusively after the commit, so a rollback leaves neither an account nor an email in the outbox.
     */
    private function provisionAccount(Owner $owner, string $fullName, string $email): void
    {
        // The owner defines the real password through the emailed link (BR-08).
        $user = User::create([
            'name' => $fullName,
            'email' => $email,
            'password' => Str::random(64),
        ]);

        // Account classification, never authorization: permissions are always checked as permissions.
        $user->assignRole(RoleName::Owner->value);

        $owner->user()->associate($user)->save();

        $token = Password::broker(self::BROKER)->createToken($user);

        DB::afterCommit(fn () => $user->notify(new SetOwnerPasswordNotification($token)));
    }

    private function accountEmailExists(string $email): bool
    {
        return User::query()->whereRaw('lower(email) = ?', [$email])->exists();
    }

    private function assertFullName(string $fullName): string
    {
        $trimmed = trim($fullName);

        if ($trimmed === '') {
            throw InvalidOwnerDataException::blankName();
        }

        return $trimmed;
    }

    /**
     * The email is optional; when it exists it is lowercased, trimmed and validated, because the citext
     * column would happily store anything.
     */
    private function assertEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $normalized = mb_strtolower(trim($email));

        if ($normalized === '') {
            return null;
        }

        if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidOwnerDataException::malformedEmail($normalized);
        }

        return $normalized;
    }
}
