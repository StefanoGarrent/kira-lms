<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Presensi extends ComingSoonPage
{
    protected static ?string $slug = 'presensi';

    protected static ?string $title = 'Presensi';

    protected static ?string $navigationLabel = 'Presensi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 3;

    public function features(): array
    {
        return [
            'Catatan Hadir, Izin, Sakit, dan Alpa',
            'Penanda siswa yang berisiko tertinggal',
        ];
    }

    public function sprint(): string
    {
        return 'Sprint 5';
    }
}
