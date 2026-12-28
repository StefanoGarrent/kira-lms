<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jadwal trial, pengajuan, penilaian lima aspek, dan penempatan (PB-34, PB-09, PB-10, PB-11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trial_slots', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('capacity')->default(10);
            $table->boolean('is_open')->default(true);
            $table->timestamps();
            $table->unique(['date', 'time_slot_id', 'room_id'], 'trial_slots_room_unique');
            $table->unique(['date', 'time_slot_id', 'instructor_id'], 'trial_slots_instructor_unique');
        });

        // Satu baris per anak: pengajuan, keputusan, penilaian, dan penempatan.
        Schema::create('trials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('trial_slot_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->json('preferred_days')->nullable();
            $table->string('note', 300)->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            foreach (['understanding', 'practice', 'creativity', 'project', 'attitude'] as $aspect) {
                $table->unsignedTinyInteger("score_$aspect")->nullable();
            }
            $table->text('progress_note')->nullable();
            $table->text('practice_note')->nullable();
            $table->foreignId('recommended_module_id')->nullable()->constrained('modules')->restrictOnDelete();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assessed_at')->nullable();
            $table->foreignId('placed_module_id')->nullable()->constrained('modules')->restrictOnDelete();
            $table->foreignId('placed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('placed_at')->nullable();
            $table->string('report_number', 20)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trials');
        Schema::dropIfExists('trial_slots');
    }
};
