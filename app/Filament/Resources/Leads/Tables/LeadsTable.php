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
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => match ($state) {
                        LeadStatus::New => 'warning',
                        LeadStatus::Approved, LeadStatus::Enrolled => 'primary',
                        LeadStatus::Rejected => 'danger',
                        LeadStatus::Dropped => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('child_name')
                    ->label('Nama anak')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('child_grade')
                    ->label('Kelas di sekolah')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('entry_class')
                    ->label('Minat kelas')
                    ->formatStateUsing(fn (EntryClass $state) => $state->label())
                    ->toggleable(),
                TextColumn::make('parent_name')
                    ->label('Orang tua')
                    ->searchable(),
                TextColumn::make('parent_whatsapp')
                    ->label('WhatsApp')
                    ->url(fn (Lead $record) => $record->whatsappUrl(), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $fragment = PhoneNumber::searchFragment($search);

                        return $fragment ? $query->orWhere('parent_whatsapp', 'like', "%{$fragment}%") : $query;
                    }),
                TextColumn::make('source')
                    ->label('Kanal')
                    ->formatStateUsing(fn (LeadSource $state) => $state->label())
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Tgl daftar')
                    ->dateTime('d M Y H:i')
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
