<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Isi awal data master. Lewat migrasi, karena deploy hanya menjalankan migrasi. */
return new class extends Migration
{
    public function up(): void
    {
        // Semua atau tidak sama sekali, dan aman dijalankan ulang bila deploy terputus.
        if (DB::table('modules')->doesntExist()) {
            DB::transaction(fn () => $this->fill());
        }
    }

    private function fill(): void
    {
        $now = ['created_at' => now(), 'updated_at' => now()];
        $position = 0;

        foreach (require database_path('data/curriculum.php') as $code => $module) {
            $moduleId = DB::table('modules')->insertGetId([
                'code' => $code, 'name' => $module['name'], 'level' => $module['level'], 'position' => ++$position, ...$now,
            ]);

            DB::table('topics')->insert(collect($module['topics'])->map(fn (array $topic, int $i) => [
                'module_id' => $moduleId, 'position' => $i + 1,
                'title' => $topic[0], 'summary' => $topic[1], 'result' => $topic[2], 'pages' => $topic[3], ...$now,
            ])->all());
        }

        foreach ([['13:30', '15:00'], ['15:30', '17:00'], ['17:30', '19:00']] as $i => [$start, $end]) {
            DB::table('time_slots')->insert(['number' => $i + 1, 'starts_at' => $start, 'ends_at' => $end, ...$now]);
        }

        foreach (range(1, 4) as $number) {
            DB::table('rooms')->insert(['name' => "Ruang $number", ...$now]);
        }

        DB::table('semesters')->insert([
            'name' => 'Semester 1 Tahun 2027', 'starts_on' => '2027-01-11', 'meetings' => 14, 'is_active' => true, ...$now,
        ]);
    }

    public function down(): void
    {
        // Tabelnya dihapus oleh migrasi pembuatnya.
    }
};
