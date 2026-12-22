<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Laporan extends ComingSoonPage
{
    protected static ?string $slug = 'laporan';

    protected static ?string $title = 'Laporan';

    protected static ?string $navigationLabel = 'Laporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    public function features(): array
    {
        return [
            'Jumlah calon siswa per kanal',
            'Ringkasan untuk manajemen',
        ];
    }

    public function sprint(): string
    {
        return 'Sprint 3';
    }
}
