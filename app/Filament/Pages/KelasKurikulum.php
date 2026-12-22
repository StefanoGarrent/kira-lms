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

    public function description(): string
    {
        return 'Jenjang, 17 modul kurikulum, semester, 4 ruang kelas, dan kelas. Rencana: Sprint 3.';
    }
}
