<?php

namespace App\Support;

use App\Enums\EntryClass;
use Illuminate\Support\Facades\DB;

/**
 * Kelas SD Semester Genap 2027 dari Pak Andi (30 Des 2026). Dijalankan sekali oleh migrasi,
 * dan hanya bila semester itu belum punya kelas sama sekali.
 */
class ClassTimetable
{
    /** Selasa sampai Jumat; kalender akademik tidak memuat kelas Senin dan Sabtu. */
    private const WEEKDAYS = [2, 3, 4, 5];

    /** Nomor ruang, nomor sesi, dan modulnya; sama di semua hari. */
    private const CLASSES = [
        [1, 1, EntryClass::FantasyZoo], [2, 2, EntryClass::FantasyZoo], [3, 1, EntryClass::SmartLife], [4, 2, EntryClass::SmartLife],
    ];

    public function fill(): void
    {
        $semester = DB::table('semesters')->whereDate('starts_on', '2027-01-18')->value('id');
        $rooms = DB::table('rooms')->orderBy('id')->pluck('id');
        $sessions = DB::table('time_slots')->where('for_trial', false)->pluck('id', 'number');
        $modules = DB::table('modules')->pluck('id', 'code');

        if (! $semester || $rooms->count() < 4 || ! isset($sessions[1], $sessions[2]) || DB::table('class_groups')->where('semester_id', $semester)->exists()) {
            return;
        }

        $rows = [];
        foreach (self::WEEKDAYS as $weekday) {
            foreach (self::CLASSES as [$room, $session, $class]) {
                $rows[] = [
                    'semester_id' => $semester, 'module_id' => $modules[$class->value], 'weekday' => $weekday, 'time_slot_id' => $sessions[$session],
                    'room_id' => $rooms[$room - 1], 'instructor_id' => null, 'capacity' => 10, 'is_open' => true, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        DB::table('class_groups')->insert($rows);
    }
}
