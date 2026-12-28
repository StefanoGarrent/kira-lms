<?php

namespace App\Actions;

use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Semester;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pilihan jadwal: pesan kursi, daftar tunggu, dan keputusan staf.
 * Urutan kunci selalu calon siswa lalu kelas, sehingga kursi terakhir hanya didapat satu keluarga.
 */
class ClassChoices
{
    public const FULL = 'Jadwal ini baru saja penuh. Silakan pilih jadwal lain.';

    public static function canDecide(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::Admin, UserRole::OperationsManager, UserRole::BranchHead);
    }

    public function choose(Lead $lead, ClassGroup $group, User $by): ClassChoice
    {
        return $this->locked($lead, function (Lead $lead, ?ClassChoice $current) use ($group, $by) {
            $module = $this->moduleFor($lead, $current);
            $group = $this->lockGroup($group);

            if (! $module->is_open || ! $group->is_open || $group->module_id !== $module->id || $group->semester_id !== $this->semester()->id) {
                $this->fail('class_group_id', 'Jadwal ini tidak tersedia untuk kelas anak Anda.');
            }
            $this->guardSeat($group, $lead);

            return $this->write($lead, $module, $group, ChoiceStatus::Pending, $by);
        });
    }

    public function joinWaitlist(Lead $lead, User $by): ClassChoice
    {
        return $this->locked($lead, function (Lead $lead, ?ClassChoice $current) use ($by) {
            $module = $this->moduleFor($lead, $current);
            // Jenjang yang belum dibuka selalu lewat daftar tunggu.
            if ($module->is_open) {
                $this->guardAllFull($module);
            }

            $choice = $this->write($lead, $module, null, ChoiceStatus::Waitlisted, $by);
            $lead->update(['status' => LeadStatus::WaitingClass]);

            return $choice;
        });
    }

    private function guardAllFull(Module $module): void
    {
        $open = ClassGroup::where('semester_id', $this->semester()->id)->where('module_id', $module->id)
            ->where('is_open', true)->get();

        if ($open->isEmpty()) {
            $this->fail('class_group_id', 'Jadwal untuk kelas ini sedang disiapkan.');
        }
        if ($open->contains(fn (ClassGroup $group) => $group->seatsLeft() > 0)) {
            $this->fail('class_group_id', 'Masih ada jadwal yang tersedia. Silakan pilih salah satu.');
        }
    }

    public function confirm(ClassChoice $choice, User $by): void
    {
        $this->decide($choice, $by, function (Lead $lead, ClassChoice $current) use ($by) {
            if ($current->status !== ChoiceStatus::Pending) {
                $this->fail('choice', 'Pilihan ini sudah tidak menunggu konfirmasi.');
            }
            $this->guardSeat($this->lockGroup($current->classGroup), $lead);
            $this->enrol($lead, $current, $current->classGroup, $by);
        });
    }

    /** Pindahkan ke jadwal lain dan langsung konfirmasi; juga untuk menempatkan anak dari daftar tunggu. */
    public function move(ClassChoice $choice, ClassGroup $group, User $by): void
    {
        $this->decide($choice, $by, function (Lead $lead, ClassChoice $current) use ($group, $by) {
            if ($current->status === ChoiceStatus::Rejected) {
                $this->fail('choice', 'Pilihan ini sudah ditolak.');
            }
            if ($current->status === ChoiceStatus::Confirmed && $current->semester->hasStarted()) {
                $this->fail('class_group_id', 'Semester sudah dimulai, jadi jadwal siswa tidak bisa diganti.');
            }

            $group = $this->lockGroup($group);
            if ($group->module_id !== $current->module_id || $group->semester_id !== $current->semester_id) {
                $this->fail('class_group_id', 'Pilih jadwal dari modul yang sama.');
            }
            $this->guardSeat($group, $lead);
            $this->enrol($lead, $current, $group, $by);
        });
    }

    public function reject(ClassChoice $choice, string $reason, User $by): void
    {
        $this->decide($choice, $by, function (Lead $lead, ClassChoice $current) use ($reason, $by) {
            if (($reason = trim($reason)) === '') {
                $this->fail('reason', 'Alasan wajib diisi.');
            }
            if ($current->status !== ChoiceStatus::Pending) {
                $this->fail('choice', 'Pilihan ini sudah tidak menunggu konfirmasi.');
            }
            $current->update([
                'status' => ChoiceStatus::Rejected, 'class_group_id' => null, 'reason' => $reason,
                'decided_by' => $by->id, 'decided_at' => now(),
            ]);
        });
    }

    /** Staf menetapkan modul, misalnya untuk minat "Belum tahu". */
    public function setPlacement(Lead $lead, EntryClass $class, User $by): void
    {
        $this->authorize($by);
        $this->locked($lead, function (Lead $lead, ?ClassChoice $current) use ($class) {
            if ($class === EntryClass::Undecided) {
                $this->fail('placement_class', 'Pilih salah satu modul.');
            }
            if ($current && $current->status !== ChoiceStatus::Rejected) {
                $this->fail('placement_class', 'Modul tidak bisa diganti karena anak ini sudah memilih jadwal.');
            }
            $lead->update(['placement_class' => $class]);
        });
        $lead->refresh();
    }

    private function decide(ClassChoice $choice, User $by, Closure $callback): void
    {
        $this->authorize($by);

        DB::transaction(function () use ($choice, $callback) {
            $lead = Lead::whereKey($choice->lead_id)->lockForUpdate()->first();
            $current = ClassChoice::whereKey($choice->id)->lockForUpdate()->first();

            if (! $lead || ! $current) {
                $this->fail('choice', 'Pilihan ini sudah tidak ada. Muat ulang halaman.');
            }
            $callback($lead, $current);
        }, attempts: 3);
    }

    /** @param Closure(Lead, ?ClassChoice): mixed $callback */
    private function locked(Lead $lead, Closure $callback): mixed
    {
        return DB::transaction(function () use ($lead, $callback) {
            $lead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            return $callback($lead, ClassChoice::where('lead_id', $lead->id)
                ->where('semester_id', $this->semester()->id)->lockForUpdate()->first());
        }, attempts: 3);
    }

    private function semester(): Semester
    {
        return Semester::current() ?? $this->fail('class_group_id', 'Semester belum disiapkan.');
    }

    private function moduleFor(Lead $lead, ?ClassChoice $current): Module
    {
        if ($current?->status === ChoiceStatus::Confirmed) {
            $this->fail('class_group_id', 'Jadwal sudah dikonfirmasi, jadi tidak bisa diganti.');
        }
        $waitingForLevel = $lead->status === LeadStatus::Approved && $lead->closedModule() !== null;
        if (! $lead->canChooseClass() && ! $waitingForLevel) {
            $this->fail('class_group_id', 'Jadwal bisa dipilih setelah pendaftaran disetujui dan pilihan trial selesai.');
        }

        return Module::forClass($lead->placement())
            ?? $this->fail('class_group_id', 'Kelas anak ini belum ditetapkan admin.');
    }

    private function lockGroup(ClassGroup $group): ClassGroup
    {
        return ClassGroup::whereKey($group->id)->lockForUpdate()->first()
            ?? $this->fail('class_group_id', 'Jadwal ini sudah tidak ada.');
    }

    private function guardSeat(ClassGroup $group, Lead $lead): void
    {
        // Kursi milik anak itu sendiri tidak dihitung. sharedLock: hitung dari data terbaru, bukan potret awal transaksi.
        if ($group->seatedChoices()->where('lead_id', '!=', $lead->id)->sharedLock()->count() >= $group->capacity) {
            $this->fail('class_group_id', self::FULL);
        }
    }

    private function write(Lead $lead, Module $module, ?ClassGroup $group, ChoiceStatus $status, User $by): ClassChoice
    {
        return ClassChoice::updateOrCreate(
            ['lead_id' => $lead->id, 'semester_id' => $this->semester()->id],
            [
                'module_id' => $module->id, 'class_group_id' => $group?->id, 'status' => $status, 'reason' => null,
                'chosen_by' => $by->id, 'decided_by' => null, 'decided_at' => null,
            ],
        );
    }

    private function enrol(Lead $lead, ClassChoice $choice, ClassGroup $group, User $by): void
    {
        $choice->update([
            'class_group_id' => $group->id, 'status' => ChoiceStatus::Confirmed, 'reason' => null,
            'decided_by' => $by->id, 'decided_at' => now(),
        ]);
        $lead->update(['status' => LeadStatus::Enrolled, 'placement_class' => $choice->module->code]);
        // Konfirmasi jadwal sekaligus menjadikan anak siswa resmi (Stefano, 28 Des 2026).
        app(Students::class)->enrol($choice);
    }

    private function authorize(User $user): void
    {
        if (! self::canDecide($user)) {
            throw new AuthorizationException('Pilihan jadwal hanya bisa diputuskan staf pendaftaran.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
