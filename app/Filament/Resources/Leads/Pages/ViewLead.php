<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Actions\LeadActions;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewLead extends ViewRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            LeadActions::approve(),
            LeadActions::reject()->outlined(),
            LeadActions::whatsapp()->outlined(),
            EditAction::make()->color('gray')->outlined(),
            DeleteAction::make()->outlined()->modalDescription('Data bisa dipulihkan lewat filter "Data terhapus".'),
            RestoreAction::make(),
        ];
    }
}
