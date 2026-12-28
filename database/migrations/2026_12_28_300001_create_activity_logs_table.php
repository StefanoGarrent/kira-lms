<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Log aktivitas (PB-07). Nama dan peran pelaku disalin supaya tetap terbaca walau akunnya berubah. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name');
            $table->string('actor_role', 30)->nullable()->index();
            $table->string('event', 20);
            $table->string('subject_type', 40);
            $table->unsignedBigInteger('subject_id');
            $table->string('description', 500);
            $table->json('details')->nullable();
            $table->dateTime('created_at')->index();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
