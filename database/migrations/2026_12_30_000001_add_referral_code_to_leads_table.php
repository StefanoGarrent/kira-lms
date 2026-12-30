<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kode referral dari sales di formulir pendaftaran, boleh kosong (tambahan Pak Andi, 30 Des 2026). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('referral_code', 30)->nullable()->after('source_note');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('referral_code');
        });
    }
};
