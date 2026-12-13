<?php

namespace App\Enums;

enum LeadSource: string
{
    case SocialMedia = 'media_sosial';
    case Canvassing = 'canvasing';
    case Flyer = 'flyer';
    case SchoolPartnership = 'kerja_sama_sekolah';
    case Other = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::SocialMedia => 'Iklan / Instagram (media sosial)',
            self::Canvassing => 'Canvasing',
            self::Flyer => 'Flyer',
            self::SchoolPartnership => 'Kerja sama sekolah',
            self::Other => 'Lainnya',
        };
    }

    /** Kanal yang wajib diberi keterangan (nama sekolah / sumber lain). */
    public function needsNote(): bool
    {
        return in_array($this, [self::SchoolPartnership, self::Other], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
