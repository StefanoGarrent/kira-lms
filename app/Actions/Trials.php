<?php

namespace App\Actions;

use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\TrialAspect;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Trial dari pengajuan, keputusan staf, penilaian instruktur, sampai penempatan.
 * Urutan kunci selalu calon siswa lalu jadwal, sama dengan ClassChoices.
 */
class Trials
{
    public const FULL = 'Jadwal trial ini baru saja penuh. Silakan pilih jadwal lain.';

    /** Memutuskan pengajuan dan penempatan: staf pendaftaran yang sama dengan pilihan jadwal kelas. */
    public static function canDecide(User $user): bool
    {
        return ClassChoices::canDecide($user);
    }

    public static function canAssess(User $user, Trial $trial): bool
    {
        return $user->is_active && ($user->hasRole(UserRole::Admin, UserRole::OperationsManager)
            || ($user->hasRole(UserRole::Instructor) && $trial->slot?->instructor_id === $user->id));
    }

    // --- Keluarga ------------------------------------------------------------------

    public function request(Lead $lead, TrialSlot $slot, User $by): Trial
    {
        return $this->locked($lead, function (Lead $lead, ?Trial $current) use ($slot, $by) {
            $this->guardRequest($lead, $current);
            $slot = $this->lockSlot($slot);
            if (! $slot->is_open) {
                $this->fail('trial_slot_id', 'Jadwal trial ini sudah ditutup.');
            }
            $this->guardSeat($slot, $lead);

            return $this->writeRequest($lead, ['trial_slot_id' => $slot->id], $by);
        });
    }

    /** @param array<int, int|string> $days Hari yang bisa, 1 (Senin) sampai 7 (Minggu). */
    public function requestOtherDays(Lead $lead, array $days, ?string $note, User $by): Trial
    {
        $days = collect($days)->map(fn ($day) => (int) $day)->unique()->sort()->values();
        if ($days->isEmpty() || $days->diff(array_keys(TrialSlot::DAYS))->isNotEmpty()) {
            $this->fail('preferred_days', 'Pilih paling sedikit satu hari.');
        }

        return $this->locked($lead, function (Lead $lead, ?Trial $current) use ($days, $note, $by) {
            $this->guardRequest($lead, $current);

            return $this->writeRequest($lead, ['preferred_days' => $days->all(), 'note' => trim((string) $note) ?: null], $by);
        });
    }

    public function cancel(Lead $lead, User $by): void
    {
        $this->locked($lead, function (Lead $lead, ?Trial $current) {
            if ($current?->status !== TrialStatus::Requested) {
                $this->fail('trial', 'Trial ini sudah tidak bisa dibatalkan. Silakan hubungi admin.');
            }
            $current->delete();
        });
    }

    /** Lanjut tanpa trial; pengajuan yang masih menunggu ikut dibatalkan. */
    public function skip(Lead $lead, User $by): void
    {
        $this->locked($lead, function (Lead $lead, ?Trial $current) {
            if ($current?->status === TrialStatus::Requested) {
                $current->delete();
            }
            $lead->skipTrial();
        });
    }

    // --- Staf pendaftaran -------------------------------------------------------------

    public function approve(Trial $trial, User $by): void
    {
        $this->decide($trial, $by, function (Lead $lead, Trial $current) use ($by) {
            if ($current->status !== TrialStatus::Requested) {
                $this->fail('trial', 'Pengajuan ini sudah tidak menunggu persetujuan.');
            }
            if (! $current->slot) {
                $this->fail('trial', 'Pilihkan jadwal trial dulu untuk anak ini.');
            }
            $this->placeInSlot($lead, $current, $current->slot, $by);
        });
    }

    /** Pilihkan atau pindahkan jadwal trial, lalu langsung disetujui. */
    public function schedule(Trial $trial, TrialSlot $slot, User $by): void
    {
        $this->decide($trial, $by, function (Lead $lead, Trial $current) use ($slot, $by) {
            if (! in_array($current->status, [TrialStatus::Requested, TrialStatus::Scheduled, TrialStatus::Absent], true)) {
                $this->fail('trial_slot_id', 'Jadwal trial ini sudah tidak bisa diganti.');
            }
            $this->placeInSlot($lead, $current, $slot, $by);
        });
    }

    public function reject(Trial $trial, string $reason, User $by): void
    {
        $this->decide($trial, $by, function (Lead $lead, Trial $current) use ($reason, $by) {
            if (($reason = trim($reason)) === '') {
                $this->fail('reason', 'Alasan wajib diisi.');
            }
            if ($current->status !== TrialStatus::Requested) {
                $this->fail('trial', 'Pengajuan ini sudah tidak menunggu persetujuan.');
            }
            $current->update([
                'status' => TrialStatus::Rejected, 'trial_slot_id' => null, 'reason' => $reason,
                'decided_by' => $by->id, 'decided_at' => now(),
            ]);
            // Anak yang ditolak langsung bisa memilih jadwal semester.
            $lead->skipTrial();
        });
    }

    public function place(Trial $trial, EntryClass $class, User $by): void
    {
        $this->decide($trial, $by, function (Lead $lead, Trial $current) use ($class, $by) {
            if ($current->status !== TrialStatus::Assessed) {
                $this->fail('trial', 'Trial ini belum dinilai atau sudah diputuskan.');
            }
            $module = Module::forClass($class) ?? $this->fail('placed_module', 'Pilih salah satu modul.');

            $current->update([
                'status' => TrialStatus::Done, 'placed_module_id' => $module->id, 'placed_by' => $by->id, 'placed_at' => now(),
                'report_number' => $this->nextReportNumber(),
            ]);
            $lead->update(['status' => LeadStatus::TrialDone, 'placement_class' => $class]);
        });
    }

    // --- Instruktur ---------------------------------------------------------------------

    /** @param array<string, mixed> $data */
    public function saveDraft(Trial $trial, array $data, User $by): void
    {
        $this->assess($trial, $by, fn (Lead $lead, Trial $current) => $current->update($this->validated($data, 'nullable')));
    }

    /** @param array<string, mixed> $data */
    public function submit(Trial $trial, array $data, User $by): void
    {
        $this->assess($trial, $by, fn (Lead $lead, Trial $current) => $current->update([
            ...$this->validated($data, 'required'),
            'status' => TrialStatus::Assessed, 'assessed_by' => $by->id, 'assessed_at' => now(),
        ]));
    }

    public function markAbsent(Trial $trial, User $by): void
    {
        $this->assess($trial, $by, function (Lead $lead, Trial $current) {
            $current->update(['status' => TrialStatus::Absent]);
            $lead->update(['status' => LeadStatus::Approved]);
        });
    }

    // --- Bantuan ------------------------------------------------------------------------

    private function decide(Trial $trial, User $by, Closure $callback): void
    {
        if (! self::canDecide($by)) {
            throw new AuthorizationException('Trial hanya bisa diputuskan staf pendaftaran.');
        }
        $this->lockedTrial($trial, $callback);
    }

    private function assess(Trial $trial, User $by, Closure $callback): void
    {
        $this->lockedTrial($trial, function (Lead $lead, Trial $current) use ($by, $callback) {
            if (! self::canAssess($by, $current)) {
                throw new AuthorizationException('Trial ini dinilai oleh instruktur pada jadwalnya.');
            }
            if ($current->status !== TrialStatus::Scheduled) {
                $this->fail('trial', 'Penilaian ini sudah tidak bisa diubah.');
            }
            if ($current->slot->startsAt()->isFuture()) {
                $this->fail('trial', 'Penilaian dibuka setelah trial dimulai.');
            }
            $callback($lead, $current);
        });
    }

    /** @param Closure(Lead, Trial): mixed $callback */
    private function lockedTrial(Trial $trial, Closure $callback): void
    {
        DB::transaction(function () use ($trial, $callback) {
            $lead = Lead::whereKey($trial->lead_id)->lockForUpdate()->first();
            $current = Trial::whereKey($trial->id)->lockForUpdate()->first();

            if (! $lead || ! $current) {
                $this->fail('trial', 'Pengajuan ini sudah tidak ada. Muat ulang halaman.');
            }
            $callback($lead, $current);
        }, attempts: 3);
    }

    /** @param Closure(Lead, ?Trial): mixed $callback */
    private function locked(Lead $lead, Closure $callback): mixed
    {
        return DB::transaction(function () use ($lead, $callback) {
            $lead = Lead::whereKey($lead->id)->lockForUpdate()->firstOrFail();

            return $callback($lead, Trial::where('lead_id', $lead->id)->lockForUpdate()->first());
        }, attempts: 3);
    }

    private function guardRequest(Lead $lead, ?Trial $current): void
    {
        if ($closed = $lead->closedModule()) {
            $this->fail('trial_slot_id', "Kelas {$closed->level} belum dibuka, jadi trialnya belum tersedia.");
        }

        $open = $current === null || in_array($current->status, [TrialStatus::Requested, TrialStatus::Absent], true);
        $choosing = $lead->classChoice()->where('status', '!=', ChoiceStatus::Rejected)->exists();

        if ($lead->status !== LeadStatus::Approved || ! $open || $choosing) {
            $this->fail('trial_slot_id', 'Trial tidak bisa diajukan untuk anak ini. Silakan hubungi admin.');
        }
    }

    private function lockSlot(TrialSlot $slot): TrialSlot
    {
        $locked = TrialSlot::whereKey($slot->id)->lockForUpdate()->first() ?? $this->fail('trial_slot_id', 'Jadwal trial ini sudah tidak ada.');

        if (now()->gte($locked->startsAt())) {
            $this->fail('trial_slot_id', 'Jadwal trial ini sudah lewat. Pilih jadwal lain.');
        }

        return $locked;
    }

    private function guardSeat(TrialSlot $slot, Lead $lead): void
    {
        // sharedLock: hitung dari data terbaru, bukan potret awal transaksi (lihat ClassChoices).
        if ($slot->seatedTrials()->where('lead_id', '!=', $lead->id)->sharedLock()->count() >= $slot->capacity) {
            $this->fail('trial_slot_id', self::FULL);
        }
    }

    /** @param array<string, mixed> $values */
    private function writeRequest(Lead $lead, array $values, User $by): Trial
    {
        // Memilih trial membatalkan keputusan "tanpa trial" sebelumnya.
        $lead->forceFill(['trial_skipped_at' => null])->save();

        return Trial::updateOrCreate(['lead_id' => $lead->id], [
            'trial_slot_id' => null, 'preferred_days' => null, 'note' => null, 'reason' => null,
            'decided_by' => null, 'decided_at' => null,
            ...array_fill_keys(array_map(fn (TrialAspect $a) => $a->column(), TrialAspect::cases()), null),
            'progress_note' => null, 'practice_note' => null, 'recommended_module_id' => null,
            ...$values,
            'status' => TrialStatus::Requested, 'requested_by' => $by->id,
        ]);
    }

    private function placeInSlot(Lead $lead, Trial $trial, TrialSlot $slot, User $by): void
    {
        $slot = $this->lockSlot($slot);
        $this->guardSeat($slot, $lead);
        $trial->update([
            'status' => TrialStatus::Scheduled, 'trial_slot_id' => $slot->id, 'reason' => null,
            'decided_by' => $by->id, 'decided_at' => now(),
        ]);
        $lead->forceFill(['status' => LeadStatus::TrialScheduled, 'trial_skipped_at' => null])->save();
    }

    /** @return array<string, mixed> */
    private function validated(array $data, string $presence): array
    {
        $scores = array_map(fn (TrialAspect $aspect) => $aspect->column(), TrialAspect::cases());

        $data = Validator::make($data, [
            ...array_fill_keys($scores, [$presence, 'integer', 'between:1,4']),
            'recommended_module_id' => [$presence, 'integer', 'exists:modules,id'],
            'progress_note' => ['nullable', 'string', 'max:1000'],
            'practice_note' => ['nullable', 'string', 'max:1000'],
        ], [
            ...array_fill_keys(array_map(fn ($score) => "$score.*", $scores), 'Pilih skor 1 sampai 4.'),
            'recommended_module_id.*' => 'Pilih modul yang disarankan.',
        ])->validate();

        return array_map(fn ($value) => is_string($value) ? (trim($value) ?: null) : $value, $data);
    }

    private function nextReportNumber(): string
    {
        $prefix = 'TRIAL-'.now()->year.'-';
        // Kunci baris terakhir; indeks unik dan percobaan ulang menjaga dari nomor ganda.
        $last = Trial::where('report_number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('report_number')->value('report_number');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
