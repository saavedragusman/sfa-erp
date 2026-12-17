@props([
    'entry',
    'timezone' => 'America/Caracas',
    'variant' => 'default',
    'position' => null,
])

@php
    use App\Enums\WaitingRoomPriority;
    use App\Enums\WaitingRoomStatus;

    /** @var \App\Models\WaitingRoomEntry $entry */
    $priority = $entry->priority;
    $status = $entry->status;
    $isUrgentActive = $priority === WaitingRoomPriority::Urgent && $status === WaitingRoomStatus::Waiting;

    $chipClass = match ($priority) {
        WaitingRoomPriority::Urgent => 'wr-chip wr-chip--urgent',
        WaitingRoomPriority::Priority => 'wr-chip wr-chip--priority',
        WaitingRoomPriority::Normal => 'wr-chip wr-chip--normal',
    };

    $minutesWaiting = max(0, (int) $entry->checked_in_at->diffInMinutes(now()));
    $timeLabel = match ($status) {
        WaitingRoomStatus::Waiting => $minutesWaiting === 0 ? 'recién llegado' : "{$minutesWaiting} min",
        WaitingRoomStatus::InConsultation => $entry->called_at !== null
            ? 'hace '.max(0, (int) $entry->called_at->diffInMinutes(now())).' min'
            : 'en consulta',
        WaitingRoomStatus::Completed => $entry->completed_at?->setTimezone($timezone)->format('g:i a') ?? '',
        default => $entry->checked_in_at->setTimezone($timezone)->format('g:i a'),
    };

    $assigneeText = match (true) {
        $entry->doctor !== null => $entry->doctor->name,
        $entry->groomer_name !== null => $entry->groomer_name.' · Peluquería',
        $priority === WaitingRoomPriority::Urgent => 'Urgencia sin asignar',
        default => 'Sin asignar',
    };

    $isUnassignedUrgency = $entry->doctor === null && $entry->groomer_name === null && $priority === WaitingRoomPriority::Urgent;
    $isWaitLong = $status === WaitingRoomStatus::Waiting && $minutesWaiting > 60;
    $stripeClass = match ($priority) {
        WaitingRoomPriority::Urgent => 'wr-doc-qcard__stripe wr-doc-qcard__stripe--urgent',
        WaitingRoomPriority::Priority => 'wr-doc-qcard__stripe wr-doc-qcard__stripe--priority',
        WaitingRoomPriority::Normal => 'wr-doc-qcard__stripe wr-doc-qcard__stripe--normal',
    };
    $boardStripeClass = match ($priority) {
        WaitingRoomPriority::Urgent => 'wr-gen-card__stripe wr-gen-card__stripe--urgent',
        WaitingRoomPriority::Priority => 'wr-gen-card__stripe wr-gen-card__stripe--priority',
        WaitingRoomPriority::Normal => 'wr-gen-card__stripe wr-gen-card__stripe--normal',
    };
@endphp

@if ($variant === 'board-waiting')
    <article {{ $attributes->class([
        'wr-gen-card',
        'wr-gen-card--urgent' => $priority === WaitingRoomPriority::Urgent,
        'wr-gen-card--priority' => $priority === WaitingRoomPriority::Priority,
    ]) }}>
        <div class="{{ $boardStripeClass }}" aria-hidden="true"></div>

        <div class="wr-gen-card__body">
            <div class="wr-gen-card__top">
                <span class="{{ $chipClass }}">
                    @if ($priority === WaitingRoomPriority::Urgent)
                        <span class="wr-doc-qcard__ping" aria-hidden="true"></span>
                    @elseif ($priority === WaitingRoomPriority::Priority)
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 8v5M12 16h.01"></path>
                        </svg>
                    @else
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M12 7v5l3 2"></path>
                        </svg>
                    @endif
                    <span>{{ $priority->label() }}</span>
                </span>

                <span @class(['wr-gen-card__time', 'wr-gen-card__time--long' => $isWaitLong])>
                    {{ $timeLabel }}
                </span>
            </div>

            <div>
                <h3 class="wr-gen-card__pet">
                    {{ $entry->patient->name }}@if ($entry->patient->breed) <span class="wr-gen-card__breed">· {{ $entry->patient->breed }}</span>@endif
                </h3>
                <p class="wr-gen-card__owner">Tutor: {{ $entry->patient->owner->full_name }}</p>
                <p @class(['wr-gen-card__meta', 'wr-gen-card__meta--open-urgency' => $isUnassignedUrgency])>
                    {{ $entry->service->name }} · {{ $assigneeText }}
                </p>
            </div>

            @if ($entry->notes)
                <div @class(['wr-gen-card__note', 'wr-gen-card__note--urgent' => $priority === WaitingRoomPriority::Urgent])>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 16v-4m0-4h.01"></path>
                    </svg>
                    <span>{{ $entry->notes }}</span>
                </div>
            @endif

            @if ($slot->isNotEmpty())
                <div class="wr-gen-card__actions">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </article>
@elseif ($variant === 'board-consultation')
    <article {{ $attributes->class(['wr-gen-card', 'wr-gen-card--consultation']) }}>
        <div class="wr-gen-card__topbar" aria-hidden="true"></div>

        <div class="wr-gen-card__body wr-gen-card__body--flush">
            <div class="wr-gen-card__top">
                <span class="{{ $chipClass }}">
                    <span>{{ $priority->label() }}</span>
                </span>

                <span class="wr-gen-card__time wr-gen-card__time--consult">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 8v4l3 2"></path>
                    </svg>
                    <span>{{ $timeLabel }}</span>
                </span>
            </div>

            <div>
                <h3 class="wr-gen-card__pet">
                    {{ $entry->patient->name }}@if ($entry->patient->breed) <span class="wr-gen-card__breed">· {{ $entry->patient->breed }}</span>@endif
                </h3>
                <p class="wr-gen-card__owner">Tutor: {{ $entry->patient->owner->full_name }}</p>
                <p class="wr-gen-card__meta">
                    {{ $entry->service->name }} · {{ $assigneeText }}
                </p>
            </div>

            @if ($entry->notes)
                <p class="wr-card__note">{{ $entry->notes }}</p>
            @endif

            @if ($slot->isNotEmpty())
                <div class="wr-gen-card__actions">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </article>
@elseif ($variant === 'board-completed')
    <article {{ $attributes->class(['wr-gen-card', 'wr-gen-card--completed']) }}>
        <div class="wr-gen-card__body wr-gen-card__body--compact">
            <div class="wr-gen-card__top">
                <span class="{{ $chipClass }}">
                    <span>{{ $priority->label() }}</span>
                </span>
                <span class="wr-gen-card__time">{{ $timeLabel }}</span>
            </div>

            <div>
                <h3 class="wr-gen-card__pet">
                    {{ $entry->patient->name }}@if ($entry->patient->breed) <span class="wr-gen-card__breed">· {{ $entry->patient->breed }}</span>@endif
                </h3>
                <p class="wr-gen-card__owner">Tutor: {{ $entry->patient->owner->full_name }}</p>
                <p class="wr-gen-card__meta">{{ $entry->service->name }} · {{ $assigneeText }}</p>
            </div>

            @if ($entry->notes)
                <p class="wr-card__note">{{ $entry->notes }}</p>
            @endif
        </div>
    </article>
@elseif ($variant === 'doctor')
    <article {{ $attributes->class(['wr-doc-qcard', 'wr-doc-qcard--urgent' => $isUrgentActive]) }}>
        <div class="{{ $stripeClass }}" aria-hidden="true"></div>

        <div class="wr-doc-qcard__body">
            <div class="wr-doc-qcard__top">
                <div class="wr-doc-qcard__badges">
                    @if ($position !== null)
                        <span class="wr-doc-qcard__pos">#{{ $position }}</span>
                    @endif

                    <span class="{{ $chipClass }}">
                        @if ($priority === WaitingRoomPriority::Urgent)
                            <span class="wr-doc-qcard__ping" aria-hidden="true"></span>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
                                <path d="M12 9v4M12 17h.01"></path>
                            </svg>
                        @elseif ($priority === WaitingRoomPriority::Priority)
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 8v5M12 16h.01"></path>
                            </svg>
                        @else
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"></circle>
                                <path d="M12 7v5l3 2"></path>
                            </svg>
                        @endif
                        <span>{{ $priority->label() }}</span>
                    </span>
                </div>

                <span @class(['wr-doc-qcard__wait', 'wr-doc-qcard__wait--long' => $isWaitLong])>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path d="M12 7v5l3 2"></path>
                    </svg>
                    <span>{{ $timeLabel }}</span>
                </span>
            </div>

            <div>
                <h4 class="wr-doc-qcard__pet">
                    {{ $entry->patient->name }}
                    <span class="wr-doc-qcard__species">
                        · {{ $entry->patient->species->label() }}@if ($entry->patient->breed) · {{ $entry->patient->breed }}@endif
                    </span>
                </h4>
                <p class="wr-doc-qcard__owner">
                    Tutor: <strong>{{ $entry->patient->owner->full_name }}</strong>
                </p>
                <p @class(['wr-doc-qcard__meta', 'wr-doc-qcard__meta--open-urgency' => $isUnassignedUrgency])>
                    {{ $entry->service->name }} · {{ $assigneeText }}
                </p>
            </div>

            @if ($entry->notes)
                <p class="wr-card__note">{{ $entry->notes }}</p>
            @endif

            @if ($slot->isNotEmpty())
                <div class="wr-doc-qcard__actions">
                    {{ $slot }}
                </div>
            @endif
        </div>
    </article>
@else
<article {{ $attributes->class(['wr-card', 'wr-card--urgent' => $isUrgentActive]) }}>
    <div class="wr-card__top">
        <span class="{{ $chipClass }}">
            @if ($priority === WaitingRoomPriority::Urgent)
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
                    <path d="M12 9v4M12 17h.01"></path>
                </svg>
            @elseif ($priority === WaitingRoomPriority::Priority)
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 8v5M12 16h.01"></path>
                </svg>
            @else
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 7v5l3 2"></path>
                </svg>
            @endif
            <span>{{ $priority->label() }}</span>
        </span>
        <span class="wr-card__time">{{ $timeLabel }}</span>
    </div>

    <div>
        <p class="wr-card__pet">
            {{ $entry->patient->name }}
            @if ($entry->patient->breed)
                <span class="wr-card__breed">· {{ $entry->patient->breed }}</span>
            @endif
        </p>
        <p class="wr-card__owner">Tutor: {{ $entry->patient->owner->full_name }}</p>
    </div>

    <p @class(['wr-card__meta', 'wr-card__meta--open-urgency' => $isUnassignedUrgency])>
        {{ $entry->service->name }} · {{ $assigneeText }}
    </p>

    @if ($entry->notes)
        <p class="wr-card__note">{{ $entry->notes }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="wr-card__actions">
            {{ $slot }}
        </div>
    @endif
</article>
@endif
