<?php

namespace App\Actions;

use App\Enums\LeadStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\ClassChoice;
use App\Models\Lead;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Siswa resmi: nomor induk dibuat saat jadwal dikonfirmasi, tidak berubah, dan tidak dipakai ulang (PB-13). */
class Students
{
    public static function canManage(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::Admin, UserRole::OperationsManager);
    }

    /** Dipanggil di dalam transaksi konfirmasi. Siswa yang pernah berhenti memakai nomor lamanya. */
    public function enrol(ClassChoice $choice): Student
    {
        return DB::transaction(function () use ($choice) {
            // Baris semester dikunci supaya dua konfirmasi bersamaan mendapat nomor berurutan.
            $semester = Semester::whereKey($choice->semester_id)->lockForUpdate()->firstOrFail();
            $student = Student::where('lead_id', $choice->lead_id)->lockForUpdate()->first();

            if ($student) {
                $student->update(['status' => StudentStatus::Active, 'left_at' => null, 'left_reason' => null, 'last_class' => null]);

                return $student;
            }

            $year = $semester->starts_on->year;
            $sequence = 1 + (int) Student::where('year', $year)->sharedLock()->max('sequence');

            return Student::create([
                'lead_id' => $choice->lead_id, 'year' => $year, 'sequence' => $sequence,
                'number' => sprintf('KIRA-%d-%04d', $year, $sequence),
                'status' => StudentStatus::Active, 'joined_at' => $choice->decided_at ?? now(),
            ]);
        });
    }

    /** Siswa berhenti: kursi kosong lagi, nomor dan riwayatnya tetap. */
    public function leave(Student $student, string $reason, User $by): void
    {
        $this->locked($student, $by, function (Lead $lead, Student $student) use ($reason) {
            if (($reason = trim($reason)) === '') {
                $this->fail('reason', 'Alasan wajib diisi.');
            }
            if (! $student->isActive()) {
                $this->fail('student', 'Siswa ini sudah ditandai berhenti.');
            }

            $class = $lead->confirmedClass();
            $student->update([
                'status' => StudentStatus::Left, 'left_at' => now(), 'left_reason' => $reason,
                'last_class' => $class ? "{$class->module->name}, {$class->sessionLabel()}" : null,
            ]);
            // Pilihan jadwalnya dilepas oleh Lead saat status menjadi Tidak lanjut.
            $lead->update(['status' => LeadStatus::Dropped]);
        });
    }

    /** Membuka lagi pilihan jadwal; siswa aktif kembali setelah jadwal barunya dikonfirmasi. */
    public function reopen(Student $student, User $by): void
    {
        $this->locked($student, $by, function (Lead $lead, Student $student) {
            if ($student->isActive() || $lead->status !== LeadStatus::Dropped) {
                $this->fail('student', 'Siswa ini sudah bisa memilih jadwal.');
            }
            $lead->update(['status' => LeadStatus::WaitingClass]);
        });
    }

    /** @param Closure(Lead, Student): void $callback */
    private function locked(Student $student, User $by, Closure $callback): void
    {
        if (! self::canManage($by)) {
            throw new AuthorizationException('Data siswa resmi dikelola Super Admin dan Manajer Akademik & Operasional.');
        }

        DB::transaction(function () use ($student, $callback) {
            $lead = Lead::whereKey($student->lead_id)->lockForUpdate()->firstOrFail();
            $callback($lead, Student::whereKey($student->id)->lockForUpdate()->firstOrFail());
        }, attempts: 3);
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
