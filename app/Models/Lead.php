<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Actions\Students;
use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Calon siswa (CRM). */
class Lead extends Model
{
    /** @use HasFactory<\Database\Factories\LeadFactory> */
    use HasFactory, SoftDeletes, LogsActivity;

    protected $fillable = [
        'child_name',
        'child_birth_date',
        'child_school',
        'child_grade',
        'child_email',
        'entry_class',
        'placement_class',
        'parent_name',
        'parent_domicile',
        'parent_whatsapp',
        'parent_email',
        'source',
        'source_note',
        'referral_code',
        'consent_at',
        'status',
        'rejection_reason',
        'student_user_id',
        'parent_user_id',
    ];

    protected $attributes = [
        'status' => 'baru',
    ];

    protected function casts(): array
    {
        return [
            'child_birth_date' => 'date',
            'consent_at' => 'datetime',
            'decided_at' => 'datetime',
            'entry_class' => EntryClass::class,
            'placement_class' => EntryClass::class,
            'trial_skipped_at' => 'datetime',
            'source' => LeadSource::class,
            'status' => LeadStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Lead $lead) {
            // Keterangan kanal hanya berlaku untuk "Kerja sama sekolah" dan "Lainnya".
            if (! $lead->source?->needsNote()) {
                $lead->source_note = null;
            }
            // Kode referral: huruf besar tanpa spasi, supaya "sales 01" dan "SALES01" terhitung sama.
            $lead->referral_code = Str::upper(preg_replace('/\s+/u', '', (string) $lead->referral_code)) ?: null;
            // Email disimpan huruf kecil supaya cek status dan buat akun cocok.
            foreach (['child_email', 'parent_email'] as $field) {
                if (is_string($lead->{$field})) {
                    $lead->{$field} = Str::lower(trim($lead->{$field})) ?: null;
                }
            }
        });

        // Catat siapa yang menghapus; dikosongkan lagi saat dipulihkan.
        static::softDeleted(function (Lead $lead) {
            $lead->forceFill(['deleted_by' => auth()->id()])->saveQuietly();
        });
        static::restored(function (Lead $lead) {
            $lead->forceFill(['deleted_by' => null])->saveQuietly();
            $lead->giveUpSeatIfClassIsFull();
            $lead->giveUpTrialIfSlotIsFull();
            $lead->numberIfConfirmed();
        });

        // Pendaftaran ditolak atau berhenti: pilihan jadwal dan trial yang belum berjalan dilepas.
        static::updated(function (Lead $lead) {
            if ($lead->wasChanged('status') && in_array($lead->status, [LeadStatus::Rejected, LeadStatus::Dropped], true)) {
                $lead->classChoices()->delete();
                // Hasil trial yang sudah dinilai tetap tersimpan sebagai riwayat.
                $lead->trial()->whereIn('status', [TrialStatus::Requested, TrialStatus::Scheduled])->delete();
            }
        });
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(LeadFollowUp::class)->latest('contacted_at');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function studentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_user_id');
    }

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function classChoices(): HasMany
    {
        return $this->hasMany(ClassChoice::class);
    }

    /** Pilihan jadwal pada semester berjalan. */
    public function classChoice(): HasOne
    {
        return $this->hasOne(ClassChoice::class)
            ->whereIn('semester_id', Semester::where('is_active', true)->select('id'));
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function trial(): HasOne
    {
        return $this->hasOne(Trial::class);
    }

    /** Modul anak: ketetapan staf atau hasil trial, lalu minat di formulir; null bila "Belum tahu". */
    public function placement(): ?EntryClass
    {
        $class = $this->placement_class ?? $this->entry_class;

        return $class === EntryClass::Undecided ? null : $class;
    }

    /** Modul anak bila jenjangnya belum dibuka; anak yang sudah punya kelas tidak terpengaruh. */
    public function closedModule(): ?Module
    {
        return $this->confirmedClass() ? null : Module::closedFor($this->placement());
    }

    /** Boleh memilih jadwal: pendaftaran disetujui, dan trial selesai atau memilih tanpa trial. */
    public function canChooseClass(): bool
    {
        return in_array($this->status, [LeadStatus::TrialDone, LeadStatus::WaitingClass], true)
            || ($this->status === LeadStatus::Approved && $this->trial_skipped_at !== null);
    }

    /** Keluarga memilih langsung masuk semester tanpa trial. */
    public function skipTrial(): void
    {
        if ($this->status === LeadStatus::Approved && $this->trial_skipped_at === null) {
            $this->forceFill(['trial_skipped_at' => now()])->save();
        }
    }

    /** Setelah dipulihkan, kursi lama mungkin sudah dipakai anak lain. */
    private function giveUpSeatIfClassIsFull(): void
    {
        DB::transaction(function () {
            $choice = $this->classChoice()->whereIn('status', ChoiceStatus::holdingSeat())->first();
            $group = $choice ? ClassGroup::whereKey($choice->class_group_id)->lockForUpdate()->first() : null;

            if ($group && $group->seatedChoices()->sharedLock()->count() > $group->capacity) {
                $choice->delete();
                if ($this->status === LeadStatus::Enrolled) {
                    $this->update(['status' => LeadStatus::WaitingClass]);
                }
            }
        });
    }

    /** Data lama yang dihapus sebelum nomor induk ada, lalu dipulihkan. */
    private function numberIfConfirmed(): void
    {
        $choice = $this->classChoice()->where('status', ChoiceStatus::Confirmed)->first();

        if ($choice && $this->status === LeadStatus::Enrolled && $this->student()->doesntExist()) {
            app(Students::class)->enrol($choice);
        }
    }

    private function giveUpTrialIfSlotIsFull(): void
    {
        DB::transaction(function () {
            $trial = $this->trial()->whereIn('status', [TrialStatus::Requested, TrialStatus::Scheduled])->first();
            $slot = $trial?->trial_slot_id ? TrialSlot::whereKey($trial->trial_slot_id)->lockForUpdate()->first() : null;

            if ($slot && $slot->seatedTrials()->sharedLock()->count() > $slot->capacity) {
                $trial->delete();
                if ($this->status === LeadStatus::TrialScheduled) {
                    $this->update(['status' => LeadStatus::Approved]);
                }
            }
        });
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNotIn('status', [LeadStatus::Enrolled->value, LeadStatus::Dropped->value]);
    }

    public function approve(User $by): void
    {
        $this->forceFill([
            'status' => LeadStatus::Approved,
            'rejection_reason' => null,
            'decided_at' => now(),
            'decided_by' => $by->id,
        ])->save();
    }

    public function reject(User $by, string $reason): void
    {
        $this->forceFill([
            'status' => LeadStatus::Rejected,
            'rejection_reason' => trim($reason),
            'decided_at' => now(),
            'decided_by' => $by->id,
        ])->save();
    }

    public static function firstClassDate(): Carbon
    {
        $semester = Semester::current();
        $planned = Carbon::parse(config('kira.first_class_date'));

        if (! $semester) {
            return $planned->locale('id');
        }
        if ($semester->classGroups()->exists()) {
            return Carbon::parse($semester->earliest(1))->locale('id');
        }

        // Sebelum ada kelas: tanggal dari kalender lembaga, selama masih di minggu pertama semester.
        return ($planned->isSameWeek($semester->starts_on) ? $planned : Carbon::parse($semester->starts_on))->locale('id');
    }

    /**
     * Tahap dari pendaftaran sampai kelas pertama untuk Beranda siswa dan orang tua.
     *
     * @return list<array{label: string, done: bool, note: string}>
     */
    public function journey(): array
    {
        if (! $this->status->allowsAccount()) {
            return [['label' => 'Pendaftaran disetujui', 'done' => false, 'note' => match ($this->status) {
                LeadStatus::Rejected => 'Ditolak',
                LeadStatus::Dropped => 'Tidak dilanjutkan',
                default => 'Sedang diperiksa admin',
            }]];
        }

        $hasAccount = $this->student_user_id !== null;

        return [
            ['label' => 'Pendaftaran disetujui', 'done' => true, 'note' => 'Sudah selesai'],
            ['label' => 'Akun LMS dibuat', 'done' => $hasAccount, 'note' => $hasAccount ? 'Sudah selesai' : 'Akun siswa belum dibuat'],
            ...$this->trialStep(),
            ['label' => 'Pembagian kelas', 'done' => $this->confirmedClass() !== null, 'note' => $this->classNote()],
            $this->firstClassStep(),
        ];
    }

    /** Tahap trial hanya tampil bila keluarga mengajukannya. @return list<array{label: string, done: bool, note: string}> */
    private function trialStep(): array
    {
        $trial = $this->trial;

        if (! $trial || $trial->status === TrialStatus::Rejected) {
            return [];
        }

        return [['label' => 'Kelas trial', 'done' => $trial->status === TrialStatus::Done, 'note' => match ($trial->status) {
            TrialStatus::Scheduled => $trial->slot->scheduleLabel(),
            TrialStatus::Assessed => 'Hasil sedang disiapkan',
            TrialStatus::Done => 'Sudah selesai',
            default => $trial->status->label(),
        }]];
    }

    /** Boleh mengajukan atau mengganti trial: disetujui, belum disetujui trialnya, dan belum memilih kelas. */
    public function canRequestTrial(): bool
    {
        return $this->status === LeadStatus::Approved && $this->closedModule() === null
            && in_array($this->trial?->status, [null, TrialStatus::Requested, TrialStatus::Absent], true)
            && in_array($this->classChoice?->status, [null, ChoiceStatus::Rejected], true);
    }

    /** Trial yang belum selesai, supaya Beranda mengarah ke halaman trial. */
    public function activeTrial(): ?Trial
    {
        return in_array($this->trial?->status, [TrialStatus::Requested, TrialStatus::Scheduled, TrialStatus::Assessed, TrialStatus::Absent], true)
            && $this->confirmedClass() === null && $this->trial_skipped_at === null ? $this->trial : null;
    }

    /** Tombol utama di Beranda: halaman trial selama trial berjalan, lalu halaman jadwal kelas. @return ?array{label: string, url: string} */
    public function homeStep(): ?array
    {
        return match (true) {
            $this->activeTrial() !== null => ['label' => 'Lihat trial', 'url' => route('trial.show', $this)],
            $this->confirmedClass() !== null => ['label' => 'Lihat jadwal kelas', 'url' => route('child.show', $this)],
            $this->hasClassStep() => ['label' => $this->classStepLabel(), 'url' => route('class-choice.show', $this)],
            default => null,
        };
    }

    public function trialReportUrl(): ?string
    {
        return $this->trial?->status === TrialStatus::Done ? route('trial-report.show', $this->trial) : null;
    }

    /** Kelas yang sudah dikonfirmasi staf pada semester berjalan. */
    public function confirmedClass(): ?ClassGroup
    {
        return $this->classChoice?->status === ChoiceStatus::Confirmed ? $this->classChoice->classGroup : null;
    }

    private function classNote(): string
    {
        return match ($this->classChoice?->status) {
            ChoiceStatus::Confirmed => $this->confirmedClass()->name().', '.$this->confirmedClass()->scheduleLabel(),
            ChoiceStatus::Pending => 'Menunggu konfirmasi admin',
            ChoiceStatus::Waitlisted => 'Daftar tunggu',
            ChoiceStatus::Rejected => 'Pilih jadwal lagi',
            default => match (true) {
                $this->status === LeadStatus::Enrolled => 'Menunggu admin',
                $this->activeTrial() !== null, $this->status === LeadStatus::TrialScheduled => 'Menunggu trial',
                $this->closedModule() !== null => "Kelas {$this->closedModule()->level} belum dibuka",
                ! $this->canChooseClass() => 'Tentukan dulu: ikut trial atau tidak',
                $this->placement() === null => 'Menunggu admin menetapkan modul',
                default => 'Belum memilih jadwal',
            },
        };
    }

    /** @return array{label: string, done: bool, note: string} */
    private function firstClassStep(): array
    {
        $first = $this->confirmedClass()?->meetingAfter($this->classChoice->decided_at);

        return [
            'label' => 'Kelas pertama',
            'done' => $first?->isPast() ?? false,
            'note' => $first ? $first->locale('id')->translatedFormat('l, j F Y') : ($this->closedModule() ? 'Menunggu kelas dibuka' : self::firstClassDate()->translatedFormat('j F Y')),
        ];
    }

    /** Pertemuan berikutnya untuk kartu ringkasan Beranda. */
    public function nextMeeting(): ?CarbonImmutable
    {
        $trial = $this->trial?->status === TrialStatus::Scheduled ? $this->trial->slot->startsAt() : null;

        return ($this->confirmedClass()?->meetingAfter(now()) ?? ($trial?->isFuture() ? $trial : null))?->locale('id');
    }

    /** Tampilkan tombol ke halaman pilih jadwal: setelah disetujui dan bukan sedang menunggu trial. */
    public function hasClassStep(): bool
    {
        return $this->status->allowsAccount() && $this->status !== LeadStatus::TrialScheduled
            && ($this->status !== LeadStatus::Enrolled || $this->classChoice !== null);
    }

    public function classStepLabel(): string
    {
        if ($this->closedModule()) {
            return $this->classChoice?->status === ChoiceStatus::Waitlisted ? 'Lihat daftar tunggu' : 'Masuk daftar tunggu';
        }

        return match ($this->classChoice?->status) {
            ChoiceStatus::Pending, ChoiceStatus::Waitlisted => 'Lihat pilihan jadwal',
            default => 'Pilih jadwal kelas',
        };
    }

    /** Nama depan anak, satu-satunya data pribadi yang tampil di halaman Cek Status. */
    public function childFirstName(): string
    {
        return Str::before(Str::squish($this->child_name), ' ');
    }

    /** Link WhatsApp ke orang tua; bila sudah disetujui, berisi pesan dan link Cek Status. */
    public function whatsappUrl(): string
    {
        $url = 'https://wa.me/'.$this->parent_whatsapp;

        if (! $this->status?->allowsAccount()) {
            return $url;
        }

        $message = "Halo {$this->parent_name}, pendaftaran {$this->childFirstName()} di KIRA Academy sudah disetujui. "
            .'Silakan cek status dan buat akun LMS di '.route('status.show')
            .' dengan email yang diisi di formulir pendaftaran. Terima kasih.';

        return $url.'?text='.urlencode($message);
    }

    public function loggedFields(): array
    {
        return [
            'child_name' => 'Nama anak',
            'child_birth_date' => 'Tanggal lahir',
            'child_school' => 'Sekolah',
            'child_grade' => 'Kelas di sekolah',
            'child_email' => 'Email anak',
            'entry_class' => 'Kelas yang diminati',
            'placement_class' => 'Modul yang ditetapkan',
            'parent_name' => 'Nama orang tua',
            'parent_domicile' => 'Domisili',
            'parent_whatsapp' => 'WhatsApp',
            'parent_email' => 'Email orang tua',
            'source' => 'Kanal',
            'source_note' => 'Keterangan kanal',
            'referral_code' => 'Kode referral',
            'status' => 'Status',
            'rejection_reason' => 'Alasan penolakan',
        ];
    }

    public function activityName(): string
    {
        return 'calon siswa '.$this->child_name;
    }

    public function activitySentence(string $event): ?string
    {
        return match (true) {
            $event === 'created' && ! auth()->check() => 'Pendaftaran baru: '.$this->child_name,
            $event !== 'updated' || ! $this->wasChanged('status') => null,
            $this->status === LeadStatus::Approved && $this->wasChanged('decided_at') => 'Menyetujui pendaftaran '.$this->child_name,
            $this->status === LeadStatus::Rejected => 'Menolak pendaftaran '.$this->child_name,
            default => null,
        };
    }
}
