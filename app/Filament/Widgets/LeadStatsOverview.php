<?php

namespace App\Filament\Widgets;

use App\Enums\LeadStatus;
use App\Models\Lead;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Kartu ringkasan pendaftaran di Beranda dan di atas tabel Calon Siswa. */
class LeadStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['default' => 'full', 'md' => 'full', 'lg' => 'full'];

    /** Hanya untuk yang memegang data calon siswa (Instruktur tidak). */
    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Lead::class) ?? false;
    }

    /** 2 kolom di HP dan tablet, 4 di laptop (lebar wadah, tinjauan tampilan 22 Des 2026). */
    protected function getColumns(): int|array
    {
        return ['default' => 2, '@3xl' => 4, '!@lg' => 4];
    }

    protected function getStats(): array
    {
        $count = fn (LeadStatus $status) => Lead::query()->where('status', $status)->count();

        return [
            Stat::make('Menunggu persetujuan', $count(LeadStatus::New))
                ->icon(Heroicon::OutlinedClock)
                ->color('warning')
                ->extraAttributes(['class' => 'kira-stat kira-stat-warning']),
            Stat::make('Disetujui', $count(LeadStatus::Approved))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('primary')
                ->extraAttributes(['class' => 'kira-stat kira-stat-primary']),
            Stat::make('Ditolak', $count(LeadStatus::Rejected))
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->extraAttributes(['class' => 'kira-stat kira-stat-danger']),
            Stat::make('Pendaftar 7 hari terakhir', Lead::query()->where('created_at', '>=', now()->subDays(7))->count())
                ->icon(Heroicon::OutlinedUserPlus)
                ->extraAttributes(['class' => 'kira-stat']),
        ];
    }
}
