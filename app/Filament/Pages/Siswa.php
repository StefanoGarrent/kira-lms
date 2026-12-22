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

    public function features(): array
    {
        return [
            'Data siswa resmi',
            'Nomor induk',
            'Pembagian kelas',
        ];
    }

    public function sprint(): string
    {
        return 'Sprint 4';
    }
}
