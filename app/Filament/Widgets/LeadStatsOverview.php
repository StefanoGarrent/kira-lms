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

    /** 1 kolom di HP, 2 di tablet, 4 di laptop (lebar wadah, cek 22 Des 2026). */
    protected function getColumns(): int|array
    {
        return ['default' => 1, '@md' => 2, '@3xl' => 4, '!@md' => 2, '!@lg' => 4];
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
