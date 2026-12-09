@php
    /** @var string $token */
    /** @var string $email */
    /** @var string|null $status */
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Define tu contraseña</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;color:#1f2937;">
<main style="max-width:32rem;margin:3rem auto;padding:2rem;background-color:#ffffff;border-radius:0.75rem;box-shadow:0 1px 3px rgba(0,0,0,0.1);">
    <h1 style="margin:0 0 0.5rem;font-size:1.5rem;line-height:2rem;color:#4A749C;">Define tu contraseña</h1>
    <p style="margin:0 0 1.5rem;font-size:0.95rem;line-height:1.5rem;">
        Escribe la contraseña con la que entrarás a tu cuenta de tutor.
    </p>

    @if ($status)
        <p style="margin:0 0 1.5rem;padding:0.75rem 1rem;border-radius:0.5rem;background-color:#ecfdf5;color:#065f46;font-size:0.95rem;">
            {{ $status }}
        </p>
    @endif

    @if ($errors->any())
        <div style="margin:0 0 1.5rem;padding:0.75rem 1rem;border-radius:0.5rem;background-color:#fef2f2;color:#991b1b;font-size:0.95rem;">
            <ul style="margin:0;padding-left:1.25rem;">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('owner.password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email" style="display:block;margin-bottom:0.35rem;font-size:0.9rem;font-weight:600;">Correo</label>
        <input id="email" name="email" type="email" required autocomplete="username"
               value="{{ old('email', $email) }}"
               style="width:100%;margin-bottom:1rem;padding:0.6rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:1rem;box-sizing:border-box;">

        <label for="password" style="display:block;margin-bottom:0.35rem;font-size:0.9rem;font-weight:600;">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="new-password"
               style="width:100%;margin-bottom:0.35rem;padding:0.6rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:1rem;box-sizing:border-box;">
        <p style="margin:0 0 1rem;font-size:0.8rem;color:#6b7280;">Mínimo 8 caracteres.</p>

        <label for="password_confirmation" style="display:block;margin-bottom:0.35rem;font-size:0.9rem;font-weight:600;">Repite la contraseña</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
               style="width:100%;margin-bottom:1.5rem;padding:0.6rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:1rem;box-sizing:border-box;">

        <button type="submit"
                style="width:100%;padding:0.75rem 1rem;border:0;border-radius:0.5rem;background-color:#4A749C;color:#ffffff;font-size:1rem;font-weight:600;cursor:pointer;">
            Definir contraseña
        </button>
    </form>

    <p style="margin:1.5rem 0 0;font-size:0.8rem;color:#6b7280;">
        Si el enlace ya expiró, pide uno nuevo en la clínica.
    </p>
</main>
</body>
</html>
