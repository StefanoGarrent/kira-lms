<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

/** Dasbor staf (mockup disetujui Stefano, 22 Des 2026): 3 kolom; pendaftar terbaru 2 kolom, asal pendaftar 1 kolom. */
class Dasbor extends Dashboard
{
    protected static ?string $title = 'Dasbor';

    public function getColumns(): int|array
    {
        return ['md' => 3];
    }
}
