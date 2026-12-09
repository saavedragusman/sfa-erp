<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Contact email and website of the clinic, printed in documents and transactional mail
 * (docs/design/email.jpeg). Both are optional: what is empty is simply not printed.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('clinic.contact_email', null);
        $this->migrator->add('clinic.website', null);
    }

    public function down(): void
    {
        $this->migrator->delete('clinic.contact_email');
        $this->migrator->delete('clinic.website');
    }
};
