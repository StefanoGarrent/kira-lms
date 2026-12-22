<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class KelasKurikulum extends ComingSoonPage
{
    protected static ?string $slug = 'kelas-kurikulum';

    protected static ?string $title = 'Kelas & Kurikulum';

    protected static ?string $navigationLabel = 'Kelas & Kurikulum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 1;

    public function features(): array
    {
        return [
            'Jenjang dan 17 modul kurikulum',
            'Semester dan 4 ruang kelas',
            'Daftar kelas',
        ];
    }

    public function sprint(): string
    {
        return 'Sprint 3';
    }
}
