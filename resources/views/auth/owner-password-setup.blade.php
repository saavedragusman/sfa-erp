@php
    /** @var string $token */
    /** @var string $email */
    /** @var bool $emailConfirmed */
    /** @var string|null $status */
    /** @var string $clinicName */
    /** @var string $primaryColor */
    /** @var string|null $clinicSlogan */
    /** @var string|null $logoUrl */
    /** @var string|null $contactEmail */
    /** @var string|null $phone */
    $hasPasswordError = $errors->has('password');
    $hasEmailError = $errors->has('email');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Define tu contraseña · {{ $clinicName }}</title>
    @vite('resources/css/tokens.css')
    @include('partials.design-tokens', ['primary' => $primaryColor])
    <style>
        *, *::before, *::after { box-sizing: border-box; }

        [hidden] { display: none !important; }

        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(155deg, var(--bg-app) 0%, var(--brand-calm) 100%);
            color: var(--text);
            font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
            font-size: 14px;
            line-height: 1.45;
            -webkit-font-smoothing: antialiased;
        }

        a {
            color: var(--brand-primary-strong);
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        a:hover { text-decoration-thickness: 2px; }

        a:focus-visible,
        .toggle:focus-visible,
        .submit:focus-visible {
            outline: 2px solid var(--brand-primary);
            outline-offset: 2px;
        }

        .shell {
            position: relative;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow: hidden;
        }

        .topbar {
            position: relative;
            z-index: 1;
            display: flex;
            flex-wrap: wrap;
            gap: 10px 24px;
            align-items: center;
            justify-content: space-between;
            padding: 14px 32px;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
            box-shadow: var(--shadow-rest);
        }

        .brand { display: flex; align-items: center; gap: 12px; min-width: 0; }

        .brand img {
            width: 42px;
            height: 42px;
            border-radius: var(--radius-pill);
            flex: none;
            object-fit: cover;
        }

        .brand-name {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            line-height: 20px;
            color: var(--text);
        }

        .brand-sub {
            margin: 2px 0 0;
            font-size: 12px;
            line-height: 16px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .topbar-links {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px 14px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .topbar-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--text-muted);
            text-decoration: none;
        }

        .topbar-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 44px;
            padding: 0 4px;
            border-radius: var(--radius-chip);
            color: var(--text-muted);
            text-decoration: none;
        }

        .topbar-link:hover { color: var(--brand-primary-strong); text-decoration: underline; }

        .topbar-sep {
            width: 1px;
            height: 16px;
            background: var(--border-strong);
            flex: none;
        }

        .topbar-links svg { width: 16px; height: 16px; flex: none; }

        .page {
            position: relative;
            z-index: 1;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 32px 44px;
        }

        .card {
            width: 100%;
            max-width: 520px;
            padding: 36px 36px 32px;
            background: var(--bg-card);
            border: 1.5px solid var(--brand-health);
            border-radius: 20px;
            box-shadow:
                inset 0 0 0 3px var(--bg-card),
                inset 0 0 0 4px var(--brand-affection-soft),
                var(--shadow-raised);
            text-align: center;
        }

        .card-logo {
            display: block;
            margin: 0 auto;
            width: 148px;
            height: 148px;
            border-radius: var(--radius-pill);
            object-fit: cover;
        }

        .greeting {
            margin: 14px 0 0;
            font-size: 20px;
            line-height: 26px;
            font-weight: 700;
            color: var(--brand-primary-strong);
        }

        .overline {
            display: inline-block;
            margin: 12px 0 0;
            padding: 5px 14px;
            border-radius: var(--radius-pill);
            background: var(--brand-health-soft);
            color: var(--state-ok-text);
            font-size: 11px;
            line-height: 14px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .title {
            margin: 14px 0 6px;
            font-size: 26px;
            line-height: 32px;
            font-weight: 700;
            color: var(--text);
        }

        .subtitle {
            margin: 0 0 24px;
            font-size: 14px;
            line-height: 20px;
            color: var(--text-muted);
            text-wrap: balance;
        }

        .field { margin: 0 0 16px; text-align: left; }

        .label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0 0 6px;
            font-size: 13px;
            line-height: 18px;
            font-weight: 600;
            color: var(--text);
        }

        .label-icon { width: 14px; height: 14px; color: var(--text-muted); flex: none; }

        .control {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 48px;
            padding: 0 12px;
            background: var(--bg-card);
            border: 1px solid var(--border-strong);
            border-radius: var(--radius-control);
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .control-readonly {
            background: var(--bg-subtle);
            border-color: var(--border);
        }

        .control-error {
            border-color: var(--state-urgent-border);
        }

        .control:focus-within {
            border-color: var(--brand-primary);
            outline: 2px solid var(--brand-primary);
            outline-offset: 2px;
        }

        .control > svg { width: 18px; height: 18px; color: var(--text-muted); flex: none; }

        .control input {
            flex: 1;
            min-width: 0;
            padding: 12px 0;
            border: 0;
            background: transparent;
            color: var(--text);
            font: inherit;
            font-size: 15px;
            line-height: 22px;
        }

        .control input:focus { outline: none; }

        .control input[readonly] { color: var(--text); font-weight: 500; }

        .control .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: var(--radius-pill);
            background: var(--brand-health-soft);
            color: var(--state-ok-text);
            font-size: 11px;
            line-height: 14px;
            font-weight: 700;
            white-space: nowrap;
            flex: none;
        }

        .control .badge svg { width: 13px; height: 13px; color: var(--state-ok-text); flex: none; }

        .toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            min-height: 44px;
            margin-right: -8px;
            padding: 0;
            border: 0;
            border-radius: var(--radius-chip);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            flex: none;
        }

        .toggle:hover { color: var(--brand-primary-strong); background: var(--bg-app); }

        .toggle svg { width: 18px; height: 18px; }

        .strength {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 6px 12px;
            margin: 8px 0 0;
        }

        .hint {
            margin: 0;
            font-size: 12px;
            line-height: 16px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .strength-meter {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .bars { display: inline-flex; gap: 4px; }

        .bars span {
            width: 24px;
            height: 5px;
            border-radius: var(--radius-pill);
            background: var(--divider);
            transition: background-color 150ms ease;
        }

        .strength-meter[data-level="weak"] .bars span.on { background: var(--state-urgent-border); }
        .strength-meter[data-level="medium"] .bars span.on { background: var(--state-warning-border); }
        .strength-meter[data-level="strong"] .bars span.on { background: var(--brand-health); }

        .strength-label {
            font-size: 12px;
            line-height: 16px;
            font-weight: 700;
            color: var(--text-muted);
        }

        .strength-meter[data-level="weak"] .strength-label { color: var(--state-urgent-text); }
        .strength-meter[data-level="medium"] .strength-label { color: var(--state-warning-text); }
        .strength-meter[data-level="strong"] .strength-label { color: var(--state-ok-text); }

        .submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 48px;
            margin: 8px 0 0;
            padding: 13px 24px;
            border: 0;
            border-radius: var(--radius-control);
            background: var(--brand-primary);
            color: var(--bg-card);
            font: inherit;
            font-size: 15px;
            line-height: 20px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: var(--shadow-rest);
            transition: filter 150ms ease, transform 100ms ease;
        }

        .submit:hover { filter: brightness(0.94); }

        .submit:active { transform: translateY(1px); }

        .submit svg { width: 18px; height: 18px; flex: none; }

        .banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border-radius: var(--radius-control);
            font-size: 13px;
            line-height: 19px;
            font-weight: 500;
            text-align: left;
        }

        .banner svg { width: 18px; height: 18px; flex: none; margin-top: 1px; }

        .notice {
            margin: 16px 0 0;
            background: var(--state-warning-bg);
            color: var(--state-warning-text);
            border: 1px solid var(--state-warning-border);
        }

        .alert {
            margin: 0 0 18px;
            background: var(--state-urgent-bg);
            color: var(--state-urgent-text);
            border: 1px solid var(--state-urgent-border);
        }

        .ok {
            margin: 0 0 18px;
            background: var(--brand-health-soft);
            color: var(--state-ok-text);
            border: 1px solid var(--brand-health);
        }

        .help {
            margin: 16px 0 0;
            font-size: 12px;
            line-height: 18px;
            color: var(--text-muted);
        }

        .footer {
            position: relative;
            z-index: 1;
            padding: 0 24px 28px;
            text-align: center;
            color: var(--text-muted);
            font-size: 12px;
            line-height: 18px;
        }

        .footer-mark {
            width: 36px;
            height: 2px;
            margin: 0 auto 12px;
            border-radius: var(--radius-pill);
            background: var(--border-strong);
        }

        .decor {
            position: absolute;
            color: var(--brand-health);
            opacity: 0.14;
            pointer-events: none;
            z-index: 0;
        }

        .decor-top { top: 44px; right: -16px; width: 280px; height: 280px; }

        .decor-bottom { bottom: -16px; left: -16px; width: 260px; height: 260px; }

        @media (max-width: 1023px) {
            .topbar { padding: 14px 24px; }
            .page { padding: 32px 24px 36px; }
            .decor-top { width: 210px; height: 210px; opacity: 0.11; }
            .decor-bottom { width: 190px; height: 190px; opacity: 0.11; }
        }

        @media (max-width: 639px) {
            body { font-size: 15px; }
            .topbar { padding: 12px 16px; gap: 6px 12px; }
            .brand img { width: 38px; height: 38px; }
            .brand-name { font-size: 14px; line-height: 18px; }
            .topbar-links { width: 100%; justify-content: flex-start; gap: 4px 12px; font-size: 12px; }
            .topbar-link { min-height: 36px; }
            .page { align-items: flex-start; padding: 20px 16px 28px; }
            .card { padding: 24px 20px; border-radius: var(--radius-card); }
            .card-logo { width: 124px; height: 124px; }
            .greeting { font-size: 18px; line-height: 24px; }
            .title { font-size: 22px; line-height: 28px; }
            .subtitle { font-size: 14px; margin-bottom: 20px; }
            .control-readonly {
                flex-wrap: wrap;
                row-gap: 6px;
                padding: 10px 12px;
            }
            .control-readonly input { padding: 2px 0; min-width: 180px; font-size: 14px; }
            .control-readonly .badge { margin-left: 28px; }
            .submit { min-height: 52px; }
            .decor { display: none; }
        }
    </style>
</head>
<body>
<div class="shell">
    <svg class="decor decor-top" viewBox="0 0 260 260" fill="none" aria-hidden="true">
        <path d="M245 15C205 55 170 95 142 152" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M210 50C188 44 176 30 176 14c16 0 30 12 34 36Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M188 78C164 74 150 62 146 44c18 2 34 14 42 34Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M166 110C144 108 130 98 124 80c18 2 34 12 42 30Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M216 56C228 74 242 84 256 84c-2-16-14-30-40-28Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M192 86C204 106 220 116 238 116c-4-18-18-32-46-30Z" fill="currentColor" fill-opacity="0.35"/>
        <ellipse cx="192" cy="176" rx="13" ry="11" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="176" cy="158" r="5" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="189" cy="152" r="5" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="203" cy="155" r="5" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="211" cy="166" r="4.5" fill="currentColor" fill-opacity="0.45"/>
        <ellipse cx="228" cy="214" rx="8" ry="7" fill="currentColor" fill-opacity="0.35"/>
        <circle cx="218" cy="203" r="3" fill="currentColor" fill-opacity="0.35"/>
        <circle cx="226" cy="199" r="3" fill="currentColor" fill-opacity="0.35"/>
        <circle cx="235" cy="201" r="3" fill="currentColor" fill-opacity="0.35"/>
    </svg>
    <svg class="decor decor-bottom" viewBox="0 0 260 260" fill="none" aria-hidden="true">
        <path d="M15 245C55 205 90 165 118 108" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        <path d="M50 210C72 216 84 230 84 246c-16 0-30-12-34-36Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M72 182C96 186 110 198 114 216c-18-2-34-14-42-34Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M94 150C116 152 130 162 136 180c-18-2-34-12-42-30Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M44 204C32 186 18 176 4 176c2 16 14 30 40 28Z" fill="currentColor" fill-opacity="0.35"/>
        <path d="M68 174C56 154 40 144 22 144c4 18 18 32 46 30Z" fill="currentColor" fill-opacity="0.35"/>
        <ellipse cx="68" cy="96" rx="12" ry="10" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="53" cy="80" r="4.5" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="65" cy="74" r="4.5" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="78" cy="77" r="4.5" fill="currentColor" fill-opacity="0.45"/>
        <circle cx="86" cy="87" r="4" fill="currentColor" fill-opacity="0.45"/>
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
                <span class="topbar-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.6a2 2 0 0 1-.5 2.1L8.1 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.6 2.6.7a2 2 0 0 1 1.9 2Z"/></svg>
                    Atención: {{ $phone }}
                </span>
                <span class="topbar-sep" aria-hidden="true"></span>
            @endif
            <a class="topbar-link" href="#ayuda-soporte">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 1 1 4.5 2.6c-.9.5-1.6 1.1-1.6 2.1"/><path d="M12 17h.01"/></svg>
                Ayuda
            </a>
        </div>
    </header>

    <main class="page">
        <div class="card">
            @if ($logoUrl !== null)
                <img class="card-logo" src="{{ $logoUrl }}" alt="{{ $clinicName }}">
            @endif

            <p class="greeting">Bienvenido</p>

            <p class="overline">Activación de cuenta de tutor</p>

            <h1 class="title">Define tu contraseña</h1>
            <p class="subtitle">Escribe la contraseña con la que entrarás a tu cuenta de tutor.</p>

            @if ($status)
                <div class="banner ok" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <span>{{ $status }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="banner alert" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('owner.password.update') }}" id="owner-password-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="field">
                    <label class="label" for="email">
                        Correo electrónico
                        <svg class="label-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </label>
                    <div class="control control-readonly{{ $hasEmailError ? ' control-error' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>
                        <input id="email" name="email" type="email" required readonly
                               value="{{ old('email', $email) }}" autocomplete="username"
                               @if ($hasEmailError) aria-invalid="true" @endif>
                        @if ($emailConfirmed)
                            <span class="badge">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 13 4 4L19 7"/></svg>
                                Tutor registrado
                            </span>
                        @endif
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="password">Contraseña</label>
                    <div class="control{{ $hasPasswordError ? ' control-error' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <input id="password" name="password" type="password" required minlength="8"
                               autocomplete="new-password" data-strength="password"
                               aria-describedby="password-hint password-strength-status"
                               @if ($hasPasswordError) aria-invalid="true" @endif>
                        <button type="button" class="toggle" data-toggle="password"
                                aria-label="Mostrar contraseña" aria-pressed="false">
                            <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg data-eye-closed hidden viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 4.2A10.9 10.9 0 0 1 12 4c6.4 0 10 8 10 8a18.5 18.5 0 0 1-2.2 3.2"/><path d="M6.6 6.6A18.5 18.5 0 0 0 2 12s3.6 8 10 8a10.9 10.9 0 0 0 5.4-1.4"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/></svg>
                        </button>
                    </div>
                    <div class="strength">
                        <p class="hint" id="password-hint">Mínimo 8 caracteres.</p>
                        <div class="strength-meter" data-strength-meter hidden>
                            <span class="bars" data-strength-bars aria-hidden="true">
                                <span></span><span></span><span></span><span></span>
                            </span>
                            <span class="strength-label" id="password-strength-status" data-strength-label aria-live="polite" aria-atomic="true"></span>
                        </div>
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="password_confirmation">Repite la contraseña</label>
                    <div class="control{{ $hasPasswordError ? ' control-error' : '' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                               autocomplete="new-password" data-toggle-target="password_confirmation"
                               @if ($hasPasswordError) aria-invalid="true" @endif>
                        <button type="button" class="toggle" data-toggle="password_confirmation"
                                aria-label="Mostrar contraseña" aria-pressed="false">
                            <svg data-eye-open viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg data-eye-closed hidden viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 4.2A10.9 10.9 0 0 1 12 4c6.4 0 10 8 10 8a18.5 18.5 0 0 1-2.2 3.2"/><path d="M6.6 6.6A18.5 18.5 0 0 0 2 12s3.6 8 10 8a10.9 10.9 0 0 0 5.4-1.4"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="8" r="4"/><path d="m11 11 9 9"/><path d="m17 17 2-2"/></svg>
                    Definir contraseña
                </button>
            </form>

            <div class="banner notice" id="ayuda-soporte">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                <span>Si el enlace ya expiró, pide uno nuevo en la clínica.</span>
            </div>

            @if ($contactEmail !== null)
                <p class="help">¿Tienes problemas? Ponte en contacto con recepción:
                    <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                </p>
            @endif
        </div>
    </main>

    <footer class="footer">
        <div class="footer-mark" aria-hidden="true"></div>
        <p style="margin:0;">&copy; {{ now()->year }} {{ $clinicName }}. Todos los derechos reservados.</p>
    </footer>
</div>

<script>
    document.querySelectorAll('[data-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.dataset.toggle);

            if (input === null) {
                return;
            }

            var showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            button.setAttribute('aria-pressed', showing ? 'true' : 'false');
            button.setAttribute('aria-label', showing ? 'Ocultar contraseña' : 'Mostrar contraseña');

            var openIcon = button.querySelector('[data-eye-open]');
            var closedIcon = button.querySelector('[data-eye-closed]');
            if (openIcon !== null && closedIcon !== null) {
                openIcon.hidden = showing;
                closedIcon.hidden = !showing;
            }
        });
    });

    (function () {
        var input = document.querySelector('[data-strength="password"]');
        var meter = document.querySelector('[data-strength-meter]');
        var holder = document.querySelector('[data-strength-bars]');
        var label = document.querySelector('[data-strength-label]');

        if (input === null || meter === null || holder === null || label === null) {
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
            meter.hidden = !visible;

            if (!visible) {
                meter.removeAttribute('data-level');
                label.textContent = '';
                return;
            }

            var level = score <= 1 ? 'weak' : (score <= 3 ? 'medium' : 'strong');
            meter.setAttribute('data-level', level);
            bars.forEach(function (bar, index) { bar.classList.toggle('on', index < score); });
            label.textContent = score <= 1 ? 'Débil' : (score <= 3 ? 'Media' : 'Segura');
        });
    })();
</script>
</body>
</html>
