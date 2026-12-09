@php
    /** @var string $token */
    /** @var string $email */
    /** @var bool $emailConfirmed */
    /** @var string|null $status */
    /** @var string $clinicName */
    /** @var string|null $clinicSlogan */
    /** @var string|null $logoUrl */
    /** @var string|null $contactEmail */
    /** @var string|null $phone */
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Define tu contraseña · {{ $clinicName }}</title>
    @vite('resources/css/tokens.css')
    @include('partials.design-tokens', ['primary' => app(\App\Support\Branding\ClinicBranding::class)->primaryColor()])
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(160deg, var(--bg-app) 0%, var(--brand-calm) 100%);
            color: var(--text);
            font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
            font-size: 14px;
        }

        a { color: var(--brand-primary-strong); }

        .shell { position: relative; min-height: 100vh; overflow: hidden; }

        .topbar {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 12px 24px;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
        }

        .brand { display: flex; align-items: center; gap: 12px; }

        .brand img { width: 44px; height: 44px; border-radius: 999px; }

        .brand-name { margin: 0; font-size: 15px; font-weight: 700; line-height: 20px; }

        .brand-sub { margin: 0; font-size: 12px; color: var(--text-muted); }

        .topbar-links { display: flex; align-items: center; gap: 12px; font-size: 13px; color: var(--text-muted); }

        .topbar-links svg { width: 16px; height: 16px; vertical-align: -3px; }

        .page { position: relative; z-index: 1; display: flex; justify-content: center; padding: 32px 16px 48px; }

        .card {
            width: 100%;
            max-width: 640px;
            padding: 32px 28px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-card);
            box-shadow: 0 0 0 1px var(--brand-affection-soft), var(--shadow-raised);
            text-align: center;
        }

        .card-logo { width: 108px; height: 108px; border-radius: 999px; }

        .clinic-name {
            margin: 14px 0 0;
            font-family: 'Cinzel', ui-serif, Georgia, serif;
            font-size: 20px;
            line-height: 28px;
            font-weight: 700;
            letter-spacing: .02em;
            color: var(--brand-primary);
            text-transform: uppercase;
        }

        .clinic-slogan {
            margin: 6px 0 0;
            font-size: 16px;
            font-style: italic;
            color: var(--brand-affection-strong);
        }

        .overline {
            display: inline-block;
            margin: 18px 0 0;
            padding: 4px 14px;
            border-radius: var(--radius-pill);
            background: var(--brand-calm);
            color: var(--brand-health-strong);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .title { margin: 14px 0 6px; font-size: 26px; line-height: 32px; font-weight: 700; }

        .subtitle { margin: 0 0 24px; color: var(--text-muted); }

        .field { margin: 0 0 16px; text-align: left; }

        .label { display: block; margin: 0 0 6px; font-size: 13px; font-weight: 600; }

        .control {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 12px;
            background: var(--bg-card);
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-control);
        }

        .control:focus-within { border-color: var(--brand-primary); box-shadow: 0 0 0 2px var(--brand-calm); }

        .control svg { width: 18px; height: 18px; color: var(--text-muted); flex: none; }

        .control input {
            flex: 1;
            min-width: 0;
            padding: 13px 0;
            border: 0;
            background: transparent;
            color: var(--text);
            font: inherit;
            font-size: 15px;
        }

        .control input:focus { outline: none; }

        .control input[readonly] { color: var(--text-muted); }

        .control .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: var(--radius-pill);
            background: var(--brand-health-soft);
            color: var(--state-ok-text);
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .toggle { border: 0; background: transparent; padding: 0; cursor: pointer; line-height: 0; color: var(--text-muted); }

        .hint { margin: 6px 0 0; font-size: 12px; color: var(--text-muted); }

        .strength { display: flex; align-items: center; justify-content: space-between; margin: 6px 0 0; }

        .bars { display: flex; gap: 4px; }

        .bars span { width: 26px; height: 4px; border-radius: var(--radius-pill); background: var(--divider); }

        .bars span.on { background: var(--brand-health); }

        .strength-label { font-size: 12px; color: var(--text-muted); }

        .submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin: 8px 0 0;
            padding: 15px 24px;
            border: 0;
            border-radius: var(--radius-control);
            background: var(--brand-primary);
            color: #fff;
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
        }

        .submit svg { width: 18px; height: 18px; }

        .notice {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin: 16px 0 0;
            padding: 12px 14px;
            border-radius: var(--radius-control);
            background: var(--state-warning-bg);
            color: var(--state-warning-text);
            font-size: 13px;
            text-align: left;
        }

        .notice svg { width: 16px; height: 16px; flex: none; margin-top: 1px; }

        .alert {
            margin: 0 0 16px;
            padding: 12px 14px;
            border-radius: var(--radius-control);
            background: var(--state-urgent-bg);
            color: var(--state-urgent-text);
            font-size: 13px;
            text-align: left;
        }

        .ok {
            margin: 0 0 16px;
            padding: 12px 14px;
            border-radius: var(--radius-control);
            background: var(--brand-health-soft);
            color: var(--state-ok-text);
            font-size: 13px;
            text-align: left;
        }

        .help { margin: 18px 0 0; font-size: 12px; color: var(--text-muted); }

        .footer { position: relative; z-index: 1; padding: 0 24px 32px; text-align: center; color: var(--text-muted); font-size: 12px; }

        .decor { position: absolute; color: var(--brand-health); opacity: .16; pointer-events: none; }

        .decor-top { top: -60px; right: -60px; width: 320px; height: 320px; }

        .decor-bottom { bottom: -70px; left: -60px; width: 300px; height: 300px; }

        @media (max-width: 639px) {
            .card { padding: 24px 18px; }
            .title { font-size: 22px; line-height: 28px; }
            .clinic-name { font-size: 17px; }
        }
    </style>
</head>
<body>
<div class="shell">
    <svg class="decor decor-top" viewBox="0 0 200 200" fill="none" aria-hidden="true">
        <path d="M20 180C60 140 90 90 100 20c40 30 60 70 60 110 0 30-20 50-60 50" stroke="currentColor" stroke-width="2"/>
        <circle cx="150" cy="60" r="14" stroke="currentColor" stroke-width="2"/>
        <circle cx="176" cy="96" r="7" stroke="currentColor" stroke-width="2"/>
        <circle cx="130" cy="24" r="7" stroke="currentColor" stroke-width="2"/>
    </svg>
    <svg class="decor decor-bottom" viewBox="0 0 200 200" fill="none" aria-hidden="true">
        <path d="M180 20C140 60 110 110 100 180c-40-30-60-70-60-110 0-30 20-50 60-50" stroke="currentColor" stroke-width="2"/>
        <circle cx="50" cy="140" r="14" stroke="currentColor" stroke-width="2"/>
        <circle cx="24" cy="104" r="7" stroke="currentColor" stroke-width="2"/>
        <circle cx="70" cy="176" r="7" stroke="currentColor" stroke-width="2"/>
    </svg>

    <header class="topbar">
        <div class="brand">
            @if ($logoUrl !== null)
                <img src="{{ $logoUrl }}" alt="{{ $clinicName }}">
            @endif
            <div>
                <p class="brand-name">{{ $clinicName }}</p>
                <p class="brand-sub">Portal de Tutores</p>
            </div>
        </div>
        <div class="topbar-links">
            @if ($phone !== null)
                <span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.6a2 2 0 0 1-.5 2.1L8.1 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.6 2.6.7a2 2 0 0 1 1.9 2Z"/></svg>
                    Atención: {{ $phone }}
                </span>
            @endif
            <span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 1 1 4.5 2.6c-.9.5-1.6 1.1-1.6 2.1"/><path d="M12 17h.01"/></svg>
                Ayuda
            </span>
        </div>
    </header>

    <main class="page">
        <div class="card">
            @if ($logoUrl !== null)
                <img class="card-logo" src="{{ $logoUrl }}" alt="{{ $clinicName }}">
            @endif

            <p class="clinic-name">{{ $clinicName }}</p>

            @if ($clinicSlogan !== null)
                <p class="clinic-slogan">&laquo;{{ $clinicSlogan }}&raquo;</p>
            @endif

            <p class="overline">Activación de cuenta de tutor</p>

            <h1 class="title">Define tu contraseña</h1>
            <p class="subtitle">Escribe la contraseña con la que entrarás a tu cuenta de tutor.</p>

            @if ($status)
                <p class="ok">{{ $status }}</p>
            @endif

            @if ($errors->any())
                <p class="alert">{{ $errors->first() }}</p>
            @endif

            <form method="POST" action="{{ route('owner.password.update') }}" id="owner-password-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="field">
                    <label class="label" for="email">Correo electrónico</label>
                    <div class="control">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>
                        <input id="email" name="email" type="email" required readonly
                               value="{{ old('email', $email) }}" autocomplete="username">
                        @if ($emailConfirmed)
                            <span class="badge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                Tutor registrado
                            </span>
                        @endif
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="password">Contraseña</label>
                    <div class="control">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <input id="password" name="password" type="password" required minlength="8"
                               autocomplete="new-password" data-strength="password">
                        <button type="button" class="toggle" data-toggle="password" aria-label="Mostrar contraseña">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <div class="strength">
                        <p class="hint">Mínimo 8 caracteres.</p>
                        <span class="bars" data-strength-bars hidden>
                            <span></span><span></span><span></span><span></span>
                        </span>
                        <span class="strength-label" data-strength-label hidden></span>
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="password_confirmation">Repite la contraseña</label>
                    <div class="control">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                               autocomplete="new-password" data-toggle-target="password_confirmation">
                        <button type="button" class="toggle" data-toggle="password_confirmation" aria-label="Mostrar contraseña">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="8" cy="8" r="4"/><path d="m11 11 9 9"/><path d="m17 17 2-2"/></svg>
                    Definir contraseña
                </button>
            </form>

            <p class="notice">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v6"/><path d="M12 17h.01"/></svg>
                Si el enlace ya expiró, pide uno nuevo en la clínica.
            </p>

            @if ($contactEmail !== null)
                <p class="help">¿Tienes problemas? Ponte en contacto con recepción:
                    <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                </p>
            @endif
        </div>
    </main>

    <footer class="footer">
        <p style="margin:0 0 2px;">&copy; {{ now()->year }} {{ $clinicName }}. Todos los derechos reservados.</p>
        <p style="margin:0;">Clínica Veterinaria Integral · San Francisco de Asís</p>
    </footer>
</div>

<script>
    document.querySelectorAll('[data-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.toggle);

            if (input === null) {
                return;
            }

            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    (function () {
        var input = document.querySelector('[data-strength="password"]');
        var holder = document.querySelector('[data-strength-bars]');
        var label = document.querySelector('[data-strength-label]');

        if (input === null || holder === null || label === null) {
            return;
        }

        var bars = holder.querySelectorAll('span');

        input.addEventListener('input', function () {
            var value = input.value;
            var score = 0;

            if (value.length >= 8) score++;
            if (value.length >= 12) score++;
            if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
            if (/[0-9]/.test(value) || /[^A-Za-z0-9]/.test(value)) score++;

            var visible = value !== '';
            holder.hidden = !visible;
            label.hidden = !visible;
            bars.forEach(function (bar, index) { bar.classList.toggle('on', index < score); });
            label.textContent = score <= 1 ? 'Débil' : (score <= 3 ? 'Media' : 'Segura');
        });
    })();
</script>
</body>
</html>
