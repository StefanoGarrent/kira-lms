<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\UserRole;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Log Aktivitas (PB-07, mockup disetujui 28 Des 2026). */
class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static ?string $slug = 'log-aktivitas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?string $modelLabel = 'catatan';

    protected static ?string $pluralModelLabel = 'Log Aktivitas';

    protected static ?string $navigationLabel = 'Log Aktivitas';

    protected static ?int $navigationSort = 91;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->columns([
                ViewColumn::make('description')->label('Aktivitas')->view('filament.activity-logs.entry')->searchable(),
                TextColumn::make('actor_name')->label('Oleh')->searchable()
                    ->description(fn (ActivityLog $record) => $record->actor_role?->label()),
                TextColumn::make('created_at')->label('Waktu')
                    ->formatStateUsing(fn (ActivityLog $record) => $record->created_at->locale('id')->translatedFormat('j M Y, H.i')),
            ])
            ->filters([
                SelectFilter::make('actor_role')->label('Peran')->options(UserRole::options()),
                SelectFilter::make('period')->label('Periode')
                    ->options(['1' => 'Hari ini', '7' => '7 hari terakhir', '30' => '30 hari terakhir'])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, $days) => $q->where('created_at', '>=', today()->subDays((int) $days - 1)),
                    )),
            ])
            ->emptyStateHeading('Belum ada aktivitas');
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }
}
