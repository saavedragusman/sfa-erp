<?php

declare(strict_types=1);

use App\Actions\Directory\RegisterOwnerAction;
use App\Actions\Directory\UpdateOwnerAction;
use App\DTOs\Directory\OwnerData;
use App\Enums\RoleName;
use App\Exceptions\Domain\CannotRemoveOwnerEmailException;
use App\Exceptions\Domain\DuplicateOwnerException;
use App\Exceptions\Domain\InvalidDocumentIdException;
use App\Exceptions\Domain\InvalidOwnerDataException;
use App\Exceptions\Domain\InvalidWhatsAppNumberException;
use App\Models\Owner;
use App\Models\User;
use App\Notifications\SetOwnerPasswordNotification;
use App\Providers\Filament\VetPanelProvider;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

require_once dirname(__DIR__).'/Settings/StaffTestHelpers.php';

beforeEach(function () {
    seedRoles();
    Notification::fake();
});

function ownerData(
    string $documentId = 'V-12345678',
    string $fullName = 'Ana Pérez',
    string $whatsapp = '+584141234567',
    ?string $email = null,
): OwnerData {
    return new OwnerData(documentId: $documentId, fullName: $fullName, whatsapp: $whatsapp, email: $email);
}

it('BR-06 rejects a second owner with the same document id', function () {
    $admin = userWithRole(RoleName::Admin);
    $action = app(RegisterOwnerAction::class);

    $action->execute($admin, ownerData());

    expect(fn () => $action->execute($admin, ownerData(email: 'otra@example.com')))
        ->toThrow(DuplicateOwnerException::class);

    expect(DuplicateOwnerException::RULE)->toBe('BR-06')
        ->and(Owner::count())->toBe(1)
        ->and(User::query()->where('email', 'otra@example.com')->exists())->toBeFalse();
});

it('BR-06 normalizes Venezuelan document id and validates E.164 whatsapp', function () {
    $admin = userWithRole(RoleName::Admin);
    $action = app(RegisterOwnerAction::class);

    $owner = $action->execute($admin, ownerData(documentId: ' v-12.345.678 ', whatsapp: '+58 414-123-4567'));

    expect($owner->document_id)->toBe('V-12345678')
        ->and($owner->whatsapp)->toBe('+584141234567')
        ->and($owner->full_name)->toBe('Ana Pérez');

    expect(fn () => $action->execute($admin, ownerData(documentId: 'V-87654321', whatsapp: '04141234567')))
        ->toThrow(InvalidWhatsAppNumberException::class);

    expect(fn () => $action->execute($admin, ownerData(documentId: 'X-87654321')))
        ->toThrow(InvalidDocumentIdException::class);

    expect(Owner::count())->toBe(1);
});

it('BR-06 rejects owner email that collides with an existing owner or staff user', function () {
    $admin = userWithRole(RoleName::Admin);
    $action = app(RegisterOwnerAction::class);

    User::factory()->create(['email' => 'staff@example.com']);

    expect(fn () => $action->execute($admin, ownerData(email: 'Staff@Example.com')))
        ->toThrow(DuplicateOwnerException::class);

    $action->execute($admin, ownerData(documentId: 'V-22222222', email: 'tutor@example.com'));

    expect(fn () => $action->execute($admin, ownerData(documentId: 'V-33333333', email: 'TUTOR@example.com')))
        ->toThrow(DuplicateOwnerException::class);

    expect(Owner::query()->where('email', 'tutor@example.com')->count())->toBe(1);
});

it('BR-06 forbids registering or updating an owner without directory permissions', function (RoleName $role) {
    $actor = userWithRole($role);
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData());

    expect(fn () => app(RegisterOwnerAction::class)->execute($actor, ownerData(documentId: 'V-87654321')))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(UpdateOwnerAction::class)->execute($actor, $owner, ownerData(fullName: 'Otro')))
        ->toThrow(AuthorizationException::class);

    expect(Owner::count())->toBe(1)
        ->and($owner->fresh()?->full_name)->toBe('Ana Pérez');
})->with([RoleName::Doctor, RoleName::Owner]);

it('BR-08 sends set-password link only for owners with email and only after commit', function () {
    $admin = userWithRole(RoleName::Admin);
    $action = app(RegisterOwnerAction::class);

    $withoutEmail = $action->execute($admin, ownerData(documentId: 'V-11111111'));

    expect($withoutEmail->user_id)->toBeNull();
    Notification::assertNothingSent();

    try {
        DB::transaction(function () use ($action, $admin): void {
            $action->execute($admin, ownerData(documentId: 'V-22222222', email: 'rollback@example.com'));
            Notification::assertNothingSent();

            throw new RuntimeException('outer rollback');
        });
    } catch (RuntimeException) {
    }

    Notification::assertNothingSent();

    $owner = $action->execute($admin, ownerData(documentId: 'V-33333333', email: 'tutor@example.com'));
    $user = $owner->user;

    expect($user)->not->toBeNull()
        ->and($user?->roles->pluck('name')->all())->toBe([RoleName::Owner->value]);

    Notification::assertSentToTimes($user, SetOwnerPasswordNotification::class, 1);
});

it('BR-08 does not send set-password link when transaction rolls back', function () {
    $admin = userWithRole(RoleName::Admin);

    try {
        DB::transaction(function () use ($admin): void {
            app(RegisterOwnerAction::class)->execute($admin, ownerData(email: 'rollback@example.com'));

            throw new RuntimeException('outer rollback');
        });
    } catch (RuntimeException) {
    }

    Notification::assertNothingSent();

    expect(Owner::count())->toBe(0)
        ->and(User::query()->where('email', 'rollback@example.com')->exists())->toBeFalse();
});

it('BR-08 creates owner without user account when email is omitted', function () {
    $admin = userWithRole(RoleName::Admin);

    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData());

    expect($owner->email)->toBeNull()
        ->and($owner->user_id)->toBeNull()
        ->and(User::query()->where('email', '!=', $admin->email)->count())->toBe(0);

    Notification::assertNothingSent();
});

it('BR-08 lets an owner set their password via the emailed link without granting vet panel access', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData(email: 'tutor@example.com'));
    $user = $owner->user?->fresh();

    expect($user)->not->toBeNull();

    $token = null;
    Notification::assertSentTo($user, SetOwnerPasswordNotification::class, function (SetOwnerPasswordNotification $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    expect($token)->not->toBeNull();

    $this->get('/cuenta/definir-contrasena/'.$token.'?email='.urlencode('tutor@example.com'))->assertOk();

    $this->post('/cuenta/definir-contrasena', [
        'token' => $token,
        'email' => 'tutor@example.com',
        'password' => 'nueva-clave-123',
        'password_confirmation' => 'nueva-clave-123',
    ])->assertRedirect();

    expect(Hash::check('nueva-clave-123', (string) $user?->fresh()?->password))->toBeTrue()
        ->and($user?->fresh()?->canAccessPanel(Panel::make()->id(VetPanelProvider::ID)))->toBeFalse();
});

it('BR-06 normalizes a RIF check digit into the document id', function () {
    $admin = userWithRole(RoleName::Admin);

    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData(documentId: 'j-12345678-9'));

    expect($owner->document_id)->toBe('J-123456789');
});

it('BR-06 rejects a blank full name and a malformed email before touching the database', function () {
    $admin = userWithRole(RoleName::Admin);
    $action = app(RegisterOwnerAction::class);

    expect(fn () => $action->execute($admin, ownerData(fullName: '   ')))
        ->toThrow(InvalidOwnerDataException::class)
        ->and(fn () => $action->execute($admin, ownerData(documentId: 'V-22222222', email: 'no-es-un-correo')))
        ->toThrow(InvalidOwnerDataException::class);

    expect(Owner::count())->toBe(0)
        ->and(InvalidOwnerDataException::RULE)->toBe('BR-06');
});

it('BR-08 refuses a staff reset token on the public owner page', function () {
    $staff = userWithRole(RoleName::Doctor);
    $staffToken = Password::broker()->createToken($staff);
    $before = (string) $staff->fresh()?->password;

    $this->post('/cuenta/definir-contrasena', [
        'token' => $staffToken,
        'email' => $staff->email,
        'password' => 'intento-de-toma-123',
        'password_confirmation' => 'intento-de-toma-123',
    ])->assertRedirect();

    expect((string) $staff->fresh()?->password)->toBe($before)
        ->and(Hash::check('intento-de-toma-123', (string) $staff->fresh()?->password))->toBeFalse();
});

it('BR-08 answers the same message for an unknown email and an invalid token', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData(email: 'tutor@example.com'));

    expect($owner->user)->not->toBeNull();

    $this->post('/cuenta/definir-contrasena', [
        'token' => 'token-que-no-existe',
        'email' => 'tutor@example.com',
        'password' => 'nueva-clave-123',
        'password_confirmation' => 'nueva-clave-123',
    ])->assertSessionHasErrors('email');

    $existing = session('errors')?->first('email');

    $this->post('/cuenta/definir-contrasena', [
        'token' => 'token-que-no-existe',
        'email' => 'desconocido@example.com',
        'password' => 'nueva-clave-123',
        'password_confirmation' => 'nueva-clave-123',
    ])->assertSessionHasErrors('email');

    expect(session('errors')?->first('email'))->toBe($existing);
});

it('BR-08 throttles the public owner password endpoint', function () {
    $route = collect(app('router')->getRoutes()->getRoutes())->first(
        fn ($route): bool => $route->getName() === 'owner.password.update',
    );

    expect($route?->middleware())->toContain('throttle:6,1');
});

it('BR-06 updates an owner and keeps the linked account email in sync', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData(email: 'ana@example.com'));

    $updated = app(UpdateOwnerAction::class)->execute($admin, $owner, ownerData(
        documentId: 'V-12345678',
        fullName: 'Ana P. Rojas',
        whatsapp: '+584149999999',
        email: 'Ana.Rojas@Example.com',
    ));

    expect($updated->fresh()?->full_name)->toBe('Ana P. Rojas')
        ->and($updated->fresh()?->whatsapp)->toBe('+584149999999')
        ->and($updated->fresh()?->email)->toBe('ana.rojas@example.com')
        ->and($updated->fresh()?->user?->email)->toBe('ana.rojas@example.com');

    // Changing the email of an existing account never re-sends the set-password link (BR-59 criterion).
    Notification::assertSentToTimes($updated->fresh()?->user, SetOwnerPasswordNotification::class, 1);
});

it('BR-08 provisions the account when an owner without email gains one', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData());

    expect($owner->user_id)->toBeNull();
    Notification::assertNothingSent();

    app(UpdateOwnerAction::class)->execute($admin, $owner, ownerData(email: 'nuevo@example.com'));

    $user = $owner->fresh()?->user;

    expect($user)->not->toBeNull()
        ->and($user?->roles->pluck('name')->all())->toBe([RoleName::Owner->value]);

    Notification::assertSentToTimes($user, SetOwnerPasswordNotification::class, 1);
});

it('BR-06 rejects removing the email of an owner that has an account', function () {
    $admin = userWithRole(RoleName::Admin);
    $owner = app(RegisterOwnerAction::class)->execute($admin, ownerData(email: 'ana@example.com'));

    expect(fn () => app(UpdateOwnerAction::class)->execute($admin, $owner, ownerData(email: null)))
        ->toThrow(CannotRemoveOwnerEmailException::class);

    expect($owner->fresh()?->email)->toBe('ana@example.com')
        ->and(CannotRemoveOwnerEmailException::RULE)->toBe('BR-06');
});

it('BR-08 keeps the owner password link valid for 24 hours', function () {
    expect(config('auth.passwords.owners.expire'))->toBe(1440)
        ->and(config('auth.passwords.owners.provider'))->toBe('users');
});
