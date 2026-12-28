<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Anak yang jadwalnya sudah dikonfirmasi sebelum fitur ini mendapat nomor, urut waktu konfirmasi. Aman dijalankan ulang. */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $rows = DB::table('class_choices')
                ->join('leads', 'leads.id', '=', 'class_choices.lead_id')
                ->join('semesters', 'semesters.id', '=', 'class_choices.semester_id')
                ->leftJoin('students', 'students.lead_id', '=', 'leads.id')
                ->where('class_choices.status', 'dikonfirmasi')->where('leads.status', 'terdaftar')
                ->whereNull('leads.deleted_at')->whereNull('students.id')
                ->orderBy('class_choices.decided_at')->orderBy('class_choices.id')
                ->get(['leads.id as lead_id', 'semesters.starts_on', 'class_choices.decided_at', 'class_choices.updated_at']);

            foreach ($rows->unique('lead_id') as $row) {
                $year = (int) substr($row->starts_on, 0, 4);
                $sequence = 1 + (int) DB::table('students')->where('year', $year)->max('sequence');

                DB::table('students')->insert([
                    'lead_id' => $row->lead_id, 'year' => $year, 'sequence' => $sequence,
                    'number' => sprintf('KIRA-%d-%04d', $year, $sequence), 'status' => 'aktif',
                    'joined_at' => $row->decided_at ?? $row->updated_at, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Tabelnya dihapus oleh migrasi pembuatnya.
    }
};
