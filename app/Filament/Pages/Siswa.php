<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Siswa extends ComingSoonPage
{
    protected static ?string $slug = 'siswa';

    protected static ?string $title = 'Siswa';

    protected static ?string $navigationLabel = 'Siswa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 2;

    public function description(): string
    {
        return 'Data siswa resmi, nomor induk, dan pembagian kelas. Rencana: Sprint 4.';
    }
}
