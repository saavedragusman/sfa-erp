@php
    use App\Support\Branding\ClinicBranding;

    /** @var \App\Filament\Auth\Login $this */
    $brand = app(ClinicBranding::class);
    $clinicName = $brand->name();
    $logoUrl = $brand->logoUrl();
    $contactEmail = $brand->contactEmail();
    $hasEmailError = $errors->has('data.email');
    $hasPasswordError = $errors->has('data.password');
@endphp

<div class="auth-card">
    @if ($logoUrl !== null)
        <img class="auth-card-logo" src="{{ $logoUrl }}" alt="{{ $clinicName }}">
    @endif

    <p class="auth-greeting">Bienvenido</p>

    <p class="auth-overline">Acceso del personal</p>

    <h1 class="auth-title" id="login-title">Inicia sesión</h1>
    <p class="auth-subtitle">Entra con tu correo y tu contraseña para abrir el panel de la clínica.</p>

    @if ($errors->any())
        <div class="auth-banner auth-alert" id="login-error" role="alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form wire:submit="authenticate" class="auth-form" aria-labelledby="login-title">
        <div class="auth-field">
            <label class="auth-label" for="email">
                Correo electrónico
                <svg class="auth-label-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            </label>
            <div @class(['auth-control', 'auth-control-error' => $hasEmailError])>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/></svg>
                <input id="email" name="email" type="email" wire:model="data.email" required
                       autocomplete="username" spellcheck="false" autocapitalize="none"
                       enterkeyhint="next" autofocus
                       @if ($hasEmailError) aria-invalid="true" aria-describedby="login-error" @endif>
            </div>
        </div>

        <div class="auth-field">
            <div class="auth-label-row">
                <label class="auth-label" for="password">Contraseña</label>
                @if (filament()->hasPasswordReset())
                    <a class="auth-link auth-forgot" href="{{ filament()->getRequestPasswordResetUrl() }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif
            </div>
            <div @class(['auth-control', 'auth-control-error' => $hasPasswordError]) x-data="{ show: false }">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                <input id="password" name="password" type="password" wire:model="data.password" required
                       x-bind:type="show ? 'text' : 'password'"
                       autocomplete="current-password" enterkeyhint="done"
                       @if ($hasPasswordError) aria-invalid="true" aria-describedby="login-error" @endif>
                <button type="button" class="auth-toggle" x-on:click="show = ! show"
                        x-bind:aria-pressed="show.toString()"
                        x-bind:aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                        aria-label="Mostrar contraseña" aria-pressed="false">
                    <svg x-show="! show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.9 4.2A10.9 10.9 0 0 1 12 4c6.4 0 10 8 10 8a18.5 18.5 0 0 1-2.2 3.2"/><path d="M6.6 6.6A18.5 18.5 0 0 0 2 12s3.6 8 10 8a10.9 10.9 0 0 0 5.4-1.4"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
        </div>

        <label class="auth-remember" for="remember">
            <input id="remember" name="remember" type="checkbox" wire:model="data.remember">
            <span>Mantener sesión abierta en este equipo</span>
        </label>

        <button type="submit" class="auth-submit" wire:loading.attr="disabled" wire:target="authenticate">
            <svg wire:loading.remove wire:target="authenticate" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/></svg>
            <span wire:loading.remove wire:target="authenticate">Iniciar sesión</span>
            <span wire:loading wire:target="authenticate">Entrando…</span>
        </button>
    </form>

    <div class="auth-banner auth-notice" id="ayuda-soporte">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        <span>¿No puedes entrar? Pide a administración que te reenvíe el enlace para definir tu contraseña.</span>
    </div>

    @if ($contactEmail !== null)
        <p class="auth-help">¿Tienes problemas? Escribe a recepción:
            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
        </p>
    @endif
</div>
