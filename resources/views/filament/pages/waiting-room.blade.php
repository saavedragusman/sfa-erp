<x-filament-panels::page>
    <div class="wr-page">
        @if ($this->canViewAll() && $this->canCall())
            <div class="wr-mode-bar">
                <div role="tablist" aria-label="Vista de sala de espera" class="wr-tablist">
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $mode === 'board' ? 'true' : 'false' }}"
                        wire:click="switchMode('board')"
                        @class(['wr-tab', 'wr-tab--active' => $mode === 'board'])
                    >
                        Sala completa
                    </button>
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $mode === 'doctor' ? 'true' : 'false' }}"
                        wire:click="switchMode('doctor')"
                        @class(['wr-tab', 'wr-tab--active' => $mode === 'doctor'])
                    >
                        Mi fila
                    </button>
                </div>
            </div>
        @endif

        @if ($mode === 'board' && $this->canViewAll())
            <div @class(['wr-layout', 'wr-layout--with-checkin' => $this->canCheckIn()])>
                <div class="wr-layout__main">
                    @livewire(\App\Livewire\WaitingRoom\WaitingRoomBoard::class, ['mode' => 'board'], key('waiting-room-board-view'))
                </div>

                @if ($this->canCheckIn())
                    <div id="checkin-rapido" class="wr-layout__aside">
                        @livewire(\App\Livewire\WaitingRoom\QuickCheckIn::class, [], key('waiting-room-quick-checkin'))
                    </div>

                    <button
                        type="button"
                        x-data="{
                            inCheckInView: false,
                            observer: null,
                            init() {
                                const target = document.getElementById('checkin-rapido');
                                if (!target || typeof IntersectionObserver === 'undefined') return;
                                this.observer = new IntersectionObserver((entries) => {
                                    entries.forEach((entry) => {
                                        this.inCheckInView = entry.isIntersecting;
                                    });
                                }, {
                                    threshold: 0.18,
                                    rootMargin: '0px 0px -40px 0px',
                                });
                                this.observer.observe(target);
                            },
                            destroy() {
                                if (this.observer) {
                                    this.observer.disconnect();
                                    this.observer = null;
                                }
                            },
                            handleClick() {
                                const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                                const behavior = reduced ? 'auto' : 'smooth';

                                if (this.inCheckInView) {
                                    const topEl = document.getElementById('kanban-top');
                                    if (topEl) {
                                        topEl.scrollIntoView({ behavior, block: 'start' });
                                    } else {
                                        window.scrollTo({ top: 0, behavior });
                                    }
                                    return;
                                }

                                const target = document.getElementById('checkin-rapido');
                                const card = document.getElementById('checkin-card');
                                const searchInput = document.getElementById('wr-ci-search');

                                if (target) {
                                    target.scrollIntoView({ behavior, block: 'start' });
                                }

                                if (card) {
                                    card.classList.remove('wr-checkin--highlight');
                                    void card.offsetWidth;
                                    card.classList.add('wr-checkin--highlight');
                                    setTimeout(() => card.classList.remove('wr-checkin--highlight'), 1250);
                                }

                                if (searchInput) {
                                    setTimeout(() => {
                                        searchInput.focus({ preventScroll: true });
                                    }, reduced ? 0 : 420);
                                }
                            }
                        }"
                        x-on:click="handleClick()"
                        :aria-label="inCheckInView ? 'Volver a la fila' : 'Ir a Check-in rápido'"
                        :class="{ 'wr-fab--up': inCheckInView }"
                        class="wr-fab"
                    >
                        <span class="wr-fab__badge" aria-hidden="true">
                            <svg x-show="!inCheckInView" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 4v16m8-8H4"></path>
                            </svg>
                            <svg x-show="inCheckInView" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 15l7-7 7 7"></path>
                            </svg>
                        </span>
                        <span x-text="inCheckInView ? 'Volver a la fila' : 'Check-in rápido'">Check-in rápido</span>
                    </button>
                @endif
            </div>
        @else
            <div class="wr-layout__doctor">
                @livewire(\App\Livewire\WaitingRoom\WaitingRoomBoard::class, ['mode' => 'doctor'], key('waiting-room-doctor-view'))
            </div>
        @endif
    </div>
</x-filament-panels::page>
