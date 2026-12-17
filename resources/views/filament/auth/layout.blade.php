@php
    use App\Support\Branding\ClinicBranding;

    $brand = app(ClinicBranding::class);
    $clinicName = $brand->name();
    $logoUrl = $brand->logoUrl();
    $phone = $brand->phone();
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <div class="auth-shell">
        <svg class="auth-decor auth-decor-top" viewBox="0 0 260 260" fill="none" aria-hidden="true">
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
        <svg class="auth-decor auth-decor-bottom" viewBox="0 0 260 260" fill="none" aria-hidden="true">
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

        <main class="auth-page">
            {{ $slot }}
        </main>

        <footer class="auth-footer">
            <div class="auth-footer-mark" aria-hidden="true"></div>
            <p style="margin:0;">&copy; {{ now()->year }} {{ $clinicName }}. Todos los derechos reservados.</p>
        </footer>
    </div>
</x-filament-panels::layout.base>
