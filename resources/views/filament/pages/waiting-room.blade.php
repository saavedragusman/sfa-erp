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
                    <div class="wr-layout__aside">
                        @livewire(\App\Livewire\WaitingRoom\QuickCheckIn::class, [], key('waiting-room-quick-checkin'))
                    </div>
                @endif
            </div>
        @else
            <div class="wr-layout__doctor">
                @livewire(\App\Livewire\WaitingRoom\WaitingRoomBoard::class, ['mode' => 'doctor'], key('waiting-room-doctor-view'))
            </div>
        @endif
    </div>
</x-filament-panels::page>
