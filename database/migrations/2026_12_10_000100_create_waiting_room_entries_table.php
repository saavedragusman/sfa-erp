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
        Schema::create('waiting_room_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('groomer_name', 120)->nullable();
            $table->foreignId('checked_in_by')->constrained('users')->restrictOnDelete();
            $table->smallInteger('priority')->default(1);
            $table->string('status', 24)->default('waiting');
            $table->text('notes')->nullable();
            $table->timestampTz('checked_in_at')->useCurrent();
            $table->timestampTz('called_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_priority_check CHECK (priority IN (1, 2, 3))');
        DB::statement("ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_status_check CHECK (status IN ('waiting', 'in_consultation', 'completed', 'cancelled', 'no_show'))");
        DB::statement("ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_groomer_name_not_blank_check CHECK (groomer_name IS NULL OR btrim(groomer_name) <> '')");
        DB::statement('ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_single_assignee_check CHECK (NOT (doctor_id IS NOT NULL AND groomer_name IS NOT NULL))');
        DB::statement('ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_called_at_check CHECK (called_at IS NULL OR called_at >= checked_in_at)');
        DB::statement('ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_completed_at_check CHECK (completed_at IS NULL OR (called_at IS NOT NULL AND completed_at >= called_at))');
        DB::statement('ALTER TABLE waiting_room_entries ADD CONSTRAINT waiting_room_entries_cancelled_at_check CHECK (cancelled_at IS NULL OR cancelled_at >= checked_in_at)');

        // BR-18: at most one active entry per patient.
        DB::statement("CREATE UNIQUE INDEX waiting_room_entries_active_patient_unique ON waiting_room_entries (patient_id) WHERE status IN ('waiting', 'in_consultation')");

        // BR-22: at most one in_consultation entry per doctor.
        DB::statement("CREATE UNIQUE INDEX waiting_room_entries_busy_doctor_unique ON waiting_room_entries (doctor_id) WHERE status = 'in_consultation' AND doctor_id IS NOT NULL");

        // Read indexes for wire:poll.5s.visible and BR-04 isolation (p95 < 300 ms).
        DB::statement('CREATE INDEX waiting_room_entries_doctor_queue_idx ON waiting_room_entries (doctor_id, status, priority DESC, checked_in_at ASC)');
        DB::statement("CREATE INDEX waiting_room_entries_active_board_idx ON waiting_room_entries (status, priority DESC, checked_in_at ASC) WHERE status IN ('waiting', 'in_consultation')");
        DB::statement("CREATE INDEX waiting_room_entries_completed_at_idx ON waiting_room_entries (completed_at DESC, doctor_id) WHERE status = 'completed'");
        DB::statement("CREATE INDEX waiting_room_entries_doctor_patient_idx ON waiting_room_entries (doctor_id, patient_id) WHERE doctor_id IS NOT NULL AND status IN ('waiting', 'in_consultation', 'completed')");
    }

    public function down(): void
    {
        Schema::dropIfExists('waiting_room_entries');
    }
};
