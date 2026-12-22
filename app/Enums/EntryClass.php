<?php

namespace App\Enums;

/** Kelas pintu masuk sesuai kurikulum resmi (minat calon siswa). */
enum EntryClass: string
{
    case FantasyZoo = 'ai_fantasy_zoo';
    case SmartLife = 'ai_smart_life';
    case MagicWorld = 'ai_magic_world';
    case SuperBuilder = 'ai_super_builder';
    case Undecided = 'belum_tahu';

    public function label(): string
    {
        return match ($this) {
            self::FantasyZoo => 'AI Fantasy Zoo (SD 1–3)',
            self::SmartLife => 'AI Smart Life (SD 4–6)',
            self::MagicWorld => 'AI Magic World (SMP)',
            self::SuperBuilder => 'AI Super Builder (SMA)',
            self::Undecided => 'Belum tahu, mohon disarankan',
        };
    }

    /** Judul dan keterangan kartu pilihan di formulir pendaftaran. @return array{string, string} */
    public function cardText(): array
    {
        return match ($this) {
            self::FantasyZoo => ['AI Fantasy Zoo', 'SD 1–3'],
            self::SmartLife => ['AI Smart Life', 'SD 4–6'],
            self::MagicWorld => ['AI Magic World', 'SMP'],
            self::SuperBuilder => ['AI Super Builder', 'SMA'],
            self::Undecided => ['Belum tahu', 'Mohon disarankan'],
        };
    }

    /** Komponen ikon untuk kartu pilihan. */
    public function icon(): string
    {
        return match ($this) {
            self::FantasyZoo => 'icons.paw',
            self::SmartLife => 'heroicon-o-light-bulb',
            self::MagicWorld => 'heroicon-o-sparkles',
            self::SuperBuilder => 'heroicon-o-rocket-launch',
            self::Undecided => 'heroicon-o-question-mark-circle',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
