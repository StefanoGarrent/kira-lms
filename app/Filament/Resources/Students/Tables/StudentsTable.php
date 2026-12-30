<?php

namespace App\Filament\Resources\Students\Tables;

use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Students\StudentResource;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\Semester;
use App\Models\Student;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderBy('year')->orderBy('sequence'))
            ->stackedOnMobile()
            ->recordUrl(fn (Student $record) => StudentResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('number')->label('Nomor induk')->searchable()->weight('medium')->color('primary'),
                TextColumn::make('lead.child_name')->label('Nama')->searchable()->weight('medium'),
                TextColumn::make('module')->label('Modul')
                    ->state(fn (Student $record) => $record->lead->confirmedClass()?->module->name)->placeholder('Tidak ada'),
                TextColumn::make('class')->label('Kelas')
                    ->state(fn (Student $record) => $record->lead->confirmedClass()?->fullName())->placeholder('Tidak ada'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (StudentStatus $state) => $state->label())
                    ->color(fn (StudentStatus $state) => $state->color()),
            ])
            ->filters([
                SelectFilter::make('module')->label('Modul')
                    ->options(fn () => Module::orderBy('position')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $id) => $q->inConfirmedClass(fn (Builder $class) => $class->where('module_id', $id)))),
                SelectFilter::make('class_group')->label('Kelas')
                    ->options(fn () => self::classOptions())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, $id) => $q->inConfirmedClass(fn (Builder $class) => $class->whereKey($id)))),
            ])
            ->emptyStateHeading('Belum ada siswa')
            ->emptyStateDescription('Siswa muncul di sini setelah jadwal kelasnya dikonfirmasi.');
    }

    /** @return array<int, string> */
    private static function classOptions(): array
    {
        $user = auth()->user();

        return ClassGroup::with(['module', 'timeSlot', 'room'])->where('semester_id', Semester::current()?->id)
            ->when($user->hasRole(UserRole::Instructor), fn (Builder $q) => $q->where('instructor_id', $user->id))
            ->orderBy('weekday')->orderBy('room_id')->orderBy('time_slot_id')->get()
            ->mapWithKeys(fn (ClassGroup $group) => [$group->id => "{$group->fullName()} · {$group->module->name}"])->all();
    }
}
