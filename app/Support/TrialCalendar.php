<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Jadwal trial 6 sampai 18 Januari 2027 dari Pak Andi (30 Des 2026); sesi 60 menit dipilih Stefano.
 * Dijalankan sekali oleh migrasi. Data yang sudah diubah staf tidak ditimpa.
 */
class TrialCalendar
{
    /** Sesi trial, urut jam. */
    private const SESSIONS = [
        ['09:00', '10:00'], ['10:30', '11:30'], ['13:00', '14:00'], ['14:00', '15:00'], ['14:30', '15:30'], ['16:00', '17:00'],
    ];

    private const WEEKDAY = ['13:00', '14:30', '16:00'];

    private const FRIDAY_SATURDAY = ['09:00', '10:30', '13:00', '14:00'];

    /** Ruang per hari sama dengan kelasnya; Senin dan Sabtu memakai Aurora. */
    private const ROOMS = [1 => 'Aurora', 2 => 'Aurora', 3 => 'Sora', 4 => 'Vortex', 5 => 'Nova', 6 => 'Aurora'];

    /** Mengganti satu sesi trial bawaan (11.00–12.30) dengan enam sesi 60 menit. */
    public function prepareSessions(): void
    {
        $current = DB::table('time_slots')->where('for_trial', true)->get();

        if ($current->count() !== 1 || substr($current[0]->starts_at, 0, 5).'-'.substr($current[0]->ends_at, 0, 5) !== '11:00-12:30') {
            return;
        }

        DB::transaction(function () use ($current) {
            if (DB::table('trial_slots')->where('time_slot_id', $current[0]->id)->doesntExist()) {
                DB::table('time_slots')->where('id', $current[0]->id)->delete();
            }
            $number = (int) DB::table('time_slots')->max('number');
            foreach (self::SESSIONS as [$start, $end]) {
                DB::table('time_slots')->insert([
                    'number' => ++$number, 'starts_at' => $start, 'ends_at' => $end, 'for_trial' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function openSeason(): void
    {
        $sessions = DB::table('time_slots')->where('for_trial', true)->get()->keyBy(fn ($s) => substr($s->starts_at, 0, 5));
        $rooms = DB::table('rooms')->pluck('id', 'name');
        $holidays = DB::table('holidays')->pluck('date')->map(fn ($date) => substr((string) $date, 0, 10));

        DB::transaction(function () use ($sessions, $rooms, $holidays) {
            for ($date = CarbonImmutable::parse('2027-01-06'); $date->lte('2027-01-18'); $date = $date->addDay()) {
                $room = $rooms[self::ROOMS[$date->dayOfWeekIso] ?? ''] ?? null;
                if (! $room || $holidays->contains($date->toDateString())) {
                    continue;
                }
                foreach ($date->dayOfWeekIso >= 5 ? self::FRIDAY_SATURDAY : self::WEEKDAY as $start) {
                    $session = $sessions[$start] ?? null;
                    if (! $session || $date->setTimeFromTimeString($start)->isPast() || $this->roomIsTaken($date, $room, $session)) {
                        continue;
                    }
                    DB::table('trial_slots')->insert([
                        'date' => $date->toDateString(), 'time_slot_id' => $session->id, 'room_id' => $room, 'instructor_id' => null,
                        'capacity' => 10, 'is_open' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    private function roomIsTaken(CarbonImmutable $date, int $room, object $session): bool
    {
        return DB::table('trial_slots')->join('time_slots', 'time_slots.id', '=', 'trial_slots.time_slot_id')
            ->whereDate('trial_slots.date', $date->toDateString())->where('trial_slots.room_id', $room)
            ->where('time_slots.starts_at', '<', $session->ends_at)->where('time_slots.ends_at', '>', $session->starts_at)->exists();
    }
}
