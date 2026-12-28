<?php

namespace App\Filament\Resources\Students;

use App\Enums\UserRole;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Filament\Resources\Students\Schemas\StudentInfolist;
use App\Filament\Resources\Students\Tables\StudentsTable;
use App\Models\Student;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/** Menu Siswa: daftar dan rincian siswa resmi (PB-13). Isi data diubah lewat data pendaftarannya. */
class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static ?string $slug = 'siswa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'siswa';

    protected static ?string $pluralModelLabel = 'Siswa';

    protected static ?string $navigationLabel = 'Siswa';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?int $navigationSort = 2;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    public static function infolist(Schema $schema): Schema
    {
        return StudentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentsTable::configure($table);
    }

    /** Instruktur hanya mendapat siswa di kelasnya, juga lewat alamat langsung dan pencarian. */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->when($user?->hasRole(UserRole::Instructor), fn (Builder $query) => $query->taughtBy($user))
            ->with(['lead.classChoice.classGroup' => ['module', 'timeSlot', 'room', 'instructor', 'semester.holidays']]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'lead.child_name'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return "{$record->lead->child_name} · {$record->number}";
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'view' => ViewStudent::route('/{record}'),
        ];
    }
}
