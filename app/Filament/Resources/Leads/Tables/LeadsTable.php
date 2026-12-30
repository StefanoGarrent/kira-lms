<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\PhoneNumber;
use App\Filament\Resources\Leads\Actions\LeadActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // HP: tiap calon siswa tampil sebagai kartu, tidak perlu digeser ke samping (22 Des 2026).
            ->stackedOnMobile()
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => $state->color()),
                TextColumn::make('child_name')
                    ->label('Nama anak')
                    ->description(fn (Lead $record) => $record->entry_class?->label())
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('child_grade')
                    ->label('Kelas di sekolah')
                    ->toggleable(isToggledHiddenByDefault: true),
                // Nomor WhatsApp jadi baris kedua (chat lewat ikon di kanan); kolom cari tetap menerima nomor 08...
                TextColumn::make('parent_name')
                    ->label('Orang tua')
                    ->description(fn (Lead $record) => $record->parent_whatsapp)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->orWhere('parent_name', 'like', "%{$search}%")
                        ->when(
                            PhoneNumber::searchFragment($search),
                            fn (Builder $q, string $fragment) => $q->orWhere('parent_whatsapp', 'like', "%{$fragment}%"),
                        )),
                TextColumn::make('source')
                    ->label('Kanal')
                    ->formatStateUsing(fn (LeadSource $state) => $state->label())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Tgl daftar')
                    ->date('d M Y')
                    // Baris kedua, bukan kolom sendiri, supaya tombol aksi tetap muat di laptop.
                    ->description(fn (Lead $record) => $record->referral_code ? 'Referral '.$record->referral_code : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->orWhere('referral_code', 'like', "%{$search}%"))
                    ->tooltip(fn (Lead $record) => $record->created_at->locale('id')->translatedFormat('d M Y H:i'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(LeadStatus::options()),
                SelectFilter::make('source')
                    ->label('Kanal')
                    ->options(LeadSource::options()),
                Filter::make('created_at')
                    ->label('Tanggal daftar')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
                TrashedFilter::make()->label('Data terhapus'),
            ])
            ->recordActions([
                LeadActions::approve()->button()->size('sm'),
                LeadActions::reject()->button()->outlined()->size('sm'),
                LeadActions::whatsapp()->iconButton(),
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make()->modalDescription('Data bisa dipulihkan lewat filter "Data terhapus".'),
                    RestoreAction::make(),
                ]),
            ]);
    }
}
