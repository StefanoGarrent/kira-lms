<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Support\SourceReport;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use UnitEnum;

/** Laporan calon siswa per kanal (PB-15, mockup disetujui 28 Des 2026). */
class Laporan extends Page
{
    public const PERIODS = ['bulan-ini' => 'Bulan ini', 'bulan-lalu' => 'Bulan lalu', 'semua' => 'Semua', 'tanggal' => 'Pilih tanggal'];

    protected static ?string $slug = 'laporan';

    protected static ?string $title = 'Laporan calon siswa per kanal';

    protected static ?string $navigationLabel = 'Laporan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.laporan';

    #[Url]
    public string $period = 'bulan-ini';

    #[Url]
    public string $from = '';

    #[Url]
    public string $until = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && $user->hasRole(UserRole::Admin, UserRole::OperationsManager, UserRole::Director);
    }

    public function mount(): void
    {
        $this->updatedPeriod();
    }

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, self::PERIODS)) {
            $this->period = 'bulan-ini';
        }
    }

    public function getSubheading(): string
    {
        [$from, $until] = $this->range();
        $label = fn (CarbonImmutable $date) => $date->locale('id')->translatedFormat('j F Y');

        return 'Menurut tanggal pendaftaran, '.match (true) {
            $from && $until => $label($from).' sampai '.$label($until),
            $from !== null => 'sejak '.$label($from),
            $until !== null => 'sampai '.$label($until),
            default => 'semua waktu',
        };
    }

    #[Computed]
    public function report(): SourceReport
    {
        return SourceReport::between(...$this->range());
    }

    public function isReversed(): bool
    {
        [$from, $until] = $this->range();

        return $from !== null && $until !== null && $until->lt($from);
    }

    /** @return array{?CarbonImmutable, ?CarbonImmutable} */
    private function range(): array
    {
        $today = CarbonImmutable::today();

        return match ($this->period) {
            'bulan-lalu' => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()],
            'semua' => [null, null],
            'tanggal' => [self::date($this->from), self::date($this->until)],
            default => [$today->startOfMonth(), $today->endOfMonth()],
        };
    }

    private static function date(string $value): ?CarbonImmutable
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? CarbonImmutable::parse($value) : null;
    }
}
