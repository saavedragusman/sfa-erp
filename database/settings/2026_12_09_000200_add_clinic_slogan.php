<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The clinic slogan (DESIGN.md §2.4: Great Vibes, warm messages). It is optional and starts empty:
 * a fresh clinic never inherits another clinic's slogan, it writes its own in Ajustes.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('clinic.slogan', null);
    }

    public function down(): void
    {
        $this->migrator->delete('clinic.slogan');
    }
};
