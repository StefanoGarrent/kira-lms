<?php

namespace App\Enums;

enum UserRole: string
{
    case Director = 'direktur';
    case OperationsManager = 'manajer_operasional';
    case Admin = 'admin';
    case Instructor = 'instruktur';
    case Student = 'siswa';
    case Parent = 'orang_tua';

    public function label(): string
    {
        return match ($this) {
            self::Director => 'Direktur',
            self::OperationsManager => 'Manajer Operasional',
            self::Admin => 'Admin',
            self::Instructor => 'Instruktur',
            self::Student => 'Siswa',
            self::Parent => 'Orang Tua',
        };
    }

    public function isStaff(): bool
    {
        return in_array($this, self::staff(), true);
    }

    /** @return list<self> */
    public static function staff(): array
    {
        return [self::Director, self::OperationsManager, self::Admin, self::Instructor];
    }

    /** @return array<string, string> */
    public static function staffOptions(): array
    {
        return collect(self::staff())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
