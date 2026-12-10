<?php

declare(strict_types=1);

namespace App\Enums;

enum PatientSpecies: string
{
    case Dog = 'dog';
    case Cat = 'cat';
    case Bird = 'bird';
    case Exotic = 'exotic';
    case Other = 'other';

    /**
     * Spanish UI label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Dog => 'Perro',
            self::Cat => 'Gato',
            self::Bird => 'Ave',
            self::Exotic => 'Exótico',
            self::Other => 'Otro',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $species) {
            $options[$species->value] = $species->label();
        }

        return $options;
    }
}
