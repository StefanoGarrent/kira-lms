<?php

namespace App\Support;

use App\Models\ClassGroup;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\TrialSlot;
use Illuminate\Validation\ValidationException;

/** Bentrok ruang dan instruktur antara kelas mingguan dan jadwal trial. */
class ScheduleClash
{
    /** Trial tidak boleh bentrok dengan trial lain atau kelas yang berjalan pada tanggal itu. */
    public static function forTrial(TrialSlot $slot): void
    {
        $sessions = self::sessionsAt($slot->time_slot_id);
        $others = TrialSlot::with(['room', 'instructor', 'timeSlot'])
            ->whereDate('date', $slot->date)->whereIn('time_slot_id', $sessions)
            ->when($slot->exists, fn ($q) => $q->whereKeyNot($slot->id))->get();

        self::check($slot->room_id, $slot->instructor_id, $others, fn (TrialSlot $other) => 'trial', fn (TrialSlot $other) => $other->dateLabel('j F').' '.$other->timeSlot->label());

        $classes = ClassGroup::with(['room', 'instructor', 'timeSlot', 'module', 'semester'])->where([
            'semester_id' => Semester::current()?->id, 'weekday' => $slot->date->dayOfWeekIso,
        ])->whereIn('time_slot_id', $sessions)->get()->filter(fn (ClassGroup $group) => $group->meetsOn($slot->date));
        self::check($slot->room_id, $slot->instructor_id, $classes, fn (ClassGroup $c) => 'kelas '.$c->module->name, fn (ClassGroup $c) => $c->sessionLabel());
    }

    /** Kelas baru tidak boleh bentrok dengan trial mendatang pada tanggal pertemuannya. */
    public static function forClass(ClassGroup $group): void
    {
        $trials = TrialSlot::with(['room', 'instructor', 'timeSlot'])
            ->whereDate('date', '>=', today())->whereIn('time_slot_id', self::sessionsAt($group->time_slot_id))->get()
            ->filter(fn (TrialSlot $slot) => $slot->date->dayOfWeekIso === (int) $group->weekday && $group->semester && $group->meetsOn($slot->date));

        self::check($group->room_id, $group->instructor_id, $trials, fn (TrialSlot $slot) => 'trial', fn (TrialSlot $slot) => $slot->dateLabel('j F').' '.$slot->timeSlot->label());
    }

    /** @return list<int> Sesi yang jamnya bersinggungan dengan sesi ini, termasuk sesi ini. */
    private static function sessionsAt(int|string|null $id): array
    {
        $session = TimeSlot::find($id);

        return $session ? TimeSlot::overlapping($session)->pluck('id')->all() : [];
    }

    private static function check(int|string|null $roomId, int|string|null $instructorId, iterable $others, callable $what, callable $when): void
    {
        foreach ($others as $other) {
            if ((int) $roomId === $other->room_id) {
                throw ValidationException::withMessages(['room_id' => "{$other->room->name} sudah dipakai {$what($other)} pada {$when($other)}. Pilih ruang atau sesi lain."]);
            }
        }
        foreach ($others as $other) {
            if ($instructorId !== null && (int) $instructorId === $other->instructor_id) {
                throw ValidationException::withMessages(['instructor_id' => "{$other->instructor->name} sudah mengajar {$what($other)} pada {$when($other)}. Pilih instruktur atau sesi lain."]);
            }
        }
    }
}
