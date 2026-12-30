<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Models\Student;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class StudentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        // Instruktur melihat nama, sekolah, kelas, dan jadwal, tanpa kontak keluarga.
        $family = fn (Student $record) => auth()->user()->can('update', $record);
        $class = fn (Student $record) => $record->lead->confirmedClass();

        return $schema->components([
            Section::make('Kelas semester ini')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->extraAttributes(['class' => 'kira-section'])
                ->columns(2)
                ->schema([
                    TextEntry::make('status')->label('Status')->badge()
                        ->formatStateUsing(fn (Student $record) => $record->status->label())
                        ->color(fn (Student $record) => $record->status->color()),
                    TextEntry::make('modul')->label('Modul')->state(fn (Student $record) => $class($record)?->module->name)->placeholder('Tidak ada'),
                    TextEntry::make('jadwal')->label('Jadwal')->state(fn (Student $record) => $class($record)?->scheduleLabel())->placeholder('Tidak ada'),
                    TextEntry::make('ruang')->label('Ruang')->state(fn (Student $record) => $class($record)?->room->name)->placeholder('Tidak ada'),
                    TextEntry::make('instruktur')->label('Instruktur')->state(fn (Student $record) => $class($record)?->instructorLabel())->placeholder('Tidak ada'),
                    TextEntry::make('berikutnya')->label('Pertemuan berikutnya')
                        ->state(fn (Student $record) => $record->lead->nextMeeting()?->translatedFormat('l, j F Y'))->placeholder('Tidak ada'),
                    TextEntry::make('last_class')->label('Kelas terakhir')->visible(fn (Student $record) => filled($record->last_class)),
                    TextEntry::make('left_reason')->label('Alasan berhenti')->visible(fn (Student $record) => filled($record->left_reason) && $family($record)),
                ]),
            Section::make('Data anak')
                ->icon(Heroicon::OutlinedAcademicCap)
                ->extraAttributes(['class' => 'kira-section'])
                ->columns(2)
                ->schema([
                    TextEntry::make('lead.child_school')->label('Sekolah')->placeholder('Belum diisi'),
                    TextEntry::make('lead.child_grade')->label('Kelas di sekolah'),
                    TextEntry::make('lead.child_birth_date')->label('Tanggal lahir')->date('d M Y')->visible($family),
                    TextEntry::make('lead.child_email')->label('Email anak')->placeholder('Belum diisi')->visible($family),
                    TextEntry::make('lead.studentUser.email')->label('Akun siswa')->placeholder('Belum dibuat')->visible($family),
                    TextEntry::make('rapor')->label('Rapor trial')
                        ->state(fn (Student $record) => $record->lead->trialReportUrl() ? 'Buka PDF' : null)
                        ->url(fn (Student $record) => $record->lead->trialReportUrl(), shouldOpenInNewTab: true)
                        ->color('primary')->placeholder('Tidak ada')->visible($family),
                ]),
            Section::make('Orang tua / wali')
                ->icon(Heroicon::OutlinedUsers)
                ->extraAttributes(['class' => 'kira-section kira-section-orange'])
                ->columns(2)
                ->visible($family)
                ->schema([
                    TextEntry::make('lead.parent_name')->label('Nama'),
                    TextEntry::make('lead.parent_domicile')->label('Domisili')->placeholder('Belum diisi'),
                    TextEntry::make('lead.parent_whatsapp')->label('WhatsApp'),
                    TextEntry::make('lead.parentUser.email')->label('Akun orang tua')->placeholder('Belum dibuat'),
                ]),
            Section::make('Riwayat')
                ->icon(Heroicon::OutlinedClock)
                ->extraAttributes(['class' => 'kira-section'])
                ->visible($family)
                ->schema([View::make('filament.students.history')]),
        ]);
    }
}
