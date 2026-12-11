<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Waiting room triage priority (BR-19, DESIGN.md §2.3).
 */
enum WaitingRoomPriority: int
{
    case Normal = 1;
    case Priority = 2;
    case Urgent = 3;

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Priority => 'Prioritario',
            self::Urgent => 'Urgencia',
        };
    }

    public function isUrgent(): bool
    {
        return $this === self::Urgent;
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $priority) {
            $options[$priority->value] = $priority->label();
        }

        return $options;
    }
}
