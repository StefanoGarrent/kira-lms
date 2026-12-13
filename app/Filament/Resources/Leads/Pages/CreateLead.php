<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use Filament\Resources\Pages\CreateRecord;

class CreateLead extends CreateRecord
{
    protected static string $resource = LeadResource::class;

    /** Pendaftaran manual oleh staf: persetujuan orang tua dicatat saat disimpan. */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['consent_at' => now()];
    }
}
