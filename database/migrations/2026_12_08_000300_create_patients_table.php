<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            // BR-09: a patient belongs to exactly one owner, and an owner with patients is never deleted.
            $table->foreignId('owner_id')->constrained('owners')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('species', 32);
            $table->string('breed', 120)->nullable();
            $table->string('sex', 16)->default('unknown');
            $table->date('birthdate')->nullable();
            $table->string('color', 80)->nullable();
            $table->string('microchip', 15)->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE patients ADD CONSTRAINT patients_name_not_blank_check CHECK (btrim(name) <> '')");
        DB::statement("ALTER TABLE patients ADD CONSTRAINT patients_species_check CHECK (species IN ('dog', 'cat', 'bird', 'exotic', 'other'))");
        DB::statement("ALTER TABLE patients ADD CONSTRAINT patients_sex_check CHECK (sex IN ('male', 'female', 'unknown'))");
        // PostgreSQL runs this guard in UTC; the Actions validate against the clinic timezone (BR-09).
        DB::statement('ALTER TABLE patients ADD CONSTRAINT patients_birthdate_not_future_check CHECK (birthdate IS NULL OR birthdate <= CURRENT_DATE)');
        DB::statement("ALTER TABLE patients ADD CONSTRAINT patients_microchip_format_check CHECK (microchip IS NULL OR microchip ~ '^[0-9]{15}$')");

        // The owner list of `OwnerResource` and the portal query read patients by owner.
        DB::statement('CREATE INDEX patients_owner_id_idx ON patients (owner_id)');

        // BR-09: the microchip is unique only when it exists, so many patients may lack one.
        DB::statement('CREATE UNIQUE INDEX patients_microchip_unique ON patients (microchip) WHERE microchip IS NOT NULL');

        // Patient lookup by name: the clinic searches partial names, never exact ones.
        DB::statement('CREATE INDEX patients_name_trgm_idx ON patients USING gin (name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
