<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class PenilaianRapor extends ComingSoonPage
{
    protected static ?string $slug = 'penilaian-rapor';

    protected static ?string $title = 'Penilaian & Rapor';

    protected static ?string $navigationLabel = 'Penilaian & Rapor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 5;

    public function description(): string
    {
        return 'Penilaian lima aspek, persetujuan, dan rapor PDF ber-QR. Rencana: Sprint 9 dan 10.';
    }
}
