<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/**
 * BR-08: the public, minimal page where a tutor defines the password of their owner account from the
 * emailed link. It uses the dedicated `owners` broker and the app's default password rule
 * (`PasswordPolicy`, through `PasswordRule::defaults()`) and never signs the user in: an owner has no
 * access to the staff panel.
 *
 * The page only serves accounts that actually belong to a tutor, and every failure answers the same
 * message: a staff reset token is not a voucher here, and the endpoint never confirms whether an
 * email has an account.
 */
final class OwnerPasswordSetupController extends Controller
{
    private const BROKER = 'owners';

    private const FAILED_MESSAGE = 'El enlace no es válido, ya expiró o el correo no corresponde a la cuenta.';

    public function show(Request $request, string $token): View
    {
        return view('auth.owner-password-setup', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $owner = $this->ownerAccount((string) $request->input('email'));

        if ($owner === null) {
            return $this->failed($request);
        }

        $status = Password::broker(self::BROKER)->reset(
            [
                'email' => $owner->email,
                'password' => (string) $request->input('password'),
                'password_confirmation' => (string) $request->input('password_confirmation'),
                'token' => (string) $request->input('token'),
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return $this->failed($request);
        }

        return $this->form($request)->with('status', 'Tu contraseña quedó definida. Ya puedes entrar a tu cuenta.');
    }

    /**
     * The account behind the typed email, only when it is a tutor account (it has an `owners` row).
     */
    private function ownerAccount(string $email): ?User
    {
        $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->first();

        if (! $user instanceof User || ! $user->owner()->exists()) {
            return null;
        }

        return $user;
    }

    private function failed(Request $request): RedirectResponse
    {
        return $this->form($request)->withErrors(['email' => self::FAILED_MESSAGE]);
    }

    private function form(Request $request): RedirectResponse
    {
        return redirect()->route('owner.password.reset', [
            'token' => (string) $request->input('token'),
            'email' => (string) $request->input('email'),
        ]);
    }
}
