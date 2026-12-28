<?php

namespace App\Enums;

/** Status pilihan jadwal kelas. Menunggu dan Dikonfirmasi memakai kursi. */
enum ChoiceStatus: string
{
    case Pending = 'menunggu';
    case Confirmed = 'dikonfirmasi';
    case Rejected = 'ditolak';
    case Waitlisted = 'daftar_tunggu';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu konfirmasi',
            self::Confirmed => 'Dikonfirmasi',
            self::Rejected => 'Ditolak',
            self::Waitlisted => 'Daftar tunggu',
        };
    }

    /** @return list<self> */
    public static function holdingSeat(): array
    {
        return [self::Pending, self::Confirmed];
    }
}
