<?php

namespace App\Filament\Widgets;

use App\Enums\LeadSource;
use App\Models\Lead;
use Filament\Widgets\Widget;

/** Jumlah calon siswa per kanal asal (dari isian formulir pendaftaran). */
class LeadSources extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.lead-sources';

    /** Hanya untuk yang memegang data calon siswa (Instruktur tidak). */
    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Lead::class) ?? false;
    }

    protected function getViewData(): array
    {
        $counts = Lead::query()->selectRaw('source, count(*) as total')->groupBy('source')->pluck('total', 'source');
        $rows = collect(LeadSource::cases())
            ->map(fn (LeadSource $s) => ['label' => $s->label(), 'total' => (int) ($counts[$s->value] ?? 0)])
            ->sortByDesc('total')
            ->values();

        return ['rows' => $rows, 'max' => max(1, $rows->max('total'))];
    }
}
