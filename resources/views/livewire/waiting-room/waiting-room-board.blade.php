<div wire:poll.5s.visible class="wr-board">
    @if ($effectiveMode === 'doctor')
        @php
            $doctor = auth()->user();
            $initials = collect(explode(' ', trim((string) ($doctor?->name ?? 'M'))))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');
        @endphp

        <div class="wr-doctor-shell">
            <div class="wr-doctor-header">
                <div class="wr-doctor-identity">
                    <span class="wr-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div>
                        <p class="wr-muted-label">Mi fila de atención</p>
                        <h2 class="wr-doctor-name">{{ $doctor?->name }}</h2>
                    </div>
                </div>
                <span class="wr-live-pill">
                    <span class="wr-live-dot" aria-hidden="true"></span>
                    <span>En vivo · 5 s</span>
                </span>
            </div>

            <div class="wr-kpi-grid">
                <div class="wr-kpi">
                    <p class="wr-kpi__value">{{ $waitingQueue->count() }}</p>
                    <p class="wr-kpi__label">En espera</p>
                </div>
                <div class="wr-kpi">
                    <p class="wr-kpi__value">{{ $completedTodayCount }}</p>
                    <p class="wr-kpi__label">Atendidos hoy</p>
                </div>
                <div class="wr-kpi">
                    <p class="wr-kpi__value">{{ $openUrgenciesCount }}</p>
                    <p class="wr-kpi__label">Urgencias abiertas</p>
                </div>
            </div>

            @if ($currentInConsultation !== null)
                @php
                    $consultMinutes = $currentInConsultation->called_at !== null
                        ? max(0, (int) $currentInConsultation->called_at->diffInMinutes(now()))
                        : 0;
                @endphp
                <section class="wr-hero" aria-label="Paciente en consulta">
                    <div class="wr-hero__top">
                        <span class="wr-hero__overline">EN CONSULTA</span>
                        <span class="wr-hero__timer">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 2"></path>
                            </svg>
                            <span>{{ $consultMinutes }} min</span>
                        </span>
                    </div>

                    <div class="wr-hero__body">
                        <span class="wr-hero__icon" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="7" cy="8" r="1.8"></circle>
                                <circle cx="12" cy="6" r="1.8"></circle>
                                <circle cx="17" cy="8" r="1.8"></circle>
                                <path d="M12 11c-3 0-6 4-6 6.5 0 1.6 1.3 2.5 3 2.5 1.2 0 2-.5 3-.5s1.8.5 3 .5c1.7 0 3-.9 3-2.5C18 15 15 11 12 11z"></path>
                            </svg>
                        </span>
                        <div>
                            <p class="wr-hero__pet">{{ $currentInConsultation->patient->name }}</p>
                            <p class="wr-hero__sub">
                                {{ $currentInConsultation->patient->species->label() }}
                                @if ($currentInConsultation->patient->breed)
                                    · {{ $currentInConsultation->patient->breed }}
                                @endif
                                · {{ $currentInConsultation->patient->owner->full_name }}
                            </p>
                        </div>
                    </div>

                    <div class="wr-hero__actions">
                        <button
                            type="button"
                            wire:click="completeEntry({{ $currentInConsultation->getKey() }})"
                            class="wr-btn wr-btn--hero-primary"
                        >
                            Finalizar atención
                        </button>
                    </div>
                </section>
            @endif

            <section class="wr-doctor-list" aria-label="Siguen en mi fila">
                <div class="wr-section-head">
                    <h3 class="wr-section-head__title">Siguen en mi fila</h3>
                    <span class="wr-muted-label">Por prioridad y llegada</span>
                </div>

                @forelse ($waitingQueue as $entry)
                    <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" wire:key="doctor-card-{{ $entry->getKey() }}">
                        @if ($currentInConsultation !== null)
                            <button
                                type="button"
                                disabled
                                class="wr-btn wr-btn--disabled"
                            >
                                Llamar a consulta
                            </button>
                            <p class="wr-helper-text">
                                Finaliza la atención de {{ $currentInConsultation->patient->name }} para llamar al siguiente.
                            </p>
                        @else
                            <button
                                type="button"
                                wire:click="callEntry({{ $entry->getKey() }})"
                                @class([
                                    'wr-btn',
                                    'wr-btn--danger' => $entry->priority === \App\Enums\WaitingRoomPriority::Urgent,
                                    'wr-btn--primary' => $entry->priority !== \App\Enums\WaitingRoomPriority::Urgent,
                                ])
                            >
                                Llamar a consulta
                            </button>
                        @endif
                    </x-waiting-room.queue-card>
                @empty
                    <div class="wr-empty">
                        <p>No tienes pacientes esperando en este momento. Cuando recepción registre un ingreso aparecerá aquí en segundos.</p>
                    </div>
                @endforelse
            </section>
        </div>
    @else
        <div class="wr-board-header">
            <p class="wr-live-line">
                <span class="wr-live-dot" aria-hidden="true"></span>
                <span>En vivo · se actualiza cada 5 s</span>
            </p>

            <div role="tablist" aria-label="Filtrar por responsable" class="wr-tablist">
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $filterAssignee === 'all' ? 'true' : 'false' }}"
                    wire:click="setFilter('all')"
                    @class(['wr-tab', 'wr-tab--active' => $filterAssignee === 'all'])
                >
                    <span>Todos</span>
                    <span class="wr-tab__count">{{ $counts['total'] }}</span>
                </button>

                @foreach ($this->activeDoctors as $doc)
                    @php
                        $docFilter = 'doctor:'.$doc->getKey();
                        $docCount = $counts['by_doctor'][$doc->getKey()] ?? 0;
                    @endphp
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $filterAssignee === $docFilter ? 'true' : 'false' }}"
                        wire:click="setFilter('{{ $docFilter }}')"
                        @class(['wr-tab', 'wr-tab--active' => $filterAssignee === $docFilter])
                    >
                        <span>{{ $doc->name }}</span>
                        <span class="wr-tab__count">{{ $docCount }}</span>
                    </button>
                @endforeach

                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $filterAssignee === 'grooming' ? 'true' : 'false' }}"
                    wire:click="setFilter('grooming')"
                    @class(['wr-tab', 'wr-tab--active' => $filterAssignee === 'grooming'])
                >
                    <span>Peluquería</span>
                    <span class="wr-tab__count">{{ $counts['grooming'] }}</span>
                </button>

                @if ($counts['open_urgencies'] > 0)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $filterAssignee === 'open_urgencies' ? 'true' : 'false' }}"
                        wire:click="setFilter('open_urgencies')"
                        @class(['wr-tab', 'wr-tab--active' => $filterAssignee === 'open_urgencies'])
                    >
                        <span>Urgencias sin asignar</span>
                        <span class="wr-tab__count">{{ $counts['open_urgencies'] }}</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="wr-columns">
            <section class="wr-column" aria-label="En espera">
                <div class="wr-column__head">
                    <h2 class="wr-column__title">En espera</h2>
                    <span class="wr-column__count">{{ $waitingEntries->count() }}</span>
                </div>

                @forelse ($waitingEntries as $entry)
                    <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" wire:key="wait-card-{{ $entry->getKey() }}">
                        @if ($this->canCallEntry($entry))
                            <button
                                type="button"
                                wire:click="callEntry({{ $entry->getKey() }})"
                                @class([
                                    'wr-btn',
                                    'wr-btn--danger' => $entry->priority === \App\Enums\WaitingRoomPriority::Urgent,
                                    'wr-btn--primary' => $entry->priority !== \App\Enums\WaitingRoomPriority::Urgent,
                                ])
                            >
                                Llamar a consulta
                            </button>
                        @elseif ($entry->doctor_id === null && $entry->service->category !== \App\Enums\ServiceCategory::Clinical && $this->canManageEntry($entry))
                            <button
                                type="button"
                                wire:click="startNonClinicalEntry({{ $entry->getKey() }})"
                                class="wr-btn wr-btn--primary"
                            >
                                {{ $entry->service->category === \App\Enums\ServiceCategory::Grooming ? 'Iniciar sesión de spa' : 'Iniciar atención' }}
                            </button>
                        @endif

                        @if ($this->canReassignEntry($entry))
                            <div class="wr-reassign-row">
                                <select
                                    aria-label="Reasignar médico para {{ $entry->patient->name }}"
                                    wire:model="reassignDoctorIds.{{ $entry->getKey() }}"
                                    class="wr-select wr-select--compact"
                                >
                                    <option value="">Reasignar médico…</option>
                                    @foreach ($this->activeDoctors as $doc)
                                        @if ($doc->getKey() !== $entry->doctor_id)
                                            <option value="{{ $doc->getKey() }}">{{ $doc->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <button
                                    type="button"
                                    wire:click="reassignEntry({{ $entry->getKey() }})"
                                    class="wr-btn wr-btn--secondary wr-btn--compact"
                                >
                                    Reasignar
                                </button>
                            </div>
                        @endif

                        @if ($this->canManageEntry($entry))
                            <div class="wr-secondary-row">
                                <button
                                    type="button"
                                    wire:click="markNoShow({{ $entry->getKey() }})"
                                    class="wr-btn wr-btn--secondary wr-btn--compact"
                                >
                                    No asistió
                                </button>
                                <button
                                    type="button"
                                    wire:click="cancelEntry({{ $entry->getKey() }})"
                                    class="wr-btn wr-btn--secondary wr-btn--compact"
                                >
                                    Cancelar
                                </button>
                            </div>
                        @endif
                    </x-waiting-room.queue-card>
                @empty
                    <div class="wr-empty">
                        <p>No hay pacientes en espera. Usa el panel de check-in rápido para registrar la llegada.</p>
                    </div>
                @endforelse
            </section>

            <section class="wr-column" aria-label="En consulta">
                <div class="wr-column__head">
                    <h2 class="wr-column__title">En consulta</h2>
                    <span class="wr-column__count">{{ $inConsultationEntries->count() }}</span>
                </div>

                @forelse ($inConsultationEntries as $entry)
                    <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" wire:key="consult-card-{{ $entry->getKey() }}">
                        @if ($this->canCompleteEntry($entry))
                            <button
                                type="button"
                                wire:click="completeEntry({{ $entry->getKey() }})"
                                class="wr-btn wr-btn--soft"
                            >
                                Finalizar atención
                            </button>
                        @endif
                    </x-waiting-room.queue-card>
                @empty
                    <div class="wr-empty">
                        <p>No hay pacientes en consulta en este momento.</p>
                    </div>
                @endforelse
            </section>

            <section class="wr-column" aria-label="Atendidos hoy">
                <div class="wr-column__head">
                    <h2 class="wr-column__title">Atendidos hoy</h2>
                    <span class="wr-column__count">{{ $completedEntries->count() }}</span>
                </div>

                @forelse ($completedEntries as $entry)
                    <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" wire:key="done-card-{{ $entry->getKey() }}" />
                @empty
                    <div class="wr-empty">
                        <p>Aún no hay atenciones finalizadas en la jornada de hoy.</p>
                    </div>
                @endforelse
            </section>
        </div>
    @endif
</div>
