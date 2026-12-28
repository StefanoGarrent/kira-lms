<?php

namespace App\Filament\Resources\Students\Pages;

use App\Enums\StudentStatus;
use App\Filament\Resources\Students\StudentResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected ?string $subheading = 'Siswa resmi. Nomor induk dibuat saat jadwal kelas dikonfirmasi.';

    public function getTabs(): array
    {
        $tab = fn (string $label, ?StudentStatus $status) => Tab::make($label)
            ->badge(StudentResource::getEloquentQuery()->when($status, fn (Builder $q) => $q->where('status', $status))->count())
            ->modifyQueryUsing(fn (Builder $query) => $query->when($status, fn (Builder $q) => $q->where('status', $status)));

        return [
            'aktif' => $tab('Aktif', StudentStatus::Active),
            'berhenti' => $tab('Berhenti', StudentStatus::Left)->badgeColor('gray'),
            'semua' => $tab('Semua', null)->badgeColor('gray'),
        ];
    }
}
