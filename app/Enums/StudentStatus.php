<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'aktif';
    case Left = 'berhenti';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Left => 'Berhenti',
        };
    }

    public function color(): string
    {
        return $this === self::Active ? 'primary' : 'gray';
    }
}
