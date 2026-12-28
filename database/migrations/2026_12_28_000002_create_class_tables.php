<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kelas, rencana mingguan per modul, dan pilihan jadwal siswa (PB-08, PB-12). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('module_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->foreignId('time_slot_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('instructor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('capacity')->default(10);
            $table->boolean('is_open')->default(true);
            $table->timestamps();
            $table->unique(['semester_id', 'weekday', 'time_slot_id', 'room_id'], 'class_groups_room_unique');
            $table->unique(['semester_id', 'weekday', 'time_slot_id', 'instructor_id'], 'class_groups_instructor_unique');
        });

        Schema::create('module_weeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('meeting');
            $table->string('activity')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['semester_id', 'module_id', 'meeting']);
        });

        Schema::create('module_week_topic', function (Blueprint $table) {
            $table->foreignId('module_week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position')->default(1);
            $table->primary(['module_week_id', 'topic_id']);
        });

        // Satu baris per anak per semester; mengganti pilihan memperbarui baris yang sama.
        Schema::create('class_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->foreignId('module_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20)->index();
            $table->text('reason')->nullable();
            $table->foreignId('chosen_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['lead_id', 'semester_id']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->string('placement_class', 40)->nullable()->after('entry_class');
            $table->dateTime('trial_skipped_at')->nullable()->after('decided_by');
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn(['placement_class', 'trial_skipped_at']));

        foreach (['class_choices', 'module_week_topic', 'module_weeks', 'class_groups'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
