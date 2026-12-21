<?php

namespace App\Enums;

/**
 * Peran pengguna. Kode (value) disimpan di kolom users.role dan tidak diubah.
 * Sprint Review 2 (21 Des 2026): Admin tampil sebagai Super Admin, Manajer Operasional menjadi
 * Manajer Akademik & Operasional, dan ada peran baru Kepala Cabang (menu Pendaftaran saja).
 */
enum UserRole: string
{
    case Director = 'direktur';
    case OperationsManager = 'manajer_operasional';
    case Admin = 'admin';
    case BranchHead = 'kepala_cabang';
    case Instructor = 'instruktur';
    case Student = 'siswa';
    case Parent = 'orang_tua';

    public function label(): string
    {
        return match ($this) {
            self::Director => 'Direktur',
            self::OperationsManager => 'Manajer Akademik & Operasional',
            self::Admin => 'Super Admin',
            self::BranchHead => 'Kepala Cabang',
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
        return [self::Admin, self::Director, self::OperationsManager, self::BranchHead, self::Instructor];
    }

    /** @return array<string, string> */
    public static function staffOptions(): array
    {
        return collect(self::staff())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
