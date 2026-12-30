<?php

namespace App\Filament\Pages;

use App\Actions\SaveClassGroup;
use App\Actions\WeeklyPlan;
use App\Enums\UserRole;
use App\Filament\Pages\Concerns\AppliesRules;
use App\Models\ClassGroup;
use App\Models\Holiday;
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
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use UnitEnum;

/** Kelas & Kurikulum (PB-08): jadwal kelas, rencana topik, modul, serta semester, libur, sesi, dan ruang. */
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
            ? "{$semester->name}, {$semester->meetings} pertemuan per kelas"
            : 'Semester belum disiapkan';
    }

    /** @return array<string, string> */
    public function tabs(): array
    {
        return [
            'jadwal' => 'Jadwal kelas',
            'rencana' => 'Rencana topik',
            'modul' => 'Modul & topik',
            ...($this->canManage() ? ['semester' => 'Semester & libur'] : []),
        ];
    }

    public function canManage(): bool
    {
        return auth()->user()->can('create', ClassGroup::class);
    }

    #[Computed]
    public function semester(): ?Semester
    {
        return Semester::current();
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
            ->where('semester_id', $this->semester?->id)->get()
            ->each(fn (ClassGroup $group) => $group->setRelation('semester', $this->semester))
            ->sortBy([['weekday', 'asc'], ['room_id', 'asc'], ['timeSlot.number', 'asc']])->values();
    }

    /** Hari yang tampil di jadwal: yang punya nama kelas, ditambah hari lain bila ada kelasnya. @return Collection<int, Collection<int, ClassGroup>> */
    public function days(): Collection
    {
        $groups = $this->groups->groupBy('weekday');

        return collect(ClassGroup::DAYS)->keys()
            ->filter(fn (int $day) => isset(ClassGroup::DAY_CLASSES[$day]) || $groups->has($day))
            ->mapWithKeys(fn (int $day) => [$day => $groups->get($day, collect())]);
    }

    public function currentModule(): Module
    {
        return $this->modules->firstWhere('code', $this->modul) ?? $this->modules->first();
    }

    protected function getHeaderActions(): array
    {
        return [$this->tambahKelasAction(), $this->tambahLiburAction()];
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
            ->modalHeading(fn (array $arguments) => ($group = $this->group($arguments))->fullName().' · '.$group->module->name)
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
        return ClassGroup::with(['module', 'timeSlot', 'room'])->findOrFail($arguments['group'] ?? null);
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    private function classFields(?ClassGroup $group = null): array
    {
        $fixed = $group !== null && $group->seatsTaken() > 0;
        $teachers = User::where('role', UserRole::Instructor)->where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return [
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                Select::make('module_id')->label('Modul')->required()->disabled($fixed)
                    ->options($this->modules->filter(fn (Module $m) => $m->is_open || $m->id === $group?->module_id)->mapWithKeys(fn (Module $m) => [$m->id => "{$m->name} ({$m->level})"])),
                Select::make('weekday')->label('Hari')->required()->disabled($fixed)->options(collect(ClassGroup::DAYS)->map(fn (string $name, int $day) => ClassGroup::dayLabel($day))),
                Select::make('time_slot_id')->label('Sesi')->required()->disabled($fixed)
                    ->options($this->timeSlots->where('for_trial', false)->mapWithKeys(fn (TimeSlot $s) => [$s->id => "{$s->name()} · {$s->label()}"])),
                Select::make('room_id')->label('Ruang')->required()->options(Room::orderBy('id')->pluck('name', 'id'))
                    ->helperText('Nama kelas mengikuti hari, ruang, dan sesi, misalnya Sora 1 sesi 2.'),
                Select::make('instructor_id')->label('Instruktur')->options($teachers)->placeholder('Menyusul')
                    ->helperText($teachers->isEmpty() ? 'Belum ada akun instruktur. Buat di Kelola User.' : 'Boleh dikosongkan dulu.'),
                TextInput::make('capacity')->label('Kapasitas')->integer()->minValue(1)->maxValue(50)->required(),
            ]),
            Toggle::make('is_open')->label('Bisa dipilih orang tua dan siswa'),
        ];
    }

    // --- Rencana topik --------------------------------------------------------

    public function canEditPlan(): bool
    {
        return $this->semester !== null && app(WeeklyPlan::class)->canEdit(auth()->user(), $this->currentModule(), $this->semester);
    }

    /** Satu kelas per hari untuk modul yang dibuka; semua kelas di hari yang sama bertanggal sama. */
    public function planDays(): Collection
    {
        return $this->groups->where('module_id', $this->currentModule()->id)->unique('weekday')->values();
    }

    /** @return list<array<string, mixed>> Pertemuan berurutan, dengan tanggal tiap hari kelas. */
    public function planRows(): array
    {
        if (! $this->semester) {
            return [];
        }

        $plan = app(WeeklyPlan::class);
        $weeks = $plan->for($this->semester, $this->currentModule());
        $locked = $weeks->mapWithKeys(fn (ModuleWeek $w) => [$w->meeting => $plan->isLocked($w)]);
        $dates = $this->planDays()->mapWithKeys(fn (ClassGroup $group) => [ClassGroup::dayClass($group->weekday) => $group->meetingDates()]);

        return $weeks->map(function (ModuleWeek $week) use ($locked, $weeks, $dates) {
            $days = $dates->map(fn (Collection $all) => $all[$week->meeting - 1]->locale('id'));
            $isLocked = $locked[$week->meeting];

            return [
                'week' => $week,
                'dates' => $days,
                'gap' => $days->isEmpty() ? 0 : (int) $days->min()->startOfWeek()->diffInWeeks($days->max()->startOfWeek()),
                'locked' => $isLocked,
                'state' => $isLocked ? (now()->gte(($days->max() ?? $this->semester->weekStart($week->meeting)->addDays(5))->endOfDay()) ? 'Selesai' : 'Sedang berjalan') : null,
                'up' => ! $isLocked && ($locked[$week->meeting - 1] ?? true) === false,
                'down' => ! $isLocked && $week->meeting < $weeks->count(),
            ];
        })->all();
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
                    ->helperText('Boleh lebih dari satu. Satu topik juga boleh dipakai di dua pertemuan.'),
                TextInput::make('activity')->label('Kegiatan lain')->maxLength(150)->placeholder('Misalnya latihan atau proyek'),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(WeeklyPlan::class)->update($this->week($arguments['week']), $data['topics'] ?? [], $data['activity'] ?? null, auth()->user()),
                'Rencana disimpan', ['topics', 'activity'],
            ));
    }

    /** Tukar dengan pertemuan sebelumnya (-1) atau sesudahnya (1). */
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
        return ModuleWeek::with(['topics', 'module.topics', 'semester'])->findOrFail($id);
    }

    // --- Hari libur ---------------------------------------------------------------

    /** Libur di dalam semester dan di luarnya. @return array{Collection<int, Holiday>, Collection<int, Holiday>} */
    public function holidays(): array
    {
        $last = $this->groups->map(fn (ClassGroup $group) => $group->meetingDates()->last())->max()
            ?? $this->semester->weekStart($this->semester->meetings)->addDays(6);

        return Holiday::orderBy('date')->get()
            ->partition(fn (Holiday $holiday) => $holiday->date->between($this->semester->starts_on, $last))->all();
    }

    /** Kelas yang mundur karena tanggal ini. */
    public function movedBy(Holiday $holiday): string
    {
        $day = $holiday->date->dayOfWeekIso;

        return $this->groups->contains('weekday', $day) ? ClassGroup::dayClass($day) : '';
    }

    /**
     * Kelas yang pertemuan terakhirnya berubah bila tanggal ini menjadi libur (atau batal libur).
     *
     * @param list<string> $dates
     * @return list<string>
     */
    public function holidayEffect(array $dates, bool $cancel = false): array
    {
        $label = fn (CarbonImmutable $day) => $day->locale('id')->translatedFormat('l, j F');

        return $this->groups->unique('weekday')->map(function (ClassGroup $group) use ($dates, $cancel, $label) {
            $before = $group->meetingDates()->last();
            $after = ($cancel ? $group->meetingDates(notOff: $dates) : $group->meetingDates(alsoOff: $dates))->last();

            return $before->equalTo($after) ? null
                : ClassGroup::dayClass($group->weekday).": pertemuan terakhir pindah dari {$label($before)} ke {$label($after)}.";
        })->filter()->values()->all();
    }

    public function tambahLiburAction(): Action
    {
        return Action::make('tambahLibur')
            ->label('Tambah libur')
            ->icon(Heroicon::Plus)
            ->visible(fn () => $this->canManage() && $this->semester && $this->tab === 'semester')
            ->modalHeading('Tambah hari libur')
            ->modalSubmitActionLabel('Simpan libur')
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    DatePicker::make('from')->label('Tanggal')->required()->live(),
                    DatePicker::make('until')->label('Sampai (boleh kosong)')->live(),
                ]),
                TextInput::make('name')->label('Keterangan')->required()->maxLength(100)->placeholder('Misalnya Kegiatan lembaga'),
                View::make('filament.pages.kelas-kurikulum._dampak-libur')->viewData(fn (Get $get) => ['effect' => $this->previewHoliday($get('from'), $get('until'))]),
            ])
            ->action(fn (array $data) => $this->apply(function () use ($data) {
                Holiday::add(CarbonImmutable::parse($data['from']), filled($data['until'] ?? null) ? CarbonImmutable::parse($data['until']) : null, $data['name']);
            }, 'Hari libur disimpan', ['from', 'until']));
    }

    /** @return ?list<string> null bila tanggalnya belum lengkap atau tidak bisa dipakai. */
    private function previewHoliday(?string $from, ?string $until): ?array
    {
        try {
            return blank($from) ? null
                : $this->holidayEffect(Holiday::range(CarbonImmutable::parse($from), filled($until) ? CarbonImmutable::parse($until) : null));
        } catch (ValidationException) {
            return null;
        }
    }

    public function batalkanLiburAction(): Action
    {
        return Action::make('batalkanLibur')
            ->visible(fn () => $this->canManage())
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Batalkan libur '.Holiday::findOrFail($arguments['holiday'] ?? null)->name.'?')
            ->modalDescription(fn (array $arguments) => ($day = Holiday::findOrFail($arguments['holiday']))->dateLabel().'. '
                .(implode(' ', $this->holidayEffect([$day->date->toDateString()], cancel: true)) ?: 'Tidak ada kelas yang berubah.'))
            ->modalSubmitActionLabel('Ya, batalkan libur')
            ->action(fn (array $arguments) => $this->apply(
                fn () => Holiday::cancel(Holiday::findOrFail($arguments['holiday'])->date), 'Libur dibatalkan',
            ));
    }

    // --- Jenjang -------------------------------------------------------------------

    public function ubahJenjangAction(): Action
    {
        $module = fn (array $arguments) => Module::findOrFail($arguments['module'] ?? null);

        return Action::make('ubahJenjang')
            ->visible(fn () => $this->canManage())
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => ($m = $module($arguments))->is_open ? "Tutup kelas {$m->level}?" : "Buka kelas {$m->level}?")
            ->modalDescription(fn (array $arguments) => $module($arguments)->is_open
                ? 'Pendaftar jenjang ini tetap bisa mendaftar, lalu masuk daftar tunggu.'
                : 'Pendaftar jenjang ini bisa mengajukan trial dan memilih jadwal kelas.')
            ->modalSubmitActionLabel(fn (array $arguments) => $module($arguments)->is_open ? 'Ya, tutup' : 'Ya, buka')
            ->action(fn (array $arguments) => $this->apply(function () use ($module, $arguments) {
                $module($arguments)->toggleOpen();
                unset($this->modules);
            }, 'Jenjang disimpan'));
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
                DatePicker::make('starts_on')->label('Minggu pertama')->required()
                    ->disabled(fn () => $this->semester->hasStarted())
                    ->helperText(fn () => $this->semester->hasStarted() ? 'Semester sudah dimulai, jadi tanggalnya tidak bisa diganti.' : 'Pilih hari Senin. Kelas Selasa sampai Sabtu mulai di minggu yang sama.')
                    ->rule(fn () => fn (string $attribute, $value, $fail) => CarbonImmutable::parse($value)->isMonday() ?: $fail('Minggu pertama harus dimulai hari Senin.')),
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
            ->modalHeading(fn (array $arguments) => 'Jam '.lcfirst(TimeSlot::findOrFail($arguments['slot'] ?? null)->name()))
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
