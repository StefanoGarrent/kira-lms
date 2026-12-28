<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Kalender Pak Andi (28 Des 2026): ruang, dua sesi, minggu pertama, jenjang. Hanya data bawaan yang diganti. */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $this->rooms();
            $this->timeSlots();
            $this->semester();
            $this->lastMeeting();
            DB::table('modules')->whereIn('code', ['ai_magic_world', 'ai_super_builder'])
                ->whereNotExists(fn ($q) => $q->from('class_groups')->whereColumn('class_groups.module_id', 'modules.id'))
                ->update(['is_open' => false]);
        });
    }

    private function rooms(): void
    {
        foreach (['Aurora', 'Sora', 'Vortex', 'Nova'] as $i => $name) {
            if (DB::table('rooms')->where('name', $name)->doesntExist()) {
                DB::table('rooms')->where('name', 'Ruang '.($i + 1))->update(['name' => $name, 'updated_at' => now()]);
            }
        }
    }

    private function timeSlots(): void
    {
        $slots = DB::table('time_slots')->orderBy('number')->get();
        $times = $slots->map(fn ($s) => $s->number.' '.substr($s->starts_at, 0, 5).'-'.substr($s->ends_at, 0, 5))->all();

        if ($times !== ['1 13:30-15:00', '2 15:30-17:00', '3 17:30-19:00']) {
            return;
        }

        $early = $slots[0]->id;
        $used = DB::table('class_groups')->where('time_slot_id', $early)->exists() || DB::table('trial_slots')->where('time_slot_id', $early)->exists();

        // Nomor unik, jadi sesi 13.30 dikeluarkan dari urutan dulu.
        $used ? DB::table('time_slots')->where('id', $early)->update(['number' => 99]) : DB::table('time_slots')->where('id', $early)->delete();
        DB::table('time_slots')->where('id', $slots[1]->id)->update(['number' => 1]);
        DB::table('time_slots')->where('id', $slots[2]->id)->update(['number' => 2]);
        if ($used) {
            DB::table('time_slots')->where('id', $early)->update(['number' => 3]);
        }
        DB::table('time_slots')->insert([
            'number' => $used ? 4 : 3, 'starts_at' => '11:00', 'ends_at' => '12:30', 'for_trial' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function semester(): void
    {
        DB::table('semesters')->where(['name' => 'Semester 1 Tahun 2027', 'starts_on' => '2027-01-11'])
            ->update(['name' => 'Semester Genap 2027', 'starts_on' => '2027-01-18', 'updated_at' => now()]);
    }

    /** Rencana yang sudah terlanjur dibuat: pertemuan terakhir tanpa topik menjadi Showcase, sama dengan rencana baru. */
    private function lastMeeting(): void
    {
        DB::table('module_weeks')->whereNull('activity')->whereNull('updated_by')
            ->whereExists(fn ($q) => $q->from('semesters')->whereColumn('semesters.id', 'module_weeks.semester_id')
                ->whereColumn('semesters.meetings', 'module_weeks.meeting'))
            ->whereNotExists(fn ($q) => $q->from('module_week_topic')->whereColumn('module_week_id', 'module_weeks.id'))
            ->update(['activity' => 'Showcase']);
    }

    public function down(): void
    {
        // Nama ruang, sesi, dan tanggal bisa diubah dari panel; tidak dikembalikan otomatis.
    }
};
