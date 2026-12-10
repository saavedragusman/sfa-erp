<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * F0 shipped `#f59e0b` (amber) as the clinic brand color, which contradicts DESIGN.md §2.1
 * (`--brand-primary` `#4A749C`). Only the untouched F0 default is replaced: a color the clinic
 * chose on purpose stays as it is.
 */
return new class extends SettingsMigration
{
    private const F0_DEFAULT = '#f59e0b';

    private const DESIGN_DEFAULT = '#4A749C';

    public function up(): void
    {
        $this->migrator->update(
            'clinic.primary_color',
            fn (string $color): string => mb_strtolower($color) === self::F0_DEFAULT ? self::DESIGN_DEFAULT : $color,
        );
    }

    public function down(): void
    {
        $this->migrator->update(
            'clinic.primary_color',
            fn (string $color): string => mb_strtolower($color) === mb_strtolower(self::DESIGN_DEFAULT) ? self::F0_DEFAULT : $color,
        );
    }
};
