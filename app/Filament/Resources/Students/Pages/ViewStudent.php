<?php

namespace App\Filament\Resources\Students\Pages;

use App\Actions\Students;
use App\Enums\LeadStatus;
use App\Filament\Pages\Concerns\AppliesRules;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Students\StudentResource;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewStudent extends ViewRecord
{
    use AppliesRules;

    protected static string $resource = StudentResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->lead->child_name;
    }

    public function getSubheading(): string
    {
        $student = $this->getRecord();

        return $student->number.' · Siswa sejak '.$student->joined_at->locale('id')->translatedFormat('j F Y');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('whatsapp')
                ->label('Chat WA')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('gray')->outlined()
                ->visible(fn (Student $record) => auth()->user()->can('update', $record))
                ->url(fn (Student $record) => 'https://wa.me/'.$record->lead->parent_whatsapp, shouldOpenInNewTab: true),
            Action::make('ubah')
                ->label('Ubah data')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')->outlined()
                ->visible(fn (Student $record) => auth()->user()->can('update', $record))
                ->url(fn (Student $record) => LeadResource::getUrl('edit', ['record' => $record->lead_id])),
            Action::make('aktifkan')
                ->label('Aktifkan lagi')
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (Student $record) => auth()->user()->can('manage', Student::class) && ! $record->isActive() && $record->lead->status === LeadStatus::Dropped)
                ->requiresConfirmation()
                ->modalHeading('Aktifkan siswa ini lagi?')
                ->modalDescription('Keluarga bisa memilih jadwal kelas lagi. Siswa aktif dengan nomor induk yang sama setelah jadwalnya dikonfirmasi.')
                ->modalSubmitActionLabel('Ya, aktifkan')
                ->action(fn (Student $record) => $this->apply(fn () => app(Students::class)->reopen($record, auth()->user()), 'Pilihan jadwal dibuka lagi')),
            Action::make('berhenti')
                ->label('Tandai berhenti')
                ->icon(Heroicon::OutlinedUserMinus)
                ->color('danger')->outlined()
                ->visible(fn (Student $record) => auth()->user()->can('manage', Student::class) && $record->isActive())
                ->modalHeading('Tandai siswa berhenti')
                ->modalDescription('Kursinya kosong lagi. Nomor induk dan riwayatnya tetap tersimpan.')
                ->modalSubmitActionLabel('Tandai berhenti')
                ->schema([Textarea::make('reason')->label('Alasan')->required()->maxLength(500)->rows(3)])
                ->action(fn (Student $record, array $data) => $this->apply(
                    fn () => app(Students::class)->leave($record, $data['reason'], auth()->user()), 'Siswa ditandai berhenti', ['reason'],
                )),
        ];
    }
}
