<?php

declare(strict_types=1);

namespace App\Enums;

enum PatientSex: string
{
    case Male = 'male';
    case Female = 'female';
    case Unknown = 'unknown';

    /**
     * Spanish UI label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Male => 'Macho',
            self::Female => 'Hembra',
            self::Unknown => 'Desconocido',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $sex) {
            $options[$sex->value] = $sex->label();
        }

        return $options;
    }
}
