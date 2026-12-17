<div
    x-data="{
        positionFallback(event) {
            if (event.newState !== 'open' || CSS.supports('position-area: block-end')) {
                return;
            }
            const rect = this.$refs.trigger.getBoundingClientRect();
            const popover = this.$refs.popover;
            popover.style.top = (rect.bottom + 8) + 'px';
            popover.style.right = Math.max(12, window.innerWidth - rect.right) + 'px';
            popover.style.left = 'auto';
        }
    }"
    class="fi-vet-notif"
>
    <button
        type="button"
        x-ref="trigger"
        popovertarget="vet-notifications-popover"
        aria-label="Notificaciones"
        class="fi-vet-notif-btn"
    >
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"></path>
        </svg>
    </button>

    <div
        id="vet-notifications-popover"
        x-ref="popover"
        popover="auto"
        aria-labelledby="vet-notifications-title"
        class="fi-vet-notif-popover"
        x-on:beforetoggle="positionFallback($event)"
    >
        <div class="fi-vet-notif-popover__head">
            <span id="vet-notifications-title" class="fi-vet-notif-popover__title">Notificaciones</span>
        </div>

        <div class="fi-vet-notif-popover__body">
            <div class="fi-vet-notif-popover__icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0 1 18 14.158V11a6.002 6.002 0 0 0-4-5.659V5a2 2 0 1 0-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 1 1-6 0v-1m6 0H9"></path>
                </svg>
            </div>
            <p class="fi-vet-notif-popover__empty-title">Sin notificaciones por ahora</p>
            <p class="fi-vet-notif-popover__empty-desc">Cuando haya avisos del sistema aparecerán aquí.</p>
        </div>
    </div>
</div>
