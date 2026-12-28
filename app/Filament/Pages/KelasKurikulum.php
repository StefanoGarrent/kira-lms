<?php

namespace App\Filament\Pages;

use App\Actions\SaveClassGroup;
use App\Actions\WeeklyPlan;
use App\Enums\UserRole;
use App\Filament\Pages\Concerns\AppliesRules;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\ModuleWeek;
use App\Models\Room;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Support\Exceptions\Halt;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use UnitEnum;

/** Kelas & Kurikulum (PB-08): jadwal kelas, rencana mingguan, modul, serta semester, sesi, dan ruang. */
class KelasKurikulum extends Page
{
    use AppliesRules;

    private const CLASS_FIELDS = ['module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity'];

    protected static ?string $slug = 'kelas-kurikulum';

    protected static ?string $title = 'Kelas & Kurikulum';

    protected static ?string $navigationLabel = 'Kelas & Kurikulum';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.kelas-kurikulum';

    #[Url]
    public string $tab = 'jadwal';

    #[Url]
    public string $modul = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', ClassGroup::class) ?? false;
    }

    public function mount(): void
    {
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'jadwal';
        }
        if (! $this->modules->contains('code', $this->modul)) {
            $this->modul = $this->modules->first()->code;
        }
    }

    public function getSubheading(): ?string
    {
        $semester = $this->semester;

        return $semester
            ? 'Semester mulai '.$semester->starts_on->locale('id')->translatedFormat('j F Y').", {$semester->meetings} pertemuan"
            : 'Semester belum disiapkan';
    }

    /** @return array<string, string> */
    public function tabs(): array
    {
        return [
            'jadwal' => 'Jadwal kelas',
            'rencana' => 'Rencana mingguan',
            'modul' => 'Modul & topik',
            ...($this->canManage() ? ['semester' => 'Semester, sesi & ruang'] : []),
        ];
    }

    public function canManage(): bool
    {
        return auth()->user()->can('create', ClassGroup::class);
    }

    #[Computed]
    public function semester(): ?Semester
    {
        return Semester::current()?->load('holidays');
    }

    #[Computed]
    public function modules(): Collection
    {
        return Module::with('topics')->orderBy('position')->get();
    }

    #[Computed]
    public function timeSlots(): Collection
    {
        return TimeSlot::orderBy('number')->get();
    }

    #[Computed]
    public function groups(): Collection
    {
        return ClassGroup::with(['module', 'timeSlot', 'room', 'instructor'])->withCount('seatedChoices')
            ->where('semester_id', $this->semester?->id)->get()->sortBy('room.name');
    }

    public function currentModule(): Module
    {
        return $this->modules->firstWhere('code', $this->modul) ?? $this->modules->first();
    }

    protected function getHeaderActions(): array
    {
        return [$this->tambahKelasAction(), $this->tandaiLiburAction()];
    }

    // --- Kelas -----------------------------------------------------------------

    public function tambahKelasAction(): Action
    {
        return Action::make('tambahKelas')
            ->label('Tambah kelas')
            ->icon(Heroicon::Plus)
            ->visible(fn () => $this->canManage() && $this->semester && $this->tab === 'jadwal')
            ->modalHeading('Tambah kelas')
            ->modalSubmitActionLabel('Simpan kelas')
            ->fillForm(['capacity' => 10, 'is_open' => true])
            ->schema(fn () => $this->classFields())
            ->action(fn (array $data) => $this->apply(
                fn () => app(SaveClassGroup::class)->handle($data), 'Kelas disimpan', self::CLASS_FIELDS,
            ));
    }

    public function ubahKelasAction(): Action
    {
        return Action::make('ubahKelas')
            ->visible(fn () => $this->canManage())
            ->modalHeading(fn (array $arguments) => ($group = $this->group($arguments))->module->name.' · '.$group->sessionLabel())
            ->modalDescription(fn (array $arguments) => $this->group($arguments)->seatsTaken() > 0
                ? 'Modul, hari, dan sesi tidak bisa diganti karena kelas ini sudah berisi siswa.' : null)
            ->modalSubmitActionLabel('Simpan kelas')
            ->fillForm(fn (array $arguments) => $this->group($arguments)->only([...self::CLASS_FIELDS, 'is_open']))
            ->schema(fn (array $arguments) => $this->classFields($this->group($arguments)))
            ->extraModalFooterActions(fn (array $arguments) => [
                Action::make('hapus')->label('Hapus kelas')->color('danger')->outlined()
                    ->visible($this->group($arguments)->seatsTaken() === 0)
                    ->action(fn () => $this->replaceMountedAction('hapusKelas', $arguments)),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(SaveClassGroup::class)->handle($data, $this->group($arguments)), 'Kelas disimpan', self::CLASS_FIELDS,
            ));
    }

    public function hapusKelasAction(): Action
    {
        return Action::make('hapusKelas')
            ->visible(fn () => $this->canManage())
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Hapus kelas ini?')
            ->modalDescription('Kelas yang dihapus tidak bisa dipulihkan.')
            ->modalSubmitActionLabel('Ya, hapus')
            ->action(fn (array $arguments) => $this->apply(
                fn () => app(SaveClassGroup::class)->delete($this->group($arguments)), 'Kelas dihapus',
            ));
    }

    private function group(array $arguments): ClassGroup
    {
        return ClassGroup::with(['module', 'timeSlot'])->findOrFail($arguments['group'] ?? null);
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    private function classFields(?ClassGroup $group = null): array
    {
        $fixed = $group !== null && $group->seatsTaken() > 0;
        $teachers = User::where('role', UserRole::Instructor)->where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return [
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                Select::make('module_id')->label('Modul')->required()->disabled($fixed)
                    ->options($this->modules->mapWithKeys(fn (Module $m) => [$m->id => "{$m->name} ({$m->level})"])),
                Select::make('weekday')->label('Hari')->required()->disabled($fixed)->options(ClassGroup::DAYS),
                Select::make('time_slot_id')->label('Sesi')->required()->disabled($fixed)
                    ->options($this->timeSlots->mapWithKeys(fn (TimeSlot $s) => [$s->id => "Sesi {$s->number} · {$s->label()}"])),
                Select::make('room_id')->label('Ruang')->required()->options(Room::orderBy('name')->pluck('name', 'id')),
                Select::make('instructor_id')->label('Instruktur')->required()->options($teachers)
                    ->helperText($teachers->isEmpty() ? 'Belum ada akun instruktur. Buat dulu di Kelola User.' : null),
                TextInput::make('capacity')->label('Kapasitas')->integer()->minValue(1)->maxValue(50)->required(),
            ]),
            Toggle::make('is_open')->label('Bisa dipilih orang tua dan siswa'),
        ];
    }

    // --- Rencana mingguan --------------------------------------------------------

    public function canEditPlan(): bool
    {
        return $this->semester !== null && app(WeeklyPlan::class)->canEdit(auth()->user(), $this->currentModule(), $this->semester);
    }

    /** @return list<array<string, mixed>> Minggu pertemuan dan minggu libur berurutan menurut tanggal. */
    public function planRows(): array
    {
        if (! $this->semester) {
            return [];
        }

        $plan = app(WeeklyPlan::class);
        $weeks = $plan->for($this->semester, $this->currentModule());
        $locked = $weeks->mapWithKeys(fn (ModuleWeek $w) => [$w->meeting => $plan->isLocked($w)]);

        return $weeks->map(function (ModuleWeek $week) use ($locked, $weeks) {
            $monday = $this->semester->weekStart($week->meeting);
            $isLocked = $locked[$week->meeting];

            return [
                'week' => $week,
                'monday' => $monday,
                'locked' => $isLocked,
                'state' => $isLocked ? (now()->gte($monday->addDays(6)) ? 'Selesai' : 'Sedang berjalan') : null,
                'up' => ! $isLocked && ($locked[$week->meeting - 1] ?? true) === false,
                'down' => ! $isLocked && $week->meeting < $weeks->count(),
            ];
        })->concat($this->semester->holidays
            ->filter(fn ($holiday) => $holiday->week_start->between($this->semester->starts_on, $this->semester->weekStart($this->semester->meetings)))
            ->map(fn ($holiday) => ['holiday' => $holiday, 'monday' => $holiday->week_start, 'locked' => now()->gte($holiday->week_start)]))
            ->sortBy(fn (array $row) => $row['monday']->timestamp)->values()->all();
    }

    public static function weekLabel(CarbonImmutable $monday): string
    {
        return $monday->locale('id')->translatedFormat('j M').' – '.$monday->addDays(5)->locale('id')->translatedFormat('j M');
    }

    public function ubahMingguAction(): Action
    {
        return Action::make('ubahMinggu')
            ->modalHeading(fn (array $arguments) => 'Pertemuan '.$this->week($arguments['week'])->meeting)
            ->modalDescription(fn () => "Berlaku untuk semua kelas {$this->currentModule()->name}.")
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(function (array $arguments) {
                $week = $this->week($arguments['week']);

                return ['topics' => $week->topics->pluck('id')->all(), 'activity' => $week->activity];
            })
            ->schema(fn (array $arguments) => [
                Select::make('topics')->label('Topik')->multiple()
                    ->options($this->week($arguments['week'])->module->topics->mapWithKeys(fn ($t) => [$t->id => "{$t->position}. {$t->title}"]))
                    ->helperText('Boleh lebih dari satu. Satu topik juga boleh dipakai di dua minggu.'),
                TextInput::make('activity')->label('Kegiatan lain')->maxLength(150)->placeholder('Misalnya latihan atau proyek'),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(WeeklyPlan::class)->update($this->week($arguments['week']), $data['topics'] ?? [], $data['activity'] ?? null, auth()->user()),
                'Rencana disimpan', ['topics', 'activity'],
            ));
    }

    /** Tukar dengan minggu sebelumnya (-1) atau sesudahnya (1). */
    public function geserMinggu(int $weekId, int $direction): void
    {
        $week = $this->week($weekId);
        $other = ModuleWeek::where($week->only(['semester_id', 'module_id']))
            ->where('meeting', $week->meeting + ($direction < 0 ? -1 : 1))
            ->where('meeting', '<=', $week->semester->meetings)->first();

        if (! $other) {
            return;
        }

        try {
            $this->apply(fn () => app(WeeklyPlan::class)->swap($week, $other, auth()->user()), 'Urutan ditukar');
        } catch (Halt) {
            // Pesan penolakan sudah tampil sebagai notifikasi.
        }
    }

    private function week(int|string $id): ModuleWeek
    {
        return ModuleWeek::with(['topics', 'module.topics', 'semester.holidays'])->findOrFail($id);
    }

    public function tandaiLiburAction(): Action
    {
        return Action::make('tandaiLibur')
            ->label('Tandai minggu libur')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->outlined()
            ->visible(fn () => $this->canManage() && $this->semester && $this->tab === 'rencana')
            ->modalDescription('Rencana semua kelas, semua modul, bergeser satu minggu.')
            ->modalSubmitActionLabel('Tandai libur')
            ->schema([
                Select::make('week')->label('Minggu')->required()->options(fn () => $this->holidayOptions()),
                TextInput::make('note')->label('Keterangan')->maxLength(100)->placeholder('Misalnya Libur Lebaran'),
            ])
            ->action(fn (array $data) => $this->apply(function () use ($data) {
                $this->semester->addHoliday(CarbonImmutable::parse($data['week']), $data['note'] ?? null);
                unset($this->semester);
            }, 'Minggu libur ditandai', ['week']));
    }

    public function batalkanLiburAction(): Action
    {
        return Action::make('batalkanLibur')
            ->visible(fn () => $this->canManage())
            ->requiresConfirmation()
            ->modalHeading('Batalkan minggu libur?')
            ->modalDescription('Pertemuan sesudahnya maju satu minggu.')
            ->modalSubmitActionLabel('Ya, batalkan libur')
            ->action(fn (array $arguments) => $this->apply(function () use ($arguments) {
                $this->semester->removeHoliday(CarbonImmutable::parse($arguments['week']));
                unset($this->semester);
            }, 'Minggu libur dibatalkan'));
    }

    /** @return array<string, string> Minggu yang belum dimulai dan belum libur. */
    private function holidayOptions(): array
    {
        return collect(range(1, $this->semester->meetings))
            ->map(fn (int $meeting) => $this->semester->weekStart($meeting))
            ->filter(fn (CarbonImmutable $monday) => $monday->isFuture())
            ->mapWithKeys(fn (CarbonImmutable $monday) => [$monday->toDateString() => self::weekLabel($monday)])->all();
    }

    // --- Semester, sesi, dan ruang -------------------------------------------------

    public function ubahSemesterAction(): Action
    {
        return Action::make('ubahSemester')
            ->label('Ubah semester')
            ->outlined()
            ->visible(fn () => $this->canManage() && $this->semester)
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn () => [
                'name' => $this->semester->name, 'starts_on' => $this->semester->starts_on->toDateString(), 'meetings' => $this->semester->meetings,
            ])
            ->schema([
                TextInput::make('name')->label('Nama semester')->required()->maxLength(100),
                DatePicker::make('starts_on')->label('Tanggal mulai')->required()
                    ->disabled(fn () => $this->semester->hasStarted())
                    ->helperText(fn () => $this->semester->hasStarted() ? 'Semester sudah dimulai, jadi tanggalnya tidak bisa diganti.' : 'Pilih hari Senin.')
                    ->rule(fn () => fn (string $attribute, $value, $fail) => CarbonImmutable::parse($value)->isMonday() ?: $fail('Tanggal mulai harus hari Senin.')),
                Select::make('meetings')->label('Jumlah pertemuan')->required()->options([13 => '13 pertemuan', 14 => '14 pertemuan']),
            ])
            ->action(fn (array $data) => $this->apply(function () use ($data) {
                $this->semester->reschedule($data);
                unset($this->semester);
            }, 'Semester disimpan', ['meetings', 'starts_on']));
    }

    public function ubahSesiAction(): Action
    {
        return Action::make('ubahSesi')
            ->visible(fn () => $this->canManage())
            ->modalHeading(fn (array $arguments) => 'Jam sesi '.TimeSlot::findOrFail($arguments['slot'] ?? null)->number)
            ->modalDescription('Jam baru berlaku untuk semua kelas di sesi ini. Beri tahu keluarga yang sudah memilih jadwalnya.')
            ->modalSubmitActionLabel('Simpan jam')
            ->fillForm(fn (array $arguments) => TimeSlot::findOrFail($arguments['slot'])->only(['starts_at', 'ends_at']))
            ->schema([
                Grid::make(2)->schema([
                    TimePicker::make('starts_at')->label('Mulai')->seconds(false)->required(),
                    TimePicker::make('ends_at')->label('Selesai')->seconds(false)->required(),
                ]),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(function () use ($data, $arguments) {
                TimeSlot::findOrFail($arguments['slot'])->reschedule($data['starts_at'], $data['ends_at']);
                unset($this->timeSlots, $this->groups);
            }, 'Jam sesi disimpan', ['starts_at', 'ends_at']));
    }

    public function ubahRuangAction(): Action
    {
        return Action::make('ubahRuang')
            ->visible(fn () => $this->canManage())
            ->modalHeading(fn (array $arguments) => isset($arguments['room']) ? 'Ubah nama ruang' : 'Tambah ruang')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (array $arguments) => ['name' => Room::find($arguments['room'] ?? null)?->name])
            ->schema(fn (array $arguments) => [
                TextInput::make('name')->label('Nama ruang')->required()->maxLength(50)
                    ->unique(Room::class, 'name', ignorable: Room::find($arguments['room'] ?? null)),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => (Room::find($arguments['room'] ?? null) ?? new Room)->fill($data)->save(), 'Ruang disimpan',
            ));
    }

    public function rooms(): Collection
    {
        return Room::orderBy('id')->get();
    }
}
