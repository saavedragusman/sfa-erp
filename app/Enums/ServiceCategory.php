<?php

declare(strict_types=1);

namespace App\Enums;

enum ServiceCategory: string
{
    case Clinical = 'clinical';
    case Grooming = 'grooming';
    case Other = 'other';

    /**
     * Spanish UI label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Clinical => 'Clínico',
            self::Grooming => 'Peluquería',
            self::Other => 'Otro',
        };
    }

    /**
     * Only clinical services need a doctor profile to be enabled (BR-63, F2a).
     */
    public function isClinical(): bool
    {
        return $this === self::Clinical;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $category) {
            $options[$category->value] = $category->label();
        }

        return $options;
    }
}
