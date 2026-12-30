<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Semester;
use App\Models\User;
use App\Support\ScheduleClash;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Menyimpan dan menghapus kelas dengan aturan bentrok ruang, bentrok instruktur, dan kelas berisi siswa. */
class SaveClassGroup
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, ?ClassGroup $group = null): ClassGroup
    {
        try {
            return DB::transaction(function () use ($data, $group) {
                if ($group) {
                    // Kunci yang sama dengan pemesanan kursi, supaya jumlah kursi tidak berubah di tengah jalan.
                    $group = ClassGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();
                }
                $candidate = ($group ?? new ClassGroup(['semester_id' => Semester::current()?->id]))->fill($data);

                $this->guardStudents($candidate);
                $this->guardInstructor($candidate);
                $this->guardClash($candidate);
                ScheduleClash::forClass($candidate);
                $candidate->save();

                return $candidate;
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dua staf menyimpan bersamaan: cari lagi bentroknya untuk pesan yang jelas.
            $candidate = ($group?->fresh() ?? new ClassGroup(['semester_id' => Semester::current()?->id]))->fill($data);
            $this->guardClash($candidate);

            throw $e;
        }
    }

    public function delete(ClassGroup $group): void
    {
        DB::transaction(function () use ($group) {
            $locked = ClassGroup::whereKey($group->id)->lockForUpdate()->firstOrFail();

            if ($locked->seatedChoices()->sharedLock()->exists()) {
                throw ValidationException::withMessages(['class_group' => 'Kelas ini sudah berisi siswa, jadi tidak bisa dihapus.']);
            }

            // Tersisa pilihan yang tidak lagi memakai kursi (calon siswa dihapus atau berhenti).
            $locked->choices()->delete();
            $locked->delete();
        });
    }

    private function guardStudents(ClassGroup $group): void
    {
        $taken = $group->exists ? $group->seatedChoices()->sharedLock()->count() : 0;

        if ($taken > 0 && $group->isDirty(['weekday', 'time_slot_id', 'module_id'])) {
            throw ValidationException::withMessages([
                'weekday' => 'Modul, hari, dan sesi tidak bisa diganti karena kelas ini sudah berisi siswa.',
            ]);
        }

        if ($group->capacity < max(1, $taken)) {
            throw ValidationException::withMessages([
                'capacity' => $taken > 0 ? "Kapasitas tidak boleh kurang dari $taken, jumlah kursi yang sudah terisi." : 'Kapasitas paling sedikit 1.',
            ]);
        }
    }

    private function guardInstructor(ClassGroup $group): void
    {
        if ($group->instructor_id !== null && $group->isDirty('instructor_id')
            && ! User::whereKey($group->instructor_id)->where('role', UserRole::Instructor)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['instructor_id' => 'Pilih akun instruktur yang aktif.']);
        }
    }

    private function guardClash(ClassGroup $group): void
    {
        $sameTime = ClassGroup::with(['module', 'timeSlot', 'room', 'instructor'])
            ->where($group->only(['semester_id', 'weekday', 'time_slot_id']))
            ->when($group->exists, fn ($q) => $q->whereKeyNot($group->id))
            ->get();

        if ($clash = $sameTime->firstWhere('room_id', (int) $group->room_id)) {
            throw ValidationException::withMessages([
                'room_id' => "{$clash->room->name} sudah dipakai {$clash->module->name} pada {$clash->sessionLabel()}. Pilih ruang atau sesi lain.",
            ]);
        }

        if ($group->instructor_id !== null && $clash = $sameTime->firstWhere('instructor_id', (int) $group->instructor_id)) {
            throw ValidationException::withMessages([
                'instructor_id' => "{$clash->instructor->name} sudah mengajar {$clash->module->name} pada {$clash->sessionLabel()}. Pilih instruktur atau sesi lain.",
            ]);
        }
    }
}
