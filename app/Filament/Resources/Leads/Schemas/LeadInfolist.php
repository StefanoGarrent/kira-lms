<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class LeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data anak')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->description('Profil anak yang didaftarkan')
                    ->extraAttributes(['class' => 'kira-section'])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('child_name')->label('Nama anak'),
                        TextEntry::make('child_birth_date')
                            ->label('Tanggal lahir')
                            ->date('d M Y')
                            ->helperText(fn ($record) => 'Usia '.$record->child_birth_date->age.' tahun'),
                        TextEntry::make('child_school')->label('Sekolah')->placeholder('-'),
                        TextEntry::make('child_grade')->label('Kelas di sekolah'),
                        TextEntry::make('child_email')->label('Email anak')->placeholder('-'),
                        TextEntry::make('entry_class')
                            ->label('Kelas yang diminati')
                            ->formatStateUsing(fn (EntryClass $state) => $state->label()),
                    ]),
                Section::make('Orang tua / wali')
                    ->icon(Heroicon::OutlinedUsers)
                    ->description('Dihubungi lewat WhatsApp')
                    ->extraAttributes(['class' => 'kira-section kira-section-orange'])
                    ->columns(2)
                    ->schema([
                        TextEntry::make('parent_name')->label('Nama'),
                        TextEntry::make('parent_domicile')->label('Domisili')->placeholder('-'),
                        TextEntry::make('parent_whatsapp')
                            ->label('WhatsApp')
                            ->url(fn ($state) => 'https://wa.me/'.$state, shouldOpenInNewTab: true)
                            ->color('primary'),
                        TextEntry::make('parent_email')->label('Email')->placeholder('-'),
                        TextEntry::make('source')
                            ->label('Kanal')
                            ->formatStateUsing(fn (LeadSource $state) => $state->label()),
                        TextEntry::make('source_note')->label('Keterangan kanal')->placeholder('-'),
                        TextEntry::make('referral_code')->label('Kode referral')->placeholder('-'),
                    ]),
                Section::make('Status')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->description('Keputusan pendaftaran dan akun')
                    ->extraAttributes(['class' => 'kira-section'])
                    ->columnSpanFull()
                    ->columns(4)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (LeadStatus $state) => $state->color())
                            ->formatStateUsing(fn (LeadStatus $state) => $state->label()),
                        TextEntry::make('rejection_reason')
                            ->label('Alasan penolakan')
                            ->visible(fn ($record) => filled($record->rejection_reason))
                            ->columnSpan(2),
                        TextEntry::make('decidedBy.name')
                            ->label('Diputuskan oleh')
                            ->placeholder('-')
                            ->helperText(fn ($record) => $record->decided_at?->locale('id')->translatedFormat('d M Y H:i')),
                        TextEntry::make('studentUser.email')->label('Akun siswa')->placeholder('Belum dibuat'),
                        TextEntry::make('parentUser.email')->label('Akun orang tua')->placeholder('Belum dibuat'),
                        TextEntry::make('created_at')->label('Tgl daftar')->dateTime('d M Y H:i'),
                        TextEntry::make('consent_at')->label('Persetujuan data')->dateTime('d M Y H:i'),
                    ]),
            ]);
    }
}
