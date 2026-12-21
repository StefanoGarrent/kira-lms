<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Enums\LeadStatus;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Widgets\LeadStatsOverview;
use App\Models\Lead;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah manual'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [LeadStatsOverview::class];
    }

    /** Filter cepat per keputusan pendaftaran (tampilan panel bergaya KIRA, 21 Des 2026). */
    public function getTabs(): array
    {
        $tab = fn (string $label, ?LeadStatus $status) => Tab::make($label)
            ->badge($status ? Lead::query()->where('status', $status)->count() : null)
            ->modifyQueryUsing(fn (Builder $query) => $status ? $query->where('status', $status) : $query);

        return [
            'semua' => $tab('Semua', null),
            'menunggu' => $tab('Menunggu', LeadStatus::New)->badgeColor('warning'),
            'disetujui' => $tab('Disetujui', LeadStatus::Approved)->badgeColor('primary'),
            'ditolak' => $tab('Ditolak', LeadStatus::Rejected)->badgeColor('danger'),
        ];
    }
}
