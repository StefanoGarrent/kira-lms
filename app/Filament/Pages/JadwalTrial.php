<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class JadwalTrial extends ComingSoonPage
{
    protected static ?string $slug = 'jadwal-trial';

    protected static ?string $title = 'Jadwal Trial';

    protected static ?string $navigationLabel = 'Jadwal Trial';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Pendaftaran';

    protected static ?int $navigationSort = 2;

    public function description(): string
    {
        return 'Pengajuan trial dari akun orang tua, persetujuan Admin, dan slot jadwal trial. Rencana: Sprint 3.';
    }
}
