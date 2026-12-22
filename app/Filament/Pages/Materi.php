<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Materi extends ComingSoonPage
{
    protected static ?string $slug = 'materi';

    protected static ?string $title = 'Materi';

    protected static ?string $navigationLabel = 'Materi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 4;

    public function features(): array
    {
        return [
            'Materi untuk tiap pertemuan',
            'Ringan dibuka dari HP',
        ];
    }

    public function sprint(): string
    {
        return 'Sprint 5';
    }
}
