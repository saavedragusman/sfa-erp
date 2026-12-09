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
        Schema::create('owners', function (Blueprint $table): void {
            $table->id();
            // An owner may exist without an account (BR-08), and one account never owns two owners.
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->restrictOnDelete();
            $table->string('document_id', 20)->unique();
            $table->string('full_name', 150);
            $table->string('whatsapp', 20);
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->timestampsTz();
        });

        // Laravel has no citext blueprint type, so the email column is added by hand: PostgreSQL then
        // compares it case-insensitively and the unique index only covers owners that have one (BR-06).
        DB::statement('ALTER TABLE owners ADD COLUMN email citext NULL');
        DB::statement('CREATE UNIQUE INDEX owners_email_unique ON owners (email) WHERE email IS NOT NULL');

        DB::statement('ALTER TABLE owners ADD CONSTRAINT owners_document_id_format_check CHECK (document_id ~ \'^[VEJ]-[0-9]+$\')');
        DB::statement('ALTER TABLE owners ADD CONSTRAINT owners_full_name_not_blank_check CHECK (btrim(full_name) <> \'\')');
        DB::statement('ALTER TABLE owners ADD CONSTRAINT owners_whatsapp_e164_check CHECK (whatsapp ~ \'^\+[1-9][0-9]{7,14}$\')');

        // Owner lookup by name: the clinic searches partial names, never exact ones.
        DB::statement('CREATE INDEX owners_full_name_trgm_idx ON owners USING gin (full_name gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('owners');
    }
};
