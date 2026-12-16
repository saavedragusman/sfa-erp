<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('clinical.doctor_patient_isolation', false);
    }

    public function down(): void
    {
        $this->migrator->delete('clinical.doctor_patient_isolation');
    }
};
