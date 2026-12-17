<div @class(['wr-board', 'wr-board--general' => $effectiveMode === 'board'])>
    @if ($effectiveMode === 'doctor')
        @php
            $doctor = auth()->user();
            $initials = collect(explode(' ', trim((string) ($doctor?->name ?? 'M'))))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->implode('');

            $waitingCount = $waitingQueue->count();
            $maxWaitMinutes = $waitingQueue->isNotEmpty()
                ? (int) $waitingQueue->max(
                    fn (\App\Models\WaitingRoomEntry $entry): int => max(0, (int) $entry->checked_in_at->diffInMinutes(now())),
                )
                : 0;

            $consultElapsedSeconds = $currentInConsultation !== null && $currentInConsultation->called_at !== null
                ? max(0, (int) $currentInConsultation->called_at->diffInSeconds(now()))
                : 0;
            $consultMinutes = intdiv($consultElapsedSeconds, 60);
            $consultRemainderSeconds = $consultElapsedSeconds % 60;

            $attendedSubText = match ($completedTodayCount) {
                0 => 'Jornada iniciada · Ritmo estable',
                1 => '1 consulta completada hoy',
                default => "{$completedTodayCount} consultas completadas hoy",
            };

            $urgentInQueueCount = $waitingQueue
                ->filter(fn (\App\Models\WaitingRoomEntry $entry): bool => $entry->priority === \App\Enums\WaitingRoomPriority::Urgent)
                ->count();
            $hasOpenUrgencies = $urgentInQueueCount > 0;
            $urgencySubText = match ($urgentInQueueCount) {
                0 => 'Sin emergencias en fila',
                1 => '1 urgencia esperando llamado',
                default => "{$urgentInQueueCount} urgencias esperando llamado",
            };
        @endphp

        <div wire:poll.5s.visible class="wr-doc-shell">
            {{-- 1. Cabecera del médico + Pill En vivo · 5 s --}}
            <header class="wr-doc-header">
                <div class="wr-doc-identity-pill">
                    <div class="wr-doc-avatar-wrap" aria-hidden="true">
                        <span class="wr-doc-avatar">{{ $initials }}</span>
                        <span class="wr-doc-avatar-dot"></span>
                    </div>
                    <div class="wr-doc-identity-text">
                        <p class="wr-doc-identity-kicker">Mi fila de atención</p>
                        <h2 class="wr-doc-name">{{ $doctor?->name }}</h2>
                    </div>
                </div>

                <div
                    wire:ignore
                    x-data="{
                        seconds: 5,
                        circumference: 59.69,
                        pulsing: false,
                        timerId: null,
                        unhook: null,
                        get dashOffset() {
                            return (((5 - this.seconds) / 5) * this.circumference).toFixed(2);
                        },
                        pulse() {
                            this.pulsing = false;
                            requestAnimationFrame(() => {
                                this.pulsing = true;
                            });
                            setTimeout(() => {
                                this.pulsing = false;
                            }, 1150);
                        },
                        init() {
                            this.timerId = setInterval(() => {
                                if (document.hidden) {
                                    return;
                                }
                                this.seconds = this.seconds <= 1 ? 5 : this.seconds - 1;
                            }, 1000);

                            const rootEl = this.$el.closest('[wire\\:id]');
                            const componentId = rootEl ? rootEl.getAttribute('wire:id') : null;

                            if (window.Livewire && typeof window.Livewire.hook === 'function') {
                                this.unhook = window.Livewire.hook('morphed', ({ component }) => {
                                    if (!componentId || component?.id === componentId) {
                                        this.seconds = 5;
                                        this.pulse();
                                    }
                                });
                            }
                        },
                        destroy() {
                            if (this.timerId) {
                                clearInterval(this.timerId);
                                this.timerId = null;
                            }
                            if (typeof this.unhook === 'function') {
                                this.unhook();
                                this.unhook = null;
                            }
                        }
                    }"
                    class="wr-doc-live-pill"
                    aria-live="off"
                >
                    <span class="wr-doc-live-ripple" :class="{ 'is-pulsing': pulsing }" aria-hidden="true"></span>
                    <div class="wr-doc-live-ring" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9.5" class="wr-doc-live-ring__track"></circle>
                            <circle
                                cx="12"
                                cy="12"
                                r="9.5"
                                class="wr-doc-live-ring__progress"
                                stroke-dasharray="59.69"
                                :stroke-dashoffset="dashOffset"
                            ></circle>
                        </svg>
                        <span class="wr-doc-live-ring__dot"></span>
                    </div>
                    <div class="wr-doc-live-text">
                        <span>En vivo</span>
                        <span class="wr-doc-live-sep" aria-hidden="true">·</span>
                        <span class="wr-doc-live-seconds" x-text="`${seconds} s`">5 s</span>
                    </div>
                </div>
            </header>

            {{-- 2. Tira de 3 KPIs animados --}}
            <section class="wr-doc-kpi-grid" aria-label="Indicadores de mi fila">
                {{-- KPI 1: En espera --}}
                <article
                    wire:key="doctor-kpi-waiting"
                    x-data="{
                        prev: {{ $waitingCount }},
                        popping: false,
                        observer: null,
                        init() {
                            const valEl = this.$refs.val;
                            if (!valEl) return;
                            this.observer = new MutationObserver(() => {
                                const next = Number(valEl.dataset.kpiValue ?? 0);
                                if (next !== this.prev) {
                                    this.prev = next;
                                    this.popping = false;
                                    requestAnimationFrame(() => { this.popping = true; });
                                    setTimeout(() => { this.popping = false; }, 480);
                                }
                            });
                            this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                        },
                        destroy() {
                            if (this.observer) this.observer.disconnect();
                        }
                    }"
                    class="wr-doc-kpi"
                >
                    <svg class="wr-doc-kpi__watermark" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="7.5" cy="9" r="2" />
                        <circle cx="12" cy="6.5" r="2.2" />
                        <circle cx="16.5" cy="9" r="2" />
                        <path d="M12 11.5c-3.2 0-5.5 2.4-5.5 4.8 0 1.6 1.2 2.7 2.8 2.7 1.1 0 1.9-.4 2.7-.4s1.6.4 2.7.4c1.6 0 2.8-1.1 2.8-2.7 0-2.4-2.3-4.8-5.5-4.8z" />
                    </svg>

                    <div class="wr-doc-kpi__top">
                        <div>
                            <span class="wr-doc-kpi__label">En espera</span>
                            <div class="wr-doc-kpi__val-row">
                                <span
                                    x-ref="val"
                                    data-kpi-value="{{ $waitingCount }}"
                                    class="wr-doc-kpi__value"
                                    :class="{ 'is-popping': popping }"
                                >{{ $waitingCount }}</span>
                                <span class="wr-doc-kpi__badge wr-doc-kpi__badge--calm">en cola</span>
                            </div>
                        </div>

                        <div wire:ignore class="wr-doc-wave" aria-hidden="true">
                            <span class="wr-doc-wave__bar"></span>
                            <span class="wr-doc-wave__bar"></span>
                            <span class="wr-doc-wave__bar"></span>
                            <span class="wr-doc-wave__bar"></span>
                            <span class="wr-doc-wave__bar"></span>
                        </div>
                    </div>

                    <div class="wr-doc-kpi__foot">
                        <span class="wr-doc-kpi__meta">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 8v4l3 3"></path>
                            </svg>
                            <span>{{ $waitingCount > 0 ? "Tiempo máx: {$maxWaitMinutes} min" : 'Sin pacientes esperando' }}</span>
                        </span>
                        <span class="wr-doc-kpi__foot-tag">Prioridad activa</span>
                    </div>
                </article>

                {{-- KPI 2: Atendidos hoy --}}
                <article
                    wire:key="doctor-kpi-attended"
                    x-data="{
                        prev: {{ $completedTodayCount }},
                        popping: false,
                        showPlusOne: false,
                        observer: null,
                        init() {
                            const valEl = this.$refs.val;
                            if (!valEl) return;
                            this.observer = new MutationObserver(() => {
                                const next = Number(valEl.dataset.kpiValue ?? 0);
                                if (next !== this.prev) {
                                    const increased = next > this.prev;
                                    this.prev = next;
                                    this.popping = false;
                                    requestAnimationFrame(() => { this.popping = true; });
                                    setTimeout(() => { this.popping = false; }, 480);
                                    if (increased) {
                                        this.showPlusOne = false;
                                        requestAnimationFrame(() => { this.showPlusOne = true; });
                                        setTimeout(() => { this.showPlusOne = false; }, 1150);
                                    }
                                }
                            });
                            this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                        },
                        destroy() {
                            if (this.observer) this.observer.disconnect();
                        }
                    }"
                    class="wr-doc-kpi"
                >
                    <div wire:ignore class="wr-doc-plus-fx" aria-hidden="true">
                        <template x-if="showPlusOne">
                            <span class="wr-doc-plus-one">+1</span>
                        </template>
                    </div>

                    <div class="wr-doc-kpi__top">
                        <div>
                            <span class="wr-doc-kpi__label">Atendidos hoy</span>
                            <div class="wr-doc-kpi__val-row">
                                <span
                                    x-ref="val"
                                    data-kpi-value="{{ $completedTodayCount }}"
                                    class="wr-doc-kpi__value"
                                    :class="{ 'is-popping': popping }"
                                >{{ $completedTodayCount }}</span>
                                <span class="wr-doc-kpi__badge wr-doc-kpi__badge--health">finalizados</span>
                            </div>
                        </div>

                        <div wire:ignore class="wr-doc-ekg-box" aria-hidden="true">
                            <svg viewBox="0 0 80 28" fill="none">
                                <path d="M2 15 H18 L24 7 L31 23 L37 4 L43 19 L48 15 H78" class="wr-doc-ekg-path" />
                            </svg>
                        </div>
                    </div>

                    <div class="wr-doc-kpi__foot">
                        <span class="wr-doc-kpi__meta">{{ $attendedSubText }}</span>
                        <span class="wr-doc-kpi__dot" aria-hidden="true"></span>
                    </div>
                </article>

                {{-- KPI 3: Urgencias abiertas (Dual-State reactivo) --}}
                <article
                    wire:key="doctor-kpi-urgencies"
                    x-data="{
                        prev: {{ $urgentInQueueCount }},
                        popping: false,
                        observer: null,
                        init() {
                            const valEl = this.$refs.val;
                            if (!valEl) return;
                            this.observer = new MutationObserver(() => {
                                const next = Number(valEl.dataset.kpiValue ?? 0);
                                if (next !== this.prev) {
                                    this.prev = next;
                                    this.popping = false;
                                    requestAnimationFrame(() => { this.popping = true; });
                                    setTimeout(() => { this.popping = false; }, 480);
                                }
                            });
                            this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                        },
                        destroy() {
                            if (this.observer) this.observer.disconnect();
                        }
                    }"
                    @class(['wr-doc-kpi', 'wr-doc-kpi--urgent-active' => $hasOpenUrgencies])
                >
                    <div class="wr-doc-kpi__top">
                        <div>
                            <span class="wr-doc-kpi__label">Urgencias abiertas</span>
                            <div class="wr-doc-kpi__val-row">
                                <span
                                    x-ref="val"
                                    data-kpi-value="{{ $urgentInQueueCount }}"
                                    class="wr-doc-kpi__value"
                                    :class="{ 'is-popping': popping }"
                                >{{ $urgentInQueueCount }}</span>
                                <span @class([
                                    'wr-doc-kpi__badge',
                                    'wr-doc-kpi__badge--urgent' => $hasOpenUrgencies,
                                    'wr-doc-kpi__badge--calm' => ! $hasOpenUrgencies,
                                ])>
                                    {{ $hasOpenUrgencies ? 'Atención prioritaria' : 'Todo bajo control' }}
                                </span>
                            </div>
                        </div>

                        <div
                            @class([
                                'wr-doc-urgency-icon',
                                'wr-doc-urgency-icon--alert' => $hasOpenUrgencies,
                                'wr-doc-urgency-icon--calm' => ! $hasOpenUrgencies,
                            ])
                            aria-hidden="true"
                        >
                            @if ($hasOpenUrgencies)
                                <span class="wr-doc-radar-ring"></span>
                                <span class="wr-doc-radar-ring wr-doc-radar-ring--delayed"></span>
                                <svg class="wr-doc-urgency-icon__alert-svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                </svg>
                            @else
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0 1 12 2.944a11.955 11.955 0 0 1-8.618 3.04A12.02 12.02 0 0 0 3 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                            @endif
                        </div>
                    </div>

                    <div class="wr-doc-kpi__foot">
                        <span @class(['wr-doc-kpi__meta', 'wr-doc-kpi__meta--urgent' => $hasOpenUrgencies])>
                            {{ $urgencySubText }}
                        </span>
                        <span @class(['wr-doc-kpi__dot', 'wr-doc-kpi__dot--urgent' => $hasOpenUrgencies]) aria-hidden="true"></span>
                    </div>
                </article>
            </section>

            {{-- 3. Grid principal asimétrico de 2 columnas --}}
            <div class="wr-doc-bento">
                {{-- Columna izquierda (sticky en desktop): Hero Card EN CONSULTA o Estado vacío --}}
                <div class="wr-doc-bento__hero">
                    @if ($currentInConsultation !== null)
                        <section
                            wire:key="doctor-hero-{{ $currentInConsultation->getKey() }}"
                            class="wr-doc-hero"
                            aria-label="Paciente en consulta"
                        >
                            <div wire:ignore aria-hidden="true">
                                <div class="wr-doc-hero__orb wr-doc-hero__orb--1"></div>
                                <div class="wr-doc-hero__orb wr-doc-hero__orb--2"></div>
                                <svg class="wr-doc-hero__ekg" viewBox="0 0 200 50" fill="none">
                                    <path d="M0 28 H55 L68 12 L80 42 L92 6 L104 34 L114 28 H200" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="wr-doc-ekg-path" />
                                </svg>
                            </div>

                            <div class="wr-doc-hero__top">
                                <span class="wr-doc-hero__badge">
                                    <span class="wr-doc-hero__ping-wrap" aria-hidden="true">
                                        <span class="wr-doc-hero__ping"></span>
                                        <span class="wr-doc-hero__ping-dot"></span>
                                    </span>
                                    <span>EN CONSULTA</span>
                                </span>

                                <div
                                    wire:key="doctor-hero-timer-{{ $currentInConsultation->getKey() }}"
                                    wire:ignore
                                    x-data="{
                                        startedAtMs: Date.now() - ({{ $consultElapsedSeconds }} * 1000),
                                        elapsed: {{ $consultElapsedSeconds }},
                                        timerId: null,
                                        get formatted() {
                                            const mins = Math.floor(this.elapsed / 60);
                                            const secs = String(this.elapsed % 60).padStart(2, '0');
                                            return `${mins} min ${secs} s`;
                                        },
                                        init() {
                                            this.timerId = setInterval(() => {
                                                this.elapsed = Math.max(0, Math.floor((Date.now() - this.startedAtMs) / 1000));
                                            }, 1000);
                                        },
                                        destroy() {
                                            if (this.timerId) {
                                                clearInterval(this.timerId);
                                                this.timerId = null;
                                            }
                                        }
                                    }"
                                    class="wr-doc-hero__timer"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"></circle>
                                        <path d="M12 8v4l3 3"></path>
                                    </svg>
                                    <span x-text="formatted">{{ sprintf('%d min %02d s', $consultMinutes, $consultRemainderSeconds) }}</span>
                                </div>
                            </div>

                            <div class="wr-doc-hero__body">
                                <span class="wr-doc-hero__icon" aria-hidden="true">
                                    <svg width="26" height="26" viewBox="0 0 24 24" fill="currentColor">
                                        <circle cx="7.5" cy="9" r="2" />
                                        <circle cx="12" cy="6.5" r="2.2" />
                                        <circle cx="16.5" cy="9" r="2" />
                                        <path d="M12 11.5c-3.2 0-5.5 2.4-5.5 4.8 0 1.6 1.2 2.7 2.8 2.7 1.1 0 1.9-.4 2.7-.4s1.6.4 2.7.4c1.6 0 2.8-1.1 2.8-2.7 0-2.4-2.3-4.8-5.5-4.8z" />
                                    </svg>
                                </span>

                                <div class="wr-doc-hero__info">
                                    <h3 class="wr-doc-hero__pet">{{ $currentInConsultation->patient->name }}</h3>
                                    <p class="wr-doc-hero__sub">
                                        {{ $currentInConsultation->patient->species->label() }}@if ($currentInConsultation->patient->breed) · {{ $currentInConsultation->patient->breed }}@endif · {{ $currentInConsultation->patient->owner->full_name }}
                                    </p>

                                    <div class="wr-doc-hero__service">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l5.414 5.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2z"></path>
                                        </svg>
                                        <span>{{ $currentInConsultation->service->name }}</span>
                                    </div>

                                    @if ($currentInConsultation->notes)
                                        <p class="wr-doc-hero__note">{{ $currentInConsultation->notes }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="wr-doc-hero__actions">
                                <button
                                    type="button"
                                    wire:click="completeEntry({{ $currentInConsultation->getKey() }})"
                                    class="wr-doc-hero__btn"
                                >
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Finalizar atención</span>
                                </button>
                            </div>
                        </section>
                    @else
                        <section wire:key="doctor-hero-empty" class="wr-doc-hero-empty" aria-label="Consultorio disponible">
                            <div class="wr-doc-hero-empty__icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
                                    <circle cx="7.5" cy="9" r="2" />
                                    <circle cx="12" cy="6.5" r="2.2" />
                                    <circle cx="16.5" cy="9" r="2" />
                                    <path d="M12 11.5c-3.2 0-5.5 2.4-5.5 4.8 0 1.6 1.2 2.7 2.8 2.7 1.1 0 1.9-.4 2.7-.4s1.6.4 2.7.4c1.6 0 2.8-1.1 2.8-2.7 0-2.4-2.3-4.8-5.5-4.8z" />
                                </svg>
                            </div>
                            <span class="wr-doc-hero-empty__pill">Consultorio disponible</span>
                            <h3 class="wr-doc-hero-empty__title">Sin paciente en consulta</h3>
                            <p class="wr-doc-hero-empty__desc">
                                Los botones de tu fila ya están habilitados. Llama al siguiente paciente para iniciar la atención.
                            </p>
                        </section>
                    @endif
                </div>

                {{-- Columna derecha: Lista Siguen en mi fila --}}
                <section class="wr-doc-bento__queue" aria-label="Siguen en mi fila">
                    <div class="wr-doc-queue-head">
                        <div class="wr-doc-queue-head__left">
                            <h3 class="wr-doc-queue-head__title">Siguen en mi fila</h3>
                            <span class="wr-doc-queue-head__count">{{ $waitingCount }}</span>
                        </div>

                        <span class="wr-doc-queue-head__sort">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"></path>
                            </svg>
                            <span>Por prioridad y llegada</span>
                        </span>
                    </div>

                    <div class="wr-doc-queue-list">
                        @forelse ($waitingQueue as $entry)
                            <x-waiting-room.queue-card
                                :entry="$entry"
                                :timezone="$timezone"
                                variant="doctor"
                                :position="$loop->iteration"
                                wire:key="doctor-card-{{ $entry->getKey() }}"
                            >
                                @if ($currentInConsultation !== null)
                                    <button
                                        type="button"
                                        disabled
                                        class="wr-btn wr-btn--disabled"
                                    >
                                        Llamar a consulta
                                    </button>
                                    @if ($loop->first)
                                        <p class="wr-doc-helper">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"></circle>
                                                <path d="M12 16v-4m0-4h.01"></path>
                                            </svg>
                                            <span>Finaliza la atención de {{ $currentInConsultation->patient->name }} para llamar al siguiente.</span>
                                        </p>
                                    @endif
                                @else
                                    <button
                                        type="button"
                                        wire:click="callEntry({{ $entry->getKey() }})"
                                        @class([
                                            'wr-doc-call-btn',
                                            'wr-doc-call-btn--urgent' => $entry->priority === \App\Enums\WaitingRoomPriority::Urgent,
                                        ])
                                    >
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"></path>
                                        </svg>
                                        <span>Llamar a consulta</span>
                                    </button>
                                @endif
                            </x-waiting-room.queue-card>
                        @empty
                            <div class="wr-doc-queue-empty">
                                <p class="wr-doc-queue-empty__title">No tienes pacientes esperando en este momento.</p>
                                <p class="wr-doc-queue-empty__desc">Cuando recepción registre un ingreso aparecerá aquí en segundos.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    @else
        @php
            $waitingCount = $waitingEntries->count();
            $maxWaitMinutes = $waitingEntries->isNotEmpty()
                ? (int) $waitingEntries->max(
                    fn (\App\Models\WaitingRoomEntry $entry): int => max(0, (int) $entry->checked_in_at->diffInMinutes(now())),
                )
                : 0;
            $urgentCount = $waitingEntries
                ->filter(fn (\App\Models\WaitingRoomEntry $entry): bool => $entry->priority === \App\Enums\WaitingRoomPriority::Urgent)
                ->count();
            $consultCount = $inConsultationEntries->count();
            $activeAreasCount = $inConsultationEntries
                ->map(
                    fn (\App\Models\WaitingRoomEntry $entry): string => $entry->doctor_id !== null
                        ? 'doctor:'.$entry->doctor_id
                        : ($entry->groomer_name !== null ? 'grooming:'.$entry->groomer_name : 'unassigned'),
                )
                ->unique()
                ->count();
            $completedCount = $completedEntries->count();

            $urgentDoctorIds = $waitingEntries
                ->filter(fn (\App\Models\WaitingRoomEntry $entry): bool => $entry->doctor_id !== null && $entry->priority === \App\Enums\WaitingRoomPriority::Urgent)
                ->pluck('doctor_id')
                ->unique()
                ->all();
            $hasGroomingUrgency = $waitingEntries
                ->contains(fn (\App\Models\WaitingRoomEntry $entry): bool => $entry->groomer_name !== null && $entry->priority === \App\Enums\WaitingRoomPriority::Urgent);
            $hasBoardUrgency = $urgentCount > 0;
        @endphp

        {{-- 1. Cabecera superior del tablero + Pill En vivo · 5 s --}}
        <div class="wr-gen-topbar">
            <p class="wr-gen-topbar__sub">Tablero operativo en tiempo real</p>

            <div
                wire:ignore
                x-data="{
                    seconds: 5,
                    circumference: 59.69,
                    pulsing: false,
                    timerId: null,
                    unhook: null,
                    get dashOffset() {
                        return (((5 - this.seconds) / 5) * this.circumference).toFixed(2);
                    },
                    pulse() {
                        this.pulsing = false;
                        requestAnimationFrame(() => {
                            this.pulsing = true;
                        });
                        setTimeout(() => {
                            this.pulsing = false;
                        }, 1150);
                    },
                    init() {
                        this.timerId = setInterval(() => {
                            if (document.hidden) {
                                return;
                            }
                            this.seconds = this.seconds <= 1 ? 5 : this.seconds - 1;
                        }, 1000);

                        const rootEl = this.$el.closest('[wire\\:id]');
                        const componentId = rootEl ? rootEl.getAttribute('wire:id') : null;

                        if (window.Livewire && typeof window.Livewire.hook === 'function') {
                            this.unhook = window.Livewire.hook('morphed', ({ component }) => {
                                if (!componentId || component?.id === componentId) {
                                    this.seconds = 5;
                                    this.pulse();
                                }
                            });
                        }
                    },
                    destroy() {
                        if (this.timerId) {
                            clearInterval(this.timerId);
                            this.timerId = null;
                        }
                        if (typeof this.unhook === 'function') {
                            this.unhook();
                            this.unhook = null;
                        }
                    }
                }"
                class="wr-doc-live-pill"
                aria-live="off"
            >
                <span class="wr-doc-live-ripple" :class="{ 'is-pulsing': pulsing }" aria-hidden="true"></span>
                <div class="wr-doc-live-ring" aria-hidden="true">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9.5" class="wr-doc-live-ring__track"></circle>
                        <circle
                            cx="12"
                            cy="12"
                            r="9.5"
                            class="wr-doc-live-ring__progress"
                            stroke-dasharray="59.69"
                            :stroke-dashoffset="dashOffset"
                        ></circle>
                    </svg>
                    <span class="wr-doc-live-ring__dot"></span>
                </div>
                <div class="wr-doc-live-text">
                    <span>En vivo</span>
                    <span class="wr-doc-live-sep" aria-hidden="true">·</span>
                    <span class="wr-doc-live-seconds" x-text="`${seconds} s`">5 s</span>
                </div>
            </div>
        </div>

        {{-- 2. Cinta de 4 KPIs compactos y animados --}}
        <section class="wr-gen-kpis" aria-label="Indicadores de sala general">
            {{-- KPI 1: En espera --}}
            <article
                wire:key="board-kpi-waiting"
                x-data="{
                    prev: {{ $waitingCount }},
                    popping: false,
                    observer: null,
                    init() {
                        const valEl = this.$refs.val;
                        if (!valEl) return;
                        this.observer = new MutationObserver(() => {
                            const next = Number(valEl.dataset.kpiValue ?? 0);
                            if (next !== this.prev) {
                                this.prev = next;
                                this.popping = false;
                                requestAnimationFrame(() => { this.popping = true; });
                                setTimeout(() => { this.popping = false; }, 450);
                            }
                        });
                        this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                    },
                    destroy() {
                        if (this.observer) this.observer.disconnect();
                    }
                }"
                class="wr-gen-kpi"
            >
                <svg wire:ignore class="wr-gen-kpi__wave" viewBox="0 0 160 56" fill="currentColor" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0 32 C 30 12, 60 52, 95 28 C 125 8, 145 36, 160 22 L160 56 L0 56 Z" />
                </svg>

                <div class="wr-gen-kpi__row">
                    <div>
                        <span class="wr-gen-kpi__label">En espera</span>
                        <div class="wr-gen-kpi__val-row">
                            <span
                                x-ref="val"
                                data-kpi-value="{{ $waitingCount }}"
                                class="wr-gen-kpi__val"
                                :class="{ 'is-popping': popping }"
                            >{{ $waitingCount }}</span>
                            <span @class([
                                'wr-gen-kpi__pill',
                                'wr-gen-kpi__pill--warn' => $waitingCount > 0 && $maxWaitMinutes > 60,
                                'wr-gen-kpi__pill--neutral' => $waitingCount === 0 || $maxWaitMinutes <= 60,
                            ])>
                                {{ $waitingCount > 0 ? "Máx. {$maxWaitMinutes} min" : 'Sin espera' }}
                            </span>
                        </div>
                    </div>

                    <div class="wr-gen-kpi__icon-box wr-gen-kpi__icon-box--sky" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 8v4l3 3"></path>
                        </svg>
                    </div>
                </div>
            </article>

            {{-- KPI 2: Urgencias activas (Dual-state reactivo) --}}
            <article
                wire:key="board-kpi-urgencies"
                x-data="{
                    prev: {{ $urgentCount }},
                    popping: false,
                    observer: null,
                    init() {
                        const valEl = this.$refs.val;
                        if (!valEl) return;
                        this.observer = new MutationObserver(() => {
                            const next = Number(valEl.dataset.kpiValue ?? 0);
                            if (next !== this.prev) {
                                this.prev = next;
                                this.popping = false;
                                requestAnimationFrame(() => { this.popping = true; });
                                setTimeout(() => { this.popping = false; }, 450);
                            }
                        });
                        this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                    },
                    destroy() {
                        if (this.observer) this.observer.disconnect();
                    }
                }"
                @class(['wr-gen-kpi', 'wr-gen-kpi--urgent' => $hasBoardUrgency])
            >
                <div class="wr-gen-kpi__row">
                    <div>
                        <span class="wr-gen-kpi__label">Urgencias activas</span>
                        <div class="wr-gen-kpi__val-row">
                            <span
                                x-ref="val"
                                data-kpi-value="{{ $urgentCount }}"
                                class="wr-gen-kpi__val"
                                :class="{ 'is-popping': popping }"
                            >{{ $urgentCount }}</span>
                            <span @class([
                                'wr-gen-kpi__pill',
                                'wr-gen-kpi__pill--urgent' => $hasBoardUrgency,
                                'wr-gen-kpi__pill--calm' => ! $hasBoardUrgency,
                            ])>
                                {{ $hasBoardUrgency ? 'Atención prioritaria' : 'Todo bajo control' }}
                            </span>
                        </div>
                    </div>

                    <div
                        @class([
                            'wr-gen-kpi__icon-box',
                            'wr-gen-kpi__icon-box--alert' => $hasBoardUrgency,
                            'wr-gen-kpi__icon-box--calm' => ! $hasBoardUrgency,
                        ])
                        aria-hidden="true"
                    >
                        @if ($hasBoardUrgency)
                            <span class="wr-doc-radar-ring"></span>
                            <span class="wr-doc-radar-ring wr-doc-radar-ring--delayed"></span>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            </svg>
                        @else
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0 1 12 2.944a11.955 11.955 0 0 1-8.618 3.04A12.02 12.02 0 0 0 3 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                        @endif
                    </div>
                </div>
            </article>

            {{-- KPI 3: En consulta --}}
            <article
                wire:key="board-kpi-consult"
                x-data="{
                    prev: {{ $consultCount }},
                    popping: false,
                    observer: null,
                    init() {
                        const valEl = this.$refs.val;
                        if (!valEl) return;
                        this.observer = new MutationObserver(() => {
                            const next = Number(valEl.dataset.kpiValue ?? 0);
                            if (next !== this.prev) {
                                this.prev = next;
                                this.popping = false;
                                requestAnimationFrame(() => { this.popping = true; });
                                setTimeout(() => { this.popping = false; }, 450);
                            }
                        });
                        this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                    },
                    destroy() {
                        if (this.observer) this.observer.disconnect();
                    }
                }"
                class="wr-gen-kpi"
            >
                <div class="wr-gen-kpi__row">
                    <div>
                        <span class="wr-gen-kpi__label">En consulta</span>
                        <div class="wr-gen-kpi__val-row">
                            <span
                                x-ref="val"
                                data-kpi-value="{{ $consultCount }}"
                                class="wr-gen-kpi__val"
                                :class="{ 'is-popping': popping }"
                            >{{ $consultCount }}</span>
                            <span class="wr-gen-kpi__pill wr-gen-kpi__pill--health">
                                {{ $activeAreasCount === 1 ? '1 área activa' : "{$activeAreasCount} áreas activas" }}
                            </span>
                        </div>
                    </div>

                    <div class="wr-gen-kpi__icon-box wr-gen-kpi__icon-box--health" aria-hidden="true">
                        <span class="wr-gen-kpi__breathe-dot"></span>
                    </div>
                </div>
            </article>

            {{-- KPI 4: Atendidos hoy --}}
            <article
                wire:key="board-kpi-attended"
                x-data="{
                    prev: {{ $completedCount }},
                    popping: false,
                    showPlusOne: false,
                    observer: null,
                    init() {
                        const valEl = this.$refs.val;
                        if (!valEl) return;
                        this.observer = new MutationObserver(() => {
                            const next = Number(valEl.dataset.kpiValue ?? 0);
                            if (next !== this.prev) {
                                const increased = next > this.prev;
                                this.prev = next;
                                this.popping = false;
                                requestAnimationFrame(() => { this.popping = true; });
                                setTimeout(() => { this.popping = false; }, 450);
                                if (increased) {
                                    this.showPlusOne = false;
                                    requestAnimationFrame(() => { this.showPlusOne = true; });
                                    setTimeout(() => { this.showPlusOne = false; }, 1150);
                                }
                            }
                        });
                        this.observer.observe(valEl, { attributes: true, attributeFilter: ['data-kpi-value'] });
                    },
                    destroy() {
                        if (this.observer) this.observer.disconnect();
                    }
                }"
                class="wr-gen-kpi"
            >
                <div wire:ignore class="wr-doc-plus-fx" aria-hidden="true">
                    <template x-if="showPlusOne">
                        <span class="wr-doc-plus-one">+1</span>
                    </template>
                </div>

                <div class="wr-gen-kpi__row">
                    <div>
                        <span class="wr-gen-kpi__label">Atendidos hoy</span>
                        <div class="wr-gen-kpi__val-row">
                            <span
                                x-ref="val"
                                data-kpi-value="{{ $completedCount }}"
                                class="wr-gen-kpi__val"
                                :class="{ 'is-popping': popping }"
                            >{{ $completedCount }}</span>
                            <span class="wr-gen-kpi__subtext">finalizados</span>
                        </div>
                    </div>

                    <div wire:ignore class="wr-doc-ekg-box wr-gen-kpi__ekg" aria-hidden="true">
                        <svg viewBox="0 0 80 28" fill="none">
                            <path d="M2 15 H18 L24 7 L31 23 L37 4 L43 19 L48 15 H78" class="wr-doc-ekg-path" />
                        </svg>
                    </div>
                </div>
            </article>
        </section>

        {{-- 3. Barra de filtros por médico / área --}}
        <div id="kanban-top" role="tablist" aria-label="Filtrar por responsable" class="wr-gen-filters wr-gen-scroll">
            <button
                type="button"
                role="tab"
                wire:key="board-filter-all"
                aria-selected="{{ $filterAssignee === 'all' ? 'true' : 'false' }}"
                wire:click="setFilter('all')"
                @class(['wr-gen-filter', 'wr-gen-filter--active' => $filterAssignee === 'all'])
            >
                <span>Todos</span>
                <span class="wr-gen-filter__count">{{ $counts['total'] }}</span>
            </button>

            @foreach ($this->activeDoctors as $doc)
                @php
                    $docFilter = 'doctor:'.$doc->getKey();
                    $docCount = $counts['by_doctor'][$doc->getKey()] ?? 0;
                    $docHasUrgency = in_array($doc->getKey(), $urgentDoctorIds, true);
                @endphp
                <button
                    type="button"
                    role="tab"
                    wire:key="board-filter-doc-{{ $doc->getKey() }}"
                    aria-selected="{{ $filterAssignee === $docFilter ? 'true' : 'false' }}"
                    wire:click="setFilter('{{ $docFilter }}')"
                    @class(['wr-gen-filter', 'wr-gen-filter--active' => $filterAssignee === $docFilter])
                >
                    <span
                        @class([
                            'wr-gen-filter__dot',
                            'wr-gen-filter__dot--urgent' => $docHasUrgency,
                            'wr-gen-filter__dot--active' => ! $docHasUrgency && $docCount > 0,
                            'wr-gen-filter__dot--idle' => ! $docHasUrgency && $docCount === 0,
                        ])
                        aria-hidden="true"
                    ></span>
                    <span>{{ $doc->name }}</span>
                    <span class="wr-gen-filter__count">{{ $docCount }}</span>
                </button>
            @endforeach

            <button
                type="button"
                role="tab"
                wire:key="board-filter-grooming"
                aria-selected="{{ $filterAssignee === 'grooming' ? 'true' : 'false' }}"
                wire:click="setFilter('grooming')"
                @class(['wr-gen-filter', 'wr-gen-filter--active' => $filterAssignee === 'grooming'])
            >
                <span
                    @class([
                        'wr-gen-filter__dot',
                        'wr-gen-filter__dot--urgent' => $hasGroomingUrgency,
                        'wr-gen-filter__dot--active' => ! $hasGroomingUrgency && $counts['grooming'] > 0,
                        'wr-gen-filter__dot--idle' => ! $hasGroomingUrgency && $counts['grooming'] === 0,
                    ])
                    aria-hidden="true"
                ></span>
                <span>Peluquería</span>
                <span class="wr-gen-filter__count">{{ $counts['grooming'] }}</span>
            </button>

            @if ($counts['open_urgencies'] > 0)
                <button
                    type="button"
                    role="tab"
                    wire:key="board-filter-open-urgencies"
                    aria-selected="{{ $filterAssignee === 'open_urgencies' ? 'true' : 'false' }}"
                    wire:click="setFilter('open_urgencies')"
                    @class(['wr-gen-filter', 'wr-gen-filter--active' => $filterAssignee === 'open_urgencies'])
                >
                    <span class="wr-gen-filter__dot wr-gen-filter__dot--urgent" aria-hidden="true"></span>
                    <span>Urgencias sin asignar</span>
                    <span class="wr-gen-filter__count">{{ $counts['open_urgencies'] }}</span>
                </button>
            @endif
        </div>

        {{-- 4. Tablero Kanban de 3 columnas --}}
        <div wire:poll.5s.visible class="wr-gen-kanban">
            {{-- Columna 1: En espera --}}
            <section class="wr-gen-col wr-gen-col--waiting" aria-label="En espera">
                <div class="wr-gen-col__head">
                    <div class="wr-gen-col__title-wrap">
                        <span class="wr-gen-col__dot" aria-hidden="true"></span>
                        <h2 class="wr-gen-col__title">En espera</h2>
                    </div>
                    <span class="wr-gen-col__count wr-gen-col__count--waiting">{{ $waitingCount }}</span>
                </div>

                <div class="wr-gen-col__list wr-gen-scroll">
                    @forelse ($waitingEntries as $entry)
                        <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" variant="board-waiting" wire:key="wait-card-{{ $entry->getKey() }}">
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

                            @if ($this->canReassignEntry($entry) || $this->canManageEntry($entry))
                                <div x-data="{ reassignOpen: false }">
                                    <div class="wr-gen-card__footer">
                                        @if ($this->canReassignEntry($entry))
                                            <button
                                                type="button"
                                                x-on:click="reassignOpen = !reassignOpen"
                                                :aria-expanded="reassignOpen.toString()"
                                                :class="{ 'is-open': reassignOpen }"
                                                class="wr-gen-action-btn wr-gen-action-btn--reassign"
                                            >
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                                </svg>
                                                <span>Reasignar</span>
                                            </button>
                                        @else
                                            <span></span>
                                        @endif

                                        @if ($this->canManageEntry($entry))
                                            <div class="wr-gen-card__footer-right">
                                                <button
                                                    type="button"
                                                    wire:click="markNoShow({{ $entry->getKey() }})"
                                                    class="wr-gen-action-btn wr-gen-action-btn--ghost wr-gen-action-btn--warn"
                                                >
                                                    No asistió
                                                </button>
                                                <button
                                                    type="button"
                                                    wire:click="cancelEntry({{ $entry->getKey() }})"
                                                    class="wr-gen-action-btn wr-gen-action-btn--ghost wr-gen-action-btn--danger"
                                                >
                                                    Cancelar
                                                </button>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($this->canReassignEntry($entry))
                                        <div x-show="reassignOpen" x-cloak class="wr-gen-reassign-panel">
                                            <select
                                                aria-label="Reasignar médico para {{ $entry->patient->name }}"
                                                wire:model="reassignDoctorIds.{{ $entry->getKey() }}"
                                                class="wr-gen-reassign-select"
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
                                                x-on:click="reassignOpen = false"
                                                class="wr-gen-reassign-apply"
                                            >
                                                Aplicar
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </x-waiting-room.queue-card>
                    @empty
                        <div class="wr-gen-empty">
                            <p>No hay pacientes en espera. Usa el panel de check-in rápido para registrar la llegada.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Columna 2: En consulta --}}
            <section class="wr-gen-col wr-gen-col--consultation" aria-label="En consulta">
                <div class="wr-gen-col__head">
                    <div class="wr-gen-col__title-wrap">
                        <span class="wr-gen-col__ping-wrap" aria-hidden="true">
                            <span class="wr-gen-col__ping"></span>
                            <span class="wr-gen-col__ping-dot"></span>
                        </span>
                        <h2 class="wr-gen-col__title">En consulta</h2>
                    </div>
                    <span class="wr-gen-col__count wr-gen-col__count--consultation">{{ $consultCount }}</span>
                </div>

                <div class="wr-gen-col__list wr-gen-scroll">
                    @forelse ($inConsultationEntries as $entry)
                        <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" variant="board-consultation" wire:key="consult-card-{{ $entry->getKey() }}">
                            @if ($this->canCompleteEntry($entry))
                                <button
                                    type="button"
                                    wire:click="completeEntry({{ $entry->getKey() }})"
                                    class="wr-gen-finish-btn"
                                >
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Finalizar atención</span>
                                </button>
                            @endif
                        </x-waiting-room.queue-card>
                    @empty
                        <div class="wr-gen-empty">
                            <p>No hay pacientes en consulta en este momento.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Columna 3: Atendidos hoy --}}
            <section class="wr-gen-col wr-gen-col--completed" aria-label="Atendidos hoy">
                <div class="wr-gen-col__head">
                    <div class="wr-gen-col__title-wrap">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="wr-gen-col__title--muted" aria-hidden="true">
                            <path d="M5 13l4 4L19 7"></path>
                        </svg>
                        <h2 class="wr-gen-col__title wr-gen-col__title--muted">Atendidos hoy</h2>
                    </div>
                    <span class="wr-gen-col__count wr-gen-col__count--completed">{{ $completedCount }}</span>
                </div>

                <div class="wr-gen-col__list wr-gen-scroll">
                    @forelse ($completedEntries as $entry)
                        <x-waiting-room.queue-card :entry="$entry" :timezone="$timezone" variant="board-completed" wire:key="done-card-{{ $entry->getKey() }}" />
                    @empty
                        <div class="wr-gen-empty">
                            <p>Aún no hay atenciones finalizadas en la jornada de hoy.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
