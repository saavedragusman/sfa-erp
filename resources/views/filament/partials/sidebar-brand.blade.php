<div class="fi-vet-brand">
    <div class="fi-vet-brand__medallion">
        <div class="fi-vet-brand__plate">
            @if (filled($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $name }}" class="fi-vet-brand__img" />
            @else
                <svg class="fi-vet-brand__svg" viewBox="0 0 24 24" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 21c-4.5-2.4-8-6-8-10.8A5.2 5.2 0 0 1 12 6a5.2 5.2 0 0 1 8 4.2c0 4.8-3.5 8.4-8 10.8z" stroke="var(--brand-affection)" stroke-width="1.7" />
                    <path d="M9.5 11.5h5M12 9v5" stroke="var(--brand-health)" stroke-width="2" />
                </svg>
            @endif
        </div>
    </div>

    <div class="fi-vet-brand__text">
        <span class="fi-vet-brand__name" title="{{ $name }}">{{ $name }}</span>
        <span class="fi-vet-brand__sub">ERP Veterinario</span>
    </div>
</div>
