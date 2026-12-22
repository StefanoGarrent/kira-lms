<?php

namespace App\Models;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Calon siswa (CRM). */
class Lead extends Model
{
    /** @use HasFactory<\Database\Factories\LeadFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'child_name',
        'child_birth_date',
        'child_school',
        'child_grade',
        'child_email',
        'entry_class',
        'parent_name',
        'parent_domicile',
        'parent_whatsapp',
        'parent_email',
        'source',
        'source_note',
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
        return Carbon::parse(config('kira.first_class_date'))->locale('id');
    }

    /**
     * Tahap dari pendaftaran sampai kelas pertama untuk Beranda siswa dan orang tua.
     * "Pembagian kelas" tetap menunggu sampai fitur kelas dibuat (Sprint 3 dan 4).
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
            ['label' => 'Pembagian kelas', 'done' => false, 'note' => 'Menunggu admin'],
            ['label' => 'Kelas pertama', 'done' => false, 'note' => self::firstClassDate()->translatedFormat('j F Y')],
        ];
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
}
