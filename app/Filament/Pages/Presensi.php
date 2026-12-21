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

    public function description(): string
    {
        return 'Presensi Hadir/Izin/Sakit/Alpa dan penanda siswa berisiko tertinggal. Rencana: Sprint 5.';
    }
}
