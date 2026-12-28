<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Models\Lead;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Riwayat tindak lanjut calon siswa. Catatan tidak diubah/dihapus agar riwayat utuh. */
class FollowUpsRelationManager extends RelationManager
{
    protected static string $relationship = 'followUps';

    protected static ?string $title = 'Riwayat tindak lanjut';

    protected static ?string $modelLabel = 'catatan tindak lanjut';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                DateTimePicker::make('contacted_at')
                    ->label('Waktu kontak')
                    ->default(now())
                    ->required(),
                Textarea::make('note')
                    ->label('Catatan')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('note')
            ->defaultSort('contacted_at', 'desc')
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('contacted_at')->label('Waktu kontak')->dateTime('d M Y H:i'),
                TextColumn::make('note')->label('Catatan')->wrap(),
                TextColumn::make('user.name')->label('Dicatat oleh')->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah catatan')
                    ->visible(fn () => auth()->user()->can('decide', Lead::class))
                    ->mutateDataUsing(fn (array $data): array => $data + ['user_id' => auth()->id()]),
            ]);
    }
}
