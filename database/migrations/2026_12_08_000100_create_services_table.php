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
        Schema::create('services', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('category', 32);
            $table->decimal('price_usd', 14, 2);
            $table->integer('duration_minutes');
            $table->text('description')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        DB::statement("ALTER TABLE services ADD CONSTRAINT services_name_not_blank_check CHECK (btrim(name) <> '')");
        DB::statement("ALTER TABLE services ADD CONSTRAINT services_category_check CHECK (category IN ('clinical', 'grooming', 'other'))");
        DB::statement('ALTER TABLE services ADD CONSTRAINT services_price_usd_non_negative_check CHECK (price_usd >= 0)');
        DB::statement('ALTER TABLE services ADD CONSTRAINT services_duration_minutes_positive_check CHECK (duration_minutes > 0)');

        // A deactivated service frees its name for a new one, so uniqueness only covers active rows.
        DB::statement('CREATE UNIQUE INDEX services_name_active_unique ON services (lower(name)) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX services_active_category_idx ON services (category, name) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
