<aside id="checkin-card" aria-label="Check-in rápido" class="wr-checkin">
    <div class="wr-checkin__bar" aria-hidden="true"></div>

    <div class="wr-checkin__body">
        <div>
            <h2 class="wr-checkin__title">Check-in rápido</h2>
            <p class="wr-muted-label">Ingreso a sala sin cita</p>
        </div>

        <form wire:submit="submit" class="wr-checkin__form">
            <div class="wr-field">
                <label for="wr-ci-search" class="wr-label">Tutor o mascota</label>
                <div class="wr-input-wrap">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="wr-input-wrap__icon" aria-hidden="true">
                        <path d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1 0 5.64 5.64a7.5 7.5 0 0 0 11.01 11.01z"></path>
                    </svg>
                    <input
                        id="wr-ci-search"
                        type="search"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Buscar por mascota, tutor o cédula…"
                        class="wr-input wr-input--with-icon"
                    >
                </div>

            <div class="wr-patient-list" role="listbox" aria-label="Resultados de mascotas">
                @forelse ($this->matchingPatients as $patient)
                    @php
                        $selected = $this->patientId === $patient->getKey();
                        $initial = mb_strtoupper(mb_substr($patient->name, 0, 1));
                    @endphp
                    <button
                        type="button"
                        wire:click="selectPatient({{ $patient->getKey() }})"
                        aria-pressed="{{ $selected ? 'true' : 'false' }}"
                        @class(['wr-patient-option', 'wr-patient-option--selected' => $selected])
                    >
                        <span class="wr-patient-option__avatar" aria-hidden="true">{{ $initial }}</span>
                        <span class="wr-patient-option__text">
                            <span class="wr-patient-option__name">
                                {{ $patient->name }}@if ($patient->breed) · {{ $patient->breed }}@endif
                            </span>
                            <span class="wr-patient-option__owner">
                                {{ $patient->owner->full_name }} · {{ $patient->owner->document_id }}
                            </span>
                        </span>
                        @if ($selected)
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="wr-patient-option__check">
                                <path d="M20 6 9 17l-5-5"></path>
                            </svg>
                        @endif
                    </button>
                @empty
                    <p class="wr-empty-inline">Sin coincidencias. Registra primero al tutor o mascota en Directorio.</p>
                @endforelse
            </div>

            @error('patientId')
                <p class="wr-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="wr-field">
            <p class="wr-label">Motivo</p>
            <div class="wr-chips-wrap">
                @foreach ($this->services as $service)
                    @php $isSelectedService = $this->serviceId === $service->getKey(); @endphp
                    <button
                        type="button"
                        wire:click="selectService({{ $service->getKey() }})"
                        aria-pressed="{{ $isSelectedService ? 'true' : 'false' }}"
                        @class(['wr-choice-chip', 'wr-choice-chip--active' => $isSelectedService])
                    >
                        {{ $service->name }}
                    </button>
                @endforeach
            </div>
            @error('serviceId')
                <p class="wr-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="wr-field">
            <p class="wr-label">Prioridad</p>
            <div class="wr-priority-grid">
                @foreach (\App\Enums\WaitingRoomPriority::cases() as $priorityCase)
                    @php $activePriority = $this->priority === $priorityCase->value; @endphp
                    <button
                        type="button"
                        wire:click="setPriority({{ $priorityCase->value }})"
                        aria-pressed="{{ $activePriority ? 'true' : 'false' }}"
                        @class([
                            'wr-priority-btn',
                            'wr-priority-btn--normal' => $priorityCase === \App\Enums\WaitingRoomPriority::Normal,
                            'wr-priority-btn--priority' => $priorityCase === \App\Enums\WaitingRoomPriority::Priority,
                            'wr-priority-btn--urgent' => $priorityCase === \App\Enums\WaitingRoomPriority::Urgent,
                            'is-selected' => $activePriority,
                        ])
                    >
                        {{ $priorityCase->label() }}
                    </button>
                @endforeach
            </div>
            @error('priority')
                <p class="wr-error">{{ $message }}</p>
            @enderror
        </div>

        @if ($this->selectedService?->category === \App\Enums\ServiceCategory::Grooming)
            <div class="wr-field">
                <label for="wr-ci-groomer" class="wr-label">Peluquero responsable</label>
                <input
                    id="wr-ci-groomer"
                    type="text"
                    wire:model="groomerName"
                    placeholder="Nombre del peluquero"
                    class="wr-input"
                >
                @error('groomerName')
                    <p class="wr-error">{{ $message }}</p>
                @enderror
            </div>
        @else
            <div class="wr-field">
                <label for="wr-ci-doctor" class="wr-label">
                    Médico
                    @if ($this->priority === \App\Enums\WaitingRoomPriority::Urgent->value)
                        <span class="wr-optional">(opcional en urgencia)</span>
                    @elseif ($this->selectedService?->category === \App\Enums\ServiceCategory::Other)
                        <span class="wr-optional">(opcional)</span>
                    @endif
                </label>
                <select id="wr-ci-doctor" wire:model="doctorId" class="wr-select">
                    <option value="">
                        {{ $this->priority === \App\Enums\WaitingRoomPriority::Urgent->value ? 'Sin asignar (urgencia abierta)' : 'Selecciona un médico…' }}
                    </option>
                    @foreach ($this->doctors as $doc)
                        <option value="{{ $doc->getKey() }}">{{ $doc->name }}</option>
                    @endforeach
                </select>
                @error('doctorId')
                    <p class="wr-error">{{ $message }}</p>
                @enderror
            </div>
        @endif

        <div class="wr-field">
            <label for="wr-ci-notes" class="wr-label">
                {{ $this->priority === \App\Enums\WaitingRoomPriority::Urgent->value ? 'Nota de triaje' : 'Observación' }}
                <span class="wr-optional">(opcional)</span>
            </label>
            <textarea
                id="wr-ci-notes"
                rows="2"
                wire:model="notes"
                placeholder="{{ $this->priority === \App\Enums\WaitingRoomPriority::Urgent->value ? 'Ej.: vómitos, fiebre, trauma' : 'Ej.: viene en ayunas, mascota nerviosa' }}"
                @class([
                    'wr-textarea',
                    'wr-textarea--urgent' => $this->priority === \App\Enums\WaitingRoomPriority::Urgent->value,
                ])
            ></textarea>
            @error('notes')
                <p class="wr-error">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="wr-btn wr-btn--submit">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 4v16m8-8H4"></path>
            </svg>
            <span>Ingresar a sala</span>
        </button>
        </form>
    </div>
</aside>
