<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Pak Andi (30 Des 2026): Aurora, Sora, Vortex, dan Nova adalah nama hari. Ruangnya bernomor 1 sampai 4. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['Aurora', 'Sora', 'Vortex', 'Nova'] as $i => $name) {
            $number = 'Ruang '.($i + 1);
            if (DB::table('rooms')->where('name', $number)->doesntExist()) {
                DB::table('rooms')->where('name', $name)->update(['name' => $number, 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Nama ruang bisa diubah dari panel; tidak dikembalikan otomatis.
    }
};
