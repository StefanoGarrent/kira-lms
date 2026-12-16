<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

/**
 * Menu Admin untuk fitur rilis berikutnya (arahan Pak Andi, Sprint Review 1: tampilkan semua menu dulu).
 * Halaman berisi keterangan "Segera hadir" dan rencana sprintnya.
 */
abstract class ComingSoonPage extends Page
{
    protected string $view = 'filament.pages.coming-soon';

    /** Keterangan singkat fitur dan rencana sprintnya. */
    abstract public function description(): string;
}
