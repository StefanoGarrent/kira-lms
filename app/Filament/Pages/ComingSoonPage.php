<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use Filament\Pages\Page;

/**
 * Menu Admin untuk fitur rilis berikutnya (arahan Pak Andi, Sprint Review 1: tampilkan semua menu dulu).
 * Halaman berisi keterangan "Segera hadir" dan rencana sprintnya.
 * Kepala Cabang hanya memegang menu grup Pendaftaran (Sprint Review 2, 21 Des 2026).
 */
abstract class ComingSoonPage extends Page
{
    protected string $view = 'filament.pages.coming-soon';

    public static function canAccess(): bool
    {
        if (auth()->user()?->role === UserRole::BranchHead) {
            return static::getNavigationGroup() === 'Pendaftaran';
        }

        return parent::canAccess();
    }

    /** @return list<string> Fitur yang akan tersedia. */
    abstract public function features(): array;

    /** Rencana sprint pengerjaan, misalnya "Sprint 3". */
    abstract public function sprint(): string;
}
