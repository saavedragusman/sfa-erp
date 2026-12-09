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
 * emailed link. It uses the dedicated `owners` broker and `Password::defaults()` (`PasswordPolicy`) and
 * never signs the user in: an owner has no access to the staff panel.
 */
final class OwnerPasswordSetupController extends Controller
{
    private const BROKER = 'owners';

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

        $status = Password::broker(self::BROKER)->reset(
            $request->only(['email', 'password', 'password_confirmation', 'token']),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            },
        );

        $redirect = redirect()->route('owner.password.reset', [
            'token' => (string) $request->input('token'),
            'email' => (string) $request->input('email'),
        ]);

        if ($status === PasswordBroker::PASSWORD_RESET) {
            return $redirect->with('status', 'Tu contraseña quedó definida. Ya puedes entrar a tu cuenta.');
        }

        return $redirect->withErrors([
            'email' => $status === PasswordBroker::INVALID_USER
                ? 'No encontramos una cuenta con ese correo.'
                : 'El enlace no es válido o ya expiró. Solicita uno nuevo en la clínica.',
        ]);
    }
}
