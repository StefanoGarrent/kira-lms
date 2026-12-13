<?php

namespace App\Filament\Resources\Leads\Tables;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tgl daftar')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('child_name')
                    ->label('Nama anak')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('child_grade')
                    ->label('Kelas di sekolah')
                    ->toggleable(),
                TextColumn::make('entry_class')
                    ->label('Minat kelas')
                    ->formatStateUsing(fn (EntryClass $state) => $state->label())
                    ->toggleable(),
                TextColumn::make('parent_name')
                    ->label('Orang tua')
                    ->searchable(),
                TextColumn::make('parent_whatsapp')
                    ->label('WhatsApp')
                    ->url(fn (Lead $record) => 'https://wa.me/'.$record->parent_whatsapp, shouldOpenInNewTab: true)
                    ->color('primary')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $fragment = PhoneNumber::searchFragment($search);

                        return $fragment ? $query->orWhere('parent_whatsapp', 'like', "%{$fragment}%") : $query;
                    }),
                TextColumn::make('source')
                    ->label('Kanal')
                    ->formatStateUsing(fn (LeadSource $state) => $state->label())
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (LeadStatus $state) => $state->label())
                    ->color(fn (LeadStatus $state) => match ($state) {
                        LeadStatus::New => 'warning',
                        LeadStatus::Enrolled => 'success',
                        LeadStatus::Dropped => 'gray',
                        default => 'primary',
                    }),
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
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('Chat WA')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('success')
                    ->url(fn (Lead $record) => 'https://wa.me/'.$record->parent_whatsapp, shouldOpenInNewTab: true),
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
