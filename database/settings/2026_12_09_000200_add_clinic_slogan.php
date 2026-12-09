<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The clinic slogan (DESIGN.md §2.4: Great Vibes, warm messages). It is optional: what is empty is
 * simply not printed on the public pages.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('clinic.slogan', 'Manos que sanan, Corazones que aman');
    }

    public function down(): void
    {
        $this->migrator->delete('clinic.slogan');
    }
};
