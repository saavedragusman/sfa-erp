@props([
    'entry',
    'timezone' => 'America/Caracas',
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
@endphp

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
