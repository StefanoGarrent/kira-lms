<?php

namespace App\Filament\Pages;

use App\Actions\Trials;
use App\Enums\TrialAspect;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Concerns\AppliesRules;
use App\Models\Module;
use App\Models\Trial;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

/** Penilaian trial lima aspek oleh instruktur (PB-10). */
class PenilaianTrial extends Page
{
    use AppliesRules;

    protected static ?string $slug = 'penilaian-trial';

    protected static ?string $title = 'Penilaian Trial';

    protected static ?string $navigationLabel = 'Penilaian Trial';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?int $navigationSort = 0;

    protected ?string $subheading = 'Anak yang dijadwalkan trial, dinilai setelah trial dimulai';

    protected string $view = 'filament.pages.penilaian-trial';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->hasRole(UserRole::Admin, UserRole::OperationsManager, UserRole::Instructor);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = self::query()->get()->filter(fn (Trial $trial) => $trial->slot->startsAt()->isPast())->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Trial yang belum dinilai';
    }

    /** Instruktur melihat jadwalnya sendiri; Super Admin dan Manajer A&O melihat semua. */
    private static function query(): Builder
    {
        $user = auth()->user();

        return Trial::query()->where('status', TrialStatus::Scheduled)->whereHas('lead')
            ->whereHas('slot', fn (Builder $q) => $q->when($user->hasRole(UserRole::Instructor), fn (Builder $q) => $q->where('instructor_id', $user->id)))
            ->with(['lead', 'slot' => fn ($q) => $q->with(['timeSlot', 'room', 'instructor'])]);
    }

    /** @return Collection<int, Collection<int, Trial>> Dikelompokkan per jadwal, yang paling awal di atas. */
    public function groups(): Collection
    {
        return self::query()->get()->sortBy(fn (Trial $t) => [$t->slot->startsAt()->timestamp, $t->lead->child_name])->groupBy('trial_slot_id');
    }

    public function nilaiAction(): Action
    {
        return Action::make('nilai')
            ->modalHeading(fn (array $arguments) => 'Penilaian '.$this->trial($arguments)->lead?->child_name)
            ->modalDescription('1 Tahap Awal · 2 Berkembang · 3 Mahir · 4 Sangat Mahir')
            ->modalWidth('3xl')
            ->modalSubmitActionLabel('Kirim ke staf')
            ->fillForm(fn (array $arguments) => $this->trial($arguments)->only([
                ...array_map(fn (TrialAspect $a) => $a->column(), TrialAspect::cases()), 'progress_note', 'practice_note', 'recommended_module_id',
            ]))
            ->schema([
                Section::make('Lima aspek')->schema(array_map(
                    fn (TrialAspect $aspect) => ToggleButtons::make($aspect->column())->label($aspect->label())
                        ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4'])->inline()->required(),
                    TrialAspect::cases(),
                )),
                Section::make('Catatan dan saran')->schema([
                    Textarea::make('progress_note')->label('Perkembangan yang terlihat')->rows(2)->maxLength(1000),
                    Textarea::make('practice_note')->label('Hal yang perlu dilatih')->rows(2)->maxLength(1000),
                    Select::make('recommended_module_id')->label('Modul yang disarankan')->required()
                        ->options(fn () => Module::orderBy('position')->get()->mapWithKeys(fn (Module $m) => [$m->id => "{$m->name} ({$m->level})"]))
                        ->helperText('Boleh memilih modul di atas jenjangnya bila anak sudah mampu.'),
                ]),
            ])
            ->extraModalFooterActions([
                Action::make('draf')->label('Simpan draf')->outlined()->action('simpanDraf'),
            ])
            ->action(fn (array $data, array $arguments) => $this->apply(
                fn () => app(Trials::class)->submit($this->trial($arguments), $data, auth()->user()), 'Penilaian dikirim ke staf',
                [...array_map(fn (TrialAspect $a) => $a->column(), TrialAspect::cases()), 'progress_note', 'practice_note', 'recommended_module_id'],
            ));
    }

    /** Simpan isian penilaian yang sedang terbuka tanpa mewajibkan semua kolom. */
    public function simpanDraf(): void
    {
        $mounted = collect($this->mountedActions)->firstWhere('name', 'nilai');

        if (! $mounted) {
            return;
        }

        try {
            $this->apply(fn () => app(Trials::class)->saveDraft($this->trial($mounted['arguments'] ?? []), $mounted['data'] ?? [], auth()->user()), 'Draf disimpan');
            $this->unmountAction();
        } catch (Halt) {
            // Pesan penolakan sudah tampil sebagai notifikasi.
        }
    }

    public function tidakHadirAction(): Action
    {
        return Action::make('tidakHadir')
            ->requiresConfirmation()
            ->modalHeading('Tandai tidak hadir?')
            ->modalDescription(fn (array $arguments) => $this->trial($arguments)->lead?->child_name.' bisa memilih jadwal trial baru atau lanjut tanpa trial.')
            ->modalSubmitActionLabel('Ya, tidak hadir')
            ->action(fn (array $arguments) => $this->apply(
                fn () => app(Trials::class)->markAbsent($this->trial($arguments), auth()->user()), 'Ditandai tidak hadir',
            ));
    }

    private function trial(array $arguments): Trial
    {
        return self::query()->findOrFail($arguments['trial'] ?? null);
    }
}
