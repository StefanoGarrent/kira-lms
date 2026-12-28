<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data master kurikulum (PB-08): modul, topik, semester, minggu libur, sesi, dan ruang. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('level');
            $table->unsignedTinyInteger('position');
            $table->timestamps();
        });

        Schema::create('topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('title');
            $table->string('summary');
            $table->string('result')->nullable();
            $table->string('pages', 20)->nullable();
            $table->timestamps();
            $table->unique(['module_id', 'position']);
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('starts_on');
            $table->unsignedTinyInteger('meetings');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('semester_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['semester_id', 'week_start']);
        });

        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['rooms', 'time_slots', 'semester_holidays', 'semesters', 'topics', 'modules'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
