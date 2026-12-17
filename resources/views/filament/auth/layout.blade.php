@php
    use App\Support\Branding\ClinicBranding;

    $brand = app(ClinicBranding::class);
    $clinicName = $brand->name();
    $logoUrl = $brand->logoUrl();
    $phone = $brand->phone();
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <div class="auth-shell">
        <header class="auth-topbar">
            <div class="auth-brand">
                @if ($logoUrl !== null)
                    <img class="auth-brand-logo" src="{{ $logoUrl }}" alt="{{ $clinicName }}">
                @endif
                <div>
                    <p class="auth-brand-name">{{ $clinicName }}</p>
                    <p class="auth-brand-sub">Acceso del personal</p>
                </div>
            </div>
            <div class="auth-topbar-links">
                @if ($phone !== null)
                    <span class="auth-topbar-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.6a2 2 0 0 1-.5 2.1L8.1 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.6 2.6.7a2 2 0 0 1 1.9 2Z"/></svg>
                        Atención: {{ $phone }}
                    </span>
                    <span class="auth-topbar-sep" aria-hidden="true"></span>
                @endif
                <a class="auth-topbar-link" href="#ayuda-soporte">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 1 1 4.5 2.6c-.9.5-1.6 1.1-1.6 2.1"/><path d="M12 17h.01"/></svg>
                    Ayuda
                </a>
            </div>
        </header>

        <div class="auth-stage">
            @include('partials.auth-decoration', ['prefix' => 'auth-'])

            <main class="auth-page">
                {{ $slot }}
            </main>

            <footer class="auth-footer">
                <div class="auth-footer-mark" aria-hidden="true"></div>
                <p style="margin:0;">&copy; {{ now()->year }} {{ $clinicName }}. Todos los derechos reservados.</p>
            </footer>
        </div>
    </div>
</x-filament-panels::layout.base>
