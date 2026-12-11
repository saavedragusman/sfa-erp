<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Waiting room entry lifecycle (BR-18, BR-21).
 */
enum WaitingRoomStatus: string
{
    case Waiting = 'waiting';
    case InConsultation = 'in_consultation';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'En espera',
            self::InConsultation => 'En consulta',
            self::Completed => 'Atendido',
            self::Cancelled => 'Cancelado',
            self::NoShow => 'No asistió',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Waiting, self::InConsultation], true);
    }

    public function isTerminal(): bool
    {
        return ! $this->isActive();
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Waiting => in_array($target, [self::InConsultation, self::Cancelled, self::NoShow], true),
            self::InConsultation => $target === self::Completed,
            self::Completed, self::Cancelled, self::NoShow => false,
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }
}
