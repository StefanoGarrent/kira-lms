<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Siswa resmi dan nomor induk (PB-13). Data pribadi tetap satu tempat, di tabel leads. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->unique()->constrained()->restrictOnDelete();
            // Nomor induk = KIRA-{year}-{sequence}; keduanya disimpan supaya urutannya bisa dikunci.
            $table->string('number', 20)->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->string('status', 20)->default('aktif')->index();
            $table->dateTime('joined_at');
            $table->dateTime('left_at')->nullable();
            $table->string('left_reason', 500)->nullable();
            $table->string('last_class')->nullable();
            $table->timestamps();
            $table->unique(['year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
