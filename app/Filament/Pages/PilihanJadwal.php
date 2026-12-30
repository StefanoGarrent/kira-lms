<?php

namespace App\Filament\Pages;

use App\Actions\ClassChoices;
use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Filament\Pages\Concerns\AppliesRules;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Semester;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/** Pilihan jadwal kelas dari keluarga: konfirmasi, pindahkan, atau tolak (PB-12). */
class PilihanJadwal extends Page
{
    use AppliesRules;

    protected static ?string $slug = 'pilihan-jadwal';

    protected static ?string $title = 'Pilihan Jadwal';

    protected static ?string $navigationLabel = 'Pilihan Jadwal';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Pendaftaran';

    protected static ?int $navigationSort = 3;

    protected ?string $subheading = 'Jadwal yang dipilih orang tua atau siswa dan menunggu keputusan';

    protected string $view = 'filament.pages.pilihan-jadwal';

    #[Url]
    public string $tab = 'menunggu';

    public static function canAccess(): bool
    {
        return auth()->check() && ClassChoices::canDecide(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        $count = self::choicesQuery(ChoiceStatus::Pending)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pilihan jadwal menunggu konfirmasi';
    }

    public function mount(): void
    {
        if (! array_key_exists($this->tab, $this->tabs())) {
            $this->tab = 'menunggu';
        }
    }

    /** @return array<string, array{string, int}> */
    public function tabs(): array
    {
        return [
            'menunggu' => ['Menunggu', self::choicesQuery(ChoiceStatus::Pending)->count()],
            'dikonfirmasi' => ['Dikonfirmasi', self::choicesQuery(ChoiceStatus::Confirmed)->count()],
            'tunggu' => ['Daftar tunggu', self::choicesQuery(ChoiceStatus::Waitlisted)->count()],
            'belum' => ['Belum memilih', self::undecidedQuery()->count()],
        ];
    }

    private static function choicesQuery(ChoiceStatus $status): Builder
    {
        return ClassChoice::query()->where('status', $status)->where('semester_id', Semester::current()?->id)->whereHas('lead');
    }

    /** Calon siswa disetujui yang belum punya pilihan aktif. */
    private static function undecidedQuery(): Builder
    {
        return Lead::query()
            ->whereIn('status', [LeadStatus::Approved, LeadStatus::TrialScheduled, LeadStatus::TrialDone, LeadStatus::WaitingClass])
            ->whereDoesntHave('classChoice', fn (Builder $q) => $q->where('status', '!=', ChoiceStatus::Rejected));
    }

    public function choices(): Collection
    {
        $status = match ($this->tab) {
            'dikonfirmasi' => ChoiceStatus::Confirmed,
            'tunggu' => ChoiceStatus::Waitlisted,
            default => ChoiceStatus::Pending,
        };

        return self::choicesQuery($status)->oldest('updated_at')->with([
            'lead', 'module', 'semester', 'classGroup' => fn ($q) => $q->with(['timeSlot', 'room', 'instructor'])->withCount('seatedChoices'),
        ])->get();
    }

    public function undecided(): Collection
    {
        return self::undecidedQuery()->with('classChoice')->orderBy('child_name')->get();
    }

    public function missingStep(Lead $lead): string
    {
        return match (true) {
            $lead->placement() === null => 'Modul belum ditetapkan',
            $lead->status !== LeadStatus::TrialScheduled && $lead->closedModule() !== null => "Kelas {$lead->closedModule()->level} belum dibuka",
            $lead->classChoice?->status === ChoiceStatus::Rejected => 'Pilihan sebelumnya ditolak: '.$lead->classChoice->reason,
            $lead->status === LeadStatus::TrialScheduled => 'Menunggu trial',
            ! $lead->canChooseClass() => 'Belum memutuskan trial',
            default => 'Belum memilih jadwal',
        };
    }

    /** @return array<int, string> Kelas lain dari modul yang sama yang masih punya kursi. */
    public function moveOptions(ClassChoice $choice): array
    {
        return ClassGroup::with(['timeSlot', 'room'])->withCount('seatedChoices')
            ->where('semester_id', $choice->semester_id)->where('module_id', $choice->module_id)
            ->when($choice->class_group_id, fn (Builder $q, $id) => $q->whereKeyNot($id))
            ->orderBy('weekday')->orderBy('room_id')->orderBy('time_slot_id')->get()
            ->filter(fn (ClassGroup $group) => $group->seatsLeft() > 0)
            ->mapWithKeys(fn (ClassGroup $group) => [$group->id => "{$group->name()} · {$group->scheduleLabel()} · sisa {$group->seatsLeft()} kursi"])->all();
    }

    public function konfirmasiAction(): Action
    {
        return Action::make('konfirmasi')
            ->requiresConfirmation()
            ->icon(Heroicon::OutlinedCheckCircle)
            ->modalHeading('Konfirmasi jadwal ini?')
            ->modalDescription(function (array $arguments) {
                $choice = ClassChoice::with(['lead', 'classGroup' => ['timeSlot', 'room']])->find($arguments['choice'] ?? null);

                return $choice?->lead && $choice->classGroup
                    ? "{$choice->lead->child_name} akan tercatat di kelas {$choice->classGroup->name()}, {$choice->classGroup->scheduleLabel()}."
                    : null;
            })
            ->modalSubmitActionLabel('Ya, konfirmasi')
            ->action(fn (array $arguments) => $this->apply(
                fn () => app(ClassChoices::class)->confirm($this->choice($arguments), auth()->user()), 'Jadwal dikonfirmasi',
            ));
    }

    public function pindahkanAction(): Action
    {
        return Action::make('pindahkan')
            ->modalHeading('Pindahkan ke jadwal lain')
            ->modalDescription(fn (array $arguments) => ($choice = $this->choice($arguments))->lead?->child_name.' · '.$choice->module->name)
            ->modalSubmitActionLabel('Pindahkan dan konfirmasi')
            ->schema(fn (array $arguments) => [
                Select::make('class_group_id')->label('Jadwal baru')->required()
                    ->options($options = $this->moveOptions($this->choice($arguments)))
                    ->helperText($options === [] ? 'Tidak ada jadwal lain yang masih punya kursi untuk modul ini.' : null),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(ClassChoices::class)->move($this->choice($arguments), ClassGroup::findOrFail($data['class_group_id']), auth()->user()),
                'Jadwal dipindahkan dan dikonfirmasi', ['class_group_id'],
            ));
    }

    public function tolakAction(): Action
    {
        return Action::make('tolak')
            ->color('danger')
            ->modalHeading('Tolak pilihan')
            ->modalDescription('Kursi dilepas dan keluarga bisa memilih lagi.')
            ->modalSubmitActionLabel('Tolak pilihan')
            ->schema([
                Textarea::make('reason')->label('Alasan (terlihat oleh orang tua)')->required()->maxLength(500)->rows(3),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(ClassChoices::class)->reject($this->choice($arguments), $data['reason'], auth()->user()), 'Pilihan ditolak', ['reason'],
            ));
    }

    public function tetapkanModulAction(): Action
    {
        return Action::make('tetapkanModul')
            ->modalHeading(fn (array $arguments) => 'Modul untuk '.Lead::findOrFail($arguments['lead'] ?? null)->child_name)
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (array $arguments) => ['placement_class' => Lead::findOrFail($arguments['lead'])->placement()?->value])
            ->schema([
                Select::make('placement_class')->label('Modul')->required()
                    ->options(collect(EntryClass::options())->except(EntryClass::Undecided->value)->all()),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(ClassChoices::class)->setPlacement(Lead::findOrFail($arguments['lead']), EntryClass::from($data['placement_class']), auth()->user()),
                'Modul ditetapkan', ['placement_class'],
            ));
    }

    private function choice(array $arguments): ClassChoice
    {
        return ClassChoice::with(['lead', 'module'])->findOrFail($arguments['choice'] ?? null);
    }
}
