<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'baru';
    case Approved = 'disetujui';
    case Rejected = 'ditolak';
    case TrialScheduled = 'trial_dijadwalkan';
    case TrialDone = 'selesai_trial';
    case WaitingClass = 'menunggu_kelas';
    case Enrolled = 'terdaftar';
    case Dropped = 'tidak_lanjut';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::TrialScheduled => 'Trial dijadwalkan',
            self::TrialDone => 'Selesai trial',
            self::WaitingClass => 'Menunggu kelas',
            self::Enrolled => 'Terdaftar',
            self::Dropped => 'Tidak lanjut',
        };
    }

    /** Warna label status di panel dan portal. */
    public function color(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Rejected => 'danger',
            self::Dropped => 'gray',
            default => 'primary',
        };
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Enrolled, self::Dropped], true);
    }

    /** Pendaftaran sudah disetujui Admin, sehingga siswa dan orang tua boleh membuat akun. */
    public function allowsAccount(): bool
    {
        return ! in_array($this, [self::New, self::Rejected, self::Dropped], true);
    }

    public function canBeApproved(): bool
    {
        return in_array($this, [self::New, self::Rejected], true);
    }

    public function canBeRejected(): bool
    {
        return in_array($this, [self::New, self::Approved], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
