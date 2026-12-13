<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('child_name');
            $table->date('child_birth_date');
            $table->string('child_school')->nullable();
            $table->string('child_grade', 30);
            $table->string('entry_class', 30);
            $table->string('parent_name');
            $table->string('parent_whatsapp', 15)->index();
            $table->string('parent_email')->nullable();
            $table->string('source', 30)->index();
            $table->string('source_note')->nullable();
            $table->dateTime('consent_at');
            $table->string('status', 30)->default('baru')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
