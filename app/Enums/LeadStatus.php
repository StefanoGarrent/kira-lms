<?php

namespace App\Enums;

enum LeadStatus: string
{
    case New = 'baru';
    case TrialScheduled = 'trial_dijadwalkan';
    case TrialDone = 'selesai_trial';
    case WaitingClass = 'menunggu_kelas';
    case Enrolled = 'terdaftar';
    case Dropped = 'tidak_lanjut';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::TrialScheduled => 'Trial dijadwalkan',
            self::TrialDone => 'Selesai trial',
            self::WaitingClass => 'Menunggu kelas',
            self::Enrolled => 'Terdaftar',
            self::Dropped => 'Tidak lanjut',
        };
    }

    public function isActive(): bool
    {
        return ! in_array($this, [self::Enrolled, self::Dropped], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
