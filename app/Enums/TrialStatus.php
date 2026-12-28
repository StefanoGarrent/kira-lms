<?php

namespace App\Enums;

enum TrialStatus: string
{
    case Requested = 'diajukan';
    case Scheduled = 'dijadwalkan';
    case Absent = 'tidak_hadir';
    case Assessed = 'dinilai';
    case Done = 'selesai';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Menunggu persetujuan',
            self::Scheduled => 'Dijadwalkan',
            self::Absent => 'Tidak hadir',
            self::Assessed => 'Menunggu keputusan',
            self::Done => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    /** Status yang memakai tempat di jadwal trial. @return list<self> */
    public static function holdingSeat(): array
    {
        return [self::Requested, self::Scheduled, self::Assessed, self::Done];
    }
}
