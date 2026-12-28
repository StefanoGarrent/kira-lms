<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Widgets\Widget;

/** Lima calon siswa terakhir yang mendaftar. */
class LatestLeads extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2];

    protected string $view = 'filament.widgets.latest-leads';

    /** Hanya untuk yang memegang data calon siswa (Instruktur tidak). */
    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Lead::class) ?? false;
    }

    protected function getViewData(): array
    {
        return [
            'leads' => Lead::query()->latest()->limit(5)->get(),
            'allUrl' => LeadResource::getUrl('index'),
        ];
    }
}
