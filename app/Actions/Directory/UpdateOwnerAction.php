<?php

declare(strict_types=1);

namespace App\Actions\Directory;

use App\DTOs\Directory\OwnerData;
use App\Enums\RoleName;
use App\Exceptions\Domain\CannotRemoveOwnerEmailException;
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
 * BR-06 and BR-08: edits an owner and keeps the linked account coherent.
 *
 * - An owner without an account that gains an email gets the account and the post-commit link.
 * - An owner with an account keeps `users.email` in sync, without re-sending the link.
 * - An owner with an account never loses the email, because `users.email` is required.
 */
final class UpdateOwnerAction
{
    private const BROKER = 'owners';

    public function __construct(
        private readonly VenezuelanDocumentNormalizer $documents,
        private readonly WhatsAppNumberNormalizer $whatsapps,
        private readonly OwnerConflict $conflicts,
    ) {}

    public function execute(User $actor, Owner $owner, OwnerData $data): Owner
    {
        Gate::forUser($actor)->authorize('update', $owner);

        $documentId = $this->documents->normalize($data->documentId);
        $whatsapp = $this->whatsapps->normalize($data->whatsapp);
        $fullName = $this->assertFullName($data->fullName);
        $email = $this->assertEmail($data->email);

        try {
            return DB::transaction(function () use ($owner, $documentId, $fullName, $whatsapp, $email, $data): Owner {
                // The linked account is read with the row, never lazily, so the sync cannot guess wrong.
                $locked = Owner::query()->with('user')->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();

                $this->syncAccount($locked, $fullName, $email);

                $locked->fill([
                    'document_id' => $documentId,
                    'full_name' => $fullName,
                    'whatsapp' => $whatsapp,
                    'email' => $email,
                    'address' => $data->address,
                    'notes' => $data->notes,
                ])->save();

                return $locked;
            });
        } catch (QueryException $exception) {
            throw $this->conflicts->translate($exception, $documentId, $email);
        }
    }

    private function syncAccount(Owner $owner, string $fullName, ?string $email): void
    {
        $user = $owner->user;

        if ($user !== null) {
            if ($email === null) {
                throw CannotRemoveOwnerEmailException::hasAccount();
            }

            if (mb_strtolower($user->email) !== $email) {
                // BR-59 criterion: changing the email of an existing account never re-sends the link.
                $user->forceFill(['email' => $email])->save();
            }

            return;
        }

        if ($email !== null) {
            $this->provisionAccount($owner, $fullName, $email);
        }
    }

    /**
     * BR-08: same provisioning as the registration, so the link is sent only after the commit.
     */
    private function provisionAccount(Owner $owner, string $fullName, string $email): void
    {
        if (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            throw DuplicateOwnerException::forEmail($email);
        }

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
