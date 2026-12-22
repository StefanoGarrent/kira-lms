<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Domisili (kecamatan dan kota) di formulir pendaftaran. Kosong untuk pendaftar dari formulir lama. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('parent_domicile', 150)->nullable()->after('parent_name');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('parent_domicile');
        });
    }
};
