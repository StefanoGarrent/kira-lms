<?php

namespace App\Filament\Pages;

use App\Actions\SaveTrialSlot;
use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Concerns\AppliesRules;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/** Pengajuan trial, jadwal trial, dan keputusan penempatan (PB-34, PB-09, PB-12). */
class JadwalTrial extends Page
{
    use AppliesRules;

    private const SLOT_FIELDS = ['date', 'time_slot_id', 'room_id', 'instructor_id', 'capacity'];

    protected static ?string $slug = 'jadwal-trial';

    protected static ?string $title = 'Jadwal Trial';

    protected static ?string $navigationLabel = 'Jadwal Trial';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Pendaftaran';

    protected static ?int $navigationSort = 2;

    protected ?string $subheading = 'Pengajuan dari keluarga dan jadwal trial yang tersedia';

    protected string $view = 'filament.pages.jadwal-trial';

    #[Url]
    public string $tab = 'pengajuan';

    public static function canAccess(): bool
    {
        return auth()->check() && Trials::canDecide(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        $count = self::query(TrialStatus::Requested, TrialStatus::Assessed)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pengajuan dan hasil trial yang menunggu keputusan';
    }

    public function mount(): void
    {
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'pengajuan';
        }
    }

    /** @return array<string, array{string, int}> */
    public function tabs(): array
    {
        return [
            'pengajuan' => ['Pengajuan', self::query(TrialStatus::Requested)->count()],
            'jadwal' => ['Jadwal', $this->upcomingSlots()->count()],
            'keputusan' => ['Perlu keputusan', self::query(TrialStatus::Assessed)->count()],
            'selesai' => ['Selesai', self::query(TrialStatus::Done)->count()],
        ];
    }

    private static function query(TrialStatus ...$statuses): Builder
    {
        return Trial::query()->whereIn('status', $statuses)->whereHas('lead');
    }

    public function trials(): Collection
    {
        $status = match ($this->tab) {
            'keputusan' => TrialStatus::Assessed,
            'selesai' => TrialStatus::Done,
            default => TrialStatus::Requested,
        };

        return self::query($status)
            ->when($status === TrialStatus::Done, fn (Builder $q) => $q->latest('placed_at')->limit(100), fn (Builder $q) => $q->oldest('updated_at'))
            ->with(['lead', 'recommendedModule', 'placedModule', 'assessor', 'slot' => fn ($q) => $q->with(['timeSlot', 'room', 'instructor'])->withCount('seatedTrials')])
            ->get();
    }

    private function upcomingSlots(): Builder
    {
        return TrialSlot::query()->whereDate('date', '>=', today());
    }

    public function slots(): Collection
    {
        return $this->upcomingSlots()->with([
            'timeSlot', 'room', 'instructor',
            'trials' => fn ($q) => $q->whereHas('lead')->whereNot('status', TrialStatus::Rejected)->with('lead'),
        ])->withCount('seatedTrials')->get()->sortBy(fn (TrialSlot $slot) => $slot->startsAt())->values();
    }

    protected function getHeaderActions(): array
    {
        return [$this->buatJadwalAction()];
    }

    // --- Keputusan pengajuan -------------------------------------------------------

    public function setujuiAction(): Action
    {
        return Action::make('setujui')
            ->requiresConfirmation()
            ->icon(Heroicon::OutlinedCheckCircle)
            ->modalHeading('Setujui trial ini?')
            ->modalDescription(fn (array $arguments) => ($trial = $this->trial($arguments))->lead?->child_name.': '.$trial->slot?->scheduleLabel())
            ->modalSubmitActionLabel('Ya, setujui')
            ->action(fn (array $arguments) => $this->apply(
                fn () => app(Trials::class)->approve($this->trial($arguments), auth()->user()), 'Trial disetujui',
            ));
    }

    public function jadwalkanAction(): Action
    {
        return Action::make('jadwalkan')
            ->modalHeading('Pilih jadwal trial')
            ->modalDescription(fn (array $arguments) => $this->trial($arguments)->lead?->child_name)
            ->modalSubmitActionLabel('Jadwalkan dan setujui')
            ->schema(fn (array $arguments) => [
                Select::make('trial_slot_id')->label('Jadwal trial')->required()
                    ->options($options = $this->slotOptions($this->trial($arguments)))
                    ->helperText($options === [] ? 'Belum ada jadwal lain yang masih punya tempat. Buat jadwal trial dulu.' : null),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(Trials::class)->schedule($this->trial($arguments), TrialSlot::findOrFail($data['trial_slot_id']), auth()->user()),
                'Trial dijadwalkan', ['trial_slot_id'],
            ));
    }

    public function tolakAction(): Action
    {
        return Action::make('tolak')
            ->color('danger')
            ->modalHeading('Tolak pengajuan trial')
            ->modalDescription('Setelah ditolak, anak langsung bisa memilih jadwal semester.')
            ->modalSubmitActionLabel('Tolak pengajuan')
            ->schema([Textarea::make('reason')->label('Alasan (terlihat oleh orang tua)')->required()->maxLength(500)->rows(3)])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(Trials::class)->reject($this->trial($arguments), $data['reason'], auth()->user()), 'Pengajuan ditolak', ['reason'],
            ));
    }

    public function tetapkanAction(): Action
    {
        return Action::make('tetapkan')
            ->modalHeading('Tetapkan modul dan terbitkan rapor')
            ->modalDescription(fn (array $arguments) => $this->trial($arguments)->lead?->child_name.'. Setelah ini orang tua bisa mengunduh rapor trial dan memilih jadwal kelas.')
            ->modalSubmitActionLabel('Tetapkan dan terbitkan')
            ->fillForm(fn (array $arguments) => ['placement_class' => $this->trial($arguments)->recommendedModule?->code])
            ->schema([
                Select::make('placement_class')->label('Modul yang ditetapkan')->required()
                    ->options(collect(EntryClass::options())->except(EntryClass::Undecided->value)->all()),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(Trials::class)->place($this->trial($arguments), EntryClass::from($data['placement_class']), auth()->user()),
                'Modul ditetapkan dan rapor terbit',
            ));
    }

    private function trial(array $arguments): Trial
    {
        return Trial::with(['lead', 'slot.timeSlot', 'recommendedModule'])->findOrFail($arguments['trial'] ?? null);
    }

    /** @return array<int, string> Jadwal mendatang yang masih punya tempat, selain jadwal anak itu sekarang. */
    private function slotOptions(Trial $trial): array
    {
        return $this->upcomingSlots()->with(['timeSlot', 'room'])->withCount('seatedTrials')
            ->when($trial->trial_slot_id, fn (Builder $q, $id) => $q->whereKeyNot($id))
            ->get()->sortBy(fn (TrialSlot $slot) => $slot->startsAt())
            ->filter(fn (TrialSlot $slot) => $slot->seatsLeft() > 0 && $slot->startsAt()->isFuture())
            ->mapWithKeys(fn (TrialSlot $slot) => [$slot->id => "{$slot->scheduleLabel()} · {$slot->room->name} · sisa {$slot->seatsLeft()} tempat"])->all();
    }

    // --- Jadwal trial ----------------------------------------------------------------

    public function buatJadwalAction(): Action
    {
        return Action::make('buatJadwal')
            ->label('Buat jadwal trial')
            ->icon(Heroicon::Plus)
            ->modalHeading('Buat jadwal trial')
            ->modalSubmitActionLabel('Simpan jadwal')
            ->fillForm(['capacity' => 10, 'is_open' => true])
            ->schema(fn () => $this->slotFields())
            ->action(fn (array $data) => $this->apply(
                fn () => app(SaveTrialSlot::class)->handle($data), 'Jadwal trial disimpan', self::SLOT_FIELDS,
            ));
    }

    public function ubahJadwalAction(): Action
    {
        return Action::make('ubahJadwal')
            ->modalHeading(fn (array $arguments) => $this->slot($arguments)->scheduleLabel())
            ->modalDescription(fn (array $arguments) => $this->slot($arguments)->seatsTaken() > 0
                ? 'Tanggal dan sesi tidak bisa diganti karena jadwal ini sudah berisi anak.' : null)
            ->modalSubmitActionLabel('Simpan jadwal')
            ->fillForm(fn (array $arguments) => [
                ...($slot = $this->slot($arguments))->only([...self::SLOT_FIELDS, 'is_open']), 'date' => $slot->date->toDateString(),
            ])
            ->schema(fn (array $arguments) => $this->slotFields($this->slot($arguments)))
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(SaveTrialSlot::class)->handle($data, $this->slot($arguments)), 'Jadwal trial disimpan', self::SLOT_FIELDS,
            ));
    }

    public function hapusJadwalAction(): Action
    {
        return Action::make('hapusJadwal')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Hapus jadwal trial ini?')
            ->modalDescription('Jadwal yang dihapus tidak bisa dipulihkan.')
            ->modalSubmitActionLabel('Ya, hapus')
            ->action(fn (array $arguments) => $this->apply(
                fn () => app(SaveTrialSlot::class)->delete($this->slot($arguments)), 'Jadwal trial dihapus',
            ));
    }

    private function slot(array $arguments): TrialSlot
    {
        return TrialSlot::with('timeSlot')->findOrFail($arguments['slot'] ?? null);
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    private function slotFields(?TrialSlot $slot = null): array
    {
        $fixed = $slot !== null && $slot->seatsTaken() > 0;
        $teachers = User::where('role', UserRole::Instructor)->where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return [
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                DatePicker::make('date')->label('Tanggal')->required()->disabled($fixed),
                Select::make('time_slot_id')->label('Sesi')->required()->disabled($fixed)
                    ->options(TimeSlot::orderBy('starts_at')->get()->mapWithKeys(fn (TimeSlot $s) => [$s->id => "{$s->name()} · {$s->label()}"])),
                Select::make('room_id')->label('Ruang')->required()->options(Room::orderBy('id')->pluck('name', 'id')),
                Select::make('instructor_id')->label('Instruktur')->options($teachers)->placeholder('Menyusul')
                    ->helperText($teachers->isEmpty() ? 'Belum ada akun instruktur. Buat di Kelola User.' : 'Boleh dikosongkan dulu.'),
                TextInput::make('capacity')->label('Kapasitas')->integer()->minValue(1)->maxValue(50)->required(),
            ]),
            Toggle::make('is_open')->label('Bisa dipilih orang tua dan siswa'),
        ];
    }
}
