<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Holiday;
use App\Models\TrialSlot;
use App\Models\User;
use App\Support\ScheduleClash;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Menyimpan dan menghapus jadwal trial. */
class SaveTrialSlot
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, ?TrialSlot $slot = null): TrialSlot
    {
        try {
            return DB::transaction(function () use ($data, $slot) {
                if ($slot) {
                    $slot = TrialSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();
                }
                $candidate = ($slot ?? new TrialSlot)->fill($data)->unsetRelations();

                $this->guardStudents($candidate);
                $this->guardDate($candidate);
                $this->guardInstructor($candidate);
                ScheduleClash::forTrial($candidate);
                $candidate->save();

                return $candidate;
            });
        } catch (UniqueConstraintViolationException $e) {
            ScheduleClash::forTrial(($slot?->fresh() ?? new TrialSlot)->fill($data));

            throw $e;
        }
    }

    public function delete(TrialSlot $slot): void
    {
        DB::transaction(function () use ($slot) {
            $locked = TrialSlot::whereKey($slot->id)->lockForUpdate()->firstOrFail();

            if ($locked->trials()->whereHas('lead')->sharedLock()->exists()) {
                throw ValidationException::withMessages(['trial_slot' => 'Jadwal ini sudah berisi anak, jadi tidak bisa dihapus.']);
            }
            // Tersisa trial milik calon siswa yang sudah dihapus.
            $locked->trials()->delete();
            $locked->delete();
        });
    }

    private function guardStudents(TrialSlot $slot): void
    {
        $taken = $slot->exists ? $slot->seatedTrials()->sharedLock()->count() : 0;

        if ($taken > 0 && $slot->isDirty(['date', 'time_slot_id'])) {
            throw ValidationException::withMessages(['date' => 'Tanggal dan sesi tidak bisa diganti karena jadwal ini sudah berisi anak.']);
        }
        if ($slot->capacity < max(1, $taken)) {
            throw ValidationException::withMessages([
                'capacity' => $taken > 0 ? "Kapasitas tidak boleh kurang dari $taken, jumlah tempat yang sudah terisi." : 'Kapasitas paling sedikit 1.',
            ]);
        }
    }

    private function guardDate(TrialSlot $slot): void
    {
        if (! $slot->isDirty(['date', 'time_slot_id'])) {
            return;
        }
        if ($holiday = Holiday::named()[$slot->date->toDateString()] ?? null) {
            throw ValidationException::withMessages(['date' => "Tanggal ini libur ($holiday)."]);
        }
        if (now()->gte($slot->startsAt())) {
            throw ValidationException::withMessages(['date' => 'Tanggal dan jamnya sudah lewat.']);
        }
    }

    private function guardInstructor(TrialSlot $slot): void
    {
        if ($slot->instructor_id !== null && $slot->isDirty('instructor_id')
            && ! User::whereKey($slot->instructor_id)->where('role', UserRole::Instructor)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['instructor_id' => 'Pilih akun instruktur yang aktif.']);
        }
    }
}
