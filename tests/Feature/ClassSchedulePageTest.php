<?php

namespace Tests\Feature;

use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Pages\KelasKurikulum;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Room;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Layar Kelas & Kurikulum: jadwal kelas, modul, semester, sesi, dan ruang. */
class ClassSchedulePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00');
    }

    private function page(UserRole $role = UserRole::Admin, array $params = []): Testable
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        return Livewire::withQueryParams($params)->test(KelasKurikulum::class);
    }

    private function formData(array $changes = []): array
    {
        return [...ClassGroup::factory()->make()->only([
            'module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open',
        ]), ...$changes];
    }

    private function seat(ClassGroup $group): void
    {
        ClassChoice::create([
            'lead_id' => Lead::factory()->create(['status' => LeadStatus::TrialDone])->id, 'semester_id' => $group->semester_id,
            'module_id' => $group->module_id, 'class_group_id' => $group->id, 'status' => ChoiceStatus::Pending,
        ]);
    }

    public function test_schedule_shows_classes_and_seats(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group);
        ClassGroup::factory()->module(EntryClass::SmartLife)->at(3, 1)->create(['is_open' => false]);

        $this->page()->assertOk()
            ->assertSee('Semester Genap 2027, 14 pertemuan per kelas')
            ->assertSeeInOrder(['Senin 1 sesi 1', '15.30–17.00', 'AI Fantasy Zoo', $group->instructor->name, '1 dari 10 kursi', 'Aurora', 'Belum ada kelas', 'Sora', 'Rabu', 'Sora 1 sesi 1', 'AI Smart Life', 'Ditutup', 'Vortex', 'Nova', 'Kira', 'Sabtu', 'Belum ada kelas']);
    }

    public function test_day_shows_its_period_and_every_room(): void
    {
        ClassGroup::factory()->module(EntryClass::SmartLife)->at(3, 1, 2)->create();
        ClassGroup::factory()->at(3, 2)->create();
        ClassGroup::factory()->at(3, 1)->create();

        $this->page()->assertSeeInOrder(['Sora', 'Rabu', '20 Jan sampai 28 Apr', 'Sora 1 sesi 1', '15.30–17.00', 'Sora 1 sesi 2', '17.30–19.00', 'Sora 2 sesi 1', 'AI Smart Life']);
    }

    public function test_holiday_can_be_added_with_a_preview_and_cancelled(): void
    {
        ClassGroup::factory()->at(4, 1, 3)->create();
        $page = $this->page(params: ['tab' => 'semester']);

        $page->assertSeeInOrder(['Kamis, 11 Maret', 'Idul Fitri', 'Vortex mundur', 'Libur di luar semester ini'])
            ->mountAction('tambahLibur')->setActionData(['from' => '2027-04-08'])
            ->assertMountedActionModalSee('Vortex: pertemuan terakhir pindah dari Kamis, 13 Mei ke Kamis, 27 Mei.')
            ->setActionData(['from' => '2027-04-07', 'name' => 'Rapat'])->assertMountedActionModalSee('jadwal kelas tidak berubah')
            ->setActionData(['from' => '2027-04-08'])->callMountedAction()->assertHasNoActionErrors()
            ->assertSeeInOrder(['Kamis, 8 April', 'Rapat', 'Vortex mundur']);

        $page->mountAction('batalkanLibur', ['holiday' => Holiday::firstWhere('name', 'Rapat')->id])
            ->assertMountedActionModalSee('pindah dari Kamis, 27 Mei ke Kamis, 13 Mei')->callMountedAction();
        $this->assertSame(24, Holiday::count());

        $page->callAction('tambahLibur', ['from' => '2027-01-04', 'name' => 'Hari ini'])->assertHasActionErrors(['from']);
    }

    public function test_only_open_levels_and_class_sessions_are_offered(): void
    {
        $this->page()->mountAction('tambahKelas')
            ->assertMountedActionModalSee(['AI Fantasy Zoo (SD 1–3)', 'AI Smart Life (SD 4–6)', 'Sesi 2 · 17.30–19.00'])
            ->assertMountedActionModalDontSee(['AI Magic World (SMP)', 'Sesi trial']);
    }

    public function test_level_is_opened_and_only_closed_without_classes(): void
    {
        [$smp, $sd] = [Module::forClass(EntryClass::MagicWorld), Module::forClass(EntryClass::FantasyZoo)];
        ClassGroup::factory()->create();
        $page = $this->page(params: ['tab' => 'modul'])->assertSee('Belum dibuka, pendaftar masuk daftar tunggu');

        $page->callAction('ubahJenjang', arguments: ['module' => $smp->id]);
        $page->callAction('ubahJenjang', arguments: ['module' => $sd->id])->assertNotified();
        $this->assertSame([true, true], [$smp->refresh()->is_open, $sd->refresh()->is_open]);

        $this->page(UserRole::Director, ['tab' => 'modul'])->assertActionHidden('ubahJenjang', arguments: ['module' => $smp->id]);
    }

    public function test_empty_schedule_explains_the_next_step(): void
    {
        $this->page()->assertSee('Belum ada kelas');
    }

    public function test_class_can_be_added(): void
    {
        $this->page()->callAction('tambahKelas', $this->formData(['weekday' => 4]))->assertHasNoActionErrors();

        $this->assertSame('Kamis, 15.30–17.00', ClassGroup::sole()->scheduleLabel());
    }

    public function test_clash_is_shown_on_the_field(): void
    {
        ClassGroup::factory()->create();

        $this->page()->callAction('tambahKelas', $this->formData())
            ->assertHasActionErrors(['room_id' => 'Ruang 1 sudah dipakai AI Fantasy Zoo pada Senin sesi 1. Pilih ruang atau sesi lain.']);
        $this->assertSame(1, ClassGroup::count());
    }

    public function test_class_can_be_edited_and_closed(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group);

        $this->page()->mountAction('ubahKelas', ['group' => $group->id])
            ->assertActionDataSet(['weekday' => 1, 'capacity' => 10])
            ->setActionData(['room_id' => Room::firstWhere('name', 'Ruang 2')->id, 'is_open' => false])
            ->callMountedAction()->assertHasNoActionErrors();

        $this->assertSame(['Ruang 2', false, 1], [$group->refresh()->room->name, $group->is_open, $group->weekday]);
    }

    public function test_only_an_empty_class_can_be_deleted(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group);
        $empty = ClassGroup::factory()->at(2, 1)->create();

        $this->page()->callAction('hapusKelas', arguments: ['group' => $group->id])->assertNotified();
        $this->page()->callAction('hapusKelas', arguments: ['group' => $empty->id]);

        $this->assertModelExists($group);
        $this->assertModelMissing($empty);
    }

    public function test_module_tab_lists_every_topic(): void
    {
        $page = $this->page(params: ['tab' => 'modul']);
        foreach (Module::with('topics')->get() as $module) {
            $page->assertSee($module->name);
            $module->topics->each(fn ($topic) => $page->assertSee($topic->title));
        }
    }

    public function test_semester_can_be_changed_before_it_starts(): void
    {
        $page = $this->page(params: ['tab' => 'semester']);
        $page->callAction('ubahSemester', ['name' => 'Semester Awal', 'starts_on' => '2027-01-12', 'meetings' => 13])
            ->assertHasActionErrors(['starts_on']);
        $page->unmountAction()->callAction('ubahSemester', ['name' => 'Semester Awal', 'starts_on' => '2027-01-25', 'meetings' => 13])
            ->assertHasNoActionErrors();

        $semester = Semester::current();
        $this->assertSame(['Semester Awal', '2027-01-25', 13], [$semester->name, $semester->starts_on->toDateString(), $semester->meetings]);
    }

    public function test_start_date_is_fixed_after_the_semester_starts(): void
    {
        $this->travelTo('2027-02-01 09:00');
        $this->page(params: ['tab' => 'semester'])
            ->callAction('ubahSemester', ['name' => 'Semester 1', 'starts_on' => '2027-02-15', 'meetings' => 13]);

        $this->assertSame(['2027-01-18', 13], [Semester::current()->starts_on->toDateString(), Semester::current()->meetings]);
    }

    public function test_session_times_must_not_overlap(): void
    {
        $slot = TimeSlot::firstWhere('number', 2);
        $page = $this->page(params: ['tab' => 'semester']);

        $page->callAction('ubahSesi', ['starts_at' => '16:30', 'ends_at' => '18:00'], ['slot' => $slot->id])->assertHasActionErrors(['starts_at']);
        $page->unmountAction()->callAction('ubahSesi', ['starts_at' => '19:00', 'ends_at' => '18:00'], ['slot' => $slot->id])->assertHasActionErrors(['ends_at']);
        $page->unmountAction()->callAction('ubahSesi', ['starts_at' => '18:00', 'ends_at' => '19:30'], ['slot' => $slot->id])->assertHasNoActionErrors();

        $this->assertSame('18.00–19.30', $slot->refresh()->label());
    }

    public function test_trial_session_may_overlap_until_a_schedule_really_clashes(): void
    {
        $slot = TimeSlot::where('for_trial', true)->where('starts_at', '16:00:00')->sole();
        $page = $this->page(params: ['tab' => 'semester']);
        $page->callAction('ubahSesi', ['starts_at' => '15:45', 'ends_at' => '16:45'], ['slot' => $slot->id])->assertHasNoActionErrors();

        \App\Models\TrialSlot::factory()->create(['time_slot_id' => $slot->id]);
        \App\Models\TrialSlot::factory()->create(['time_slot_id' => TimeSlot::where('starts_at', '14:30:00')->sole()->id]);
        $page->unmountAction()->callAction('ubahSesi', ['starts_at' => '15:00', 'ends_at' => '16:00'], ['slot' => $slot->id])->assertHasActionErrors(['starts_at']);

        $this->assertSame('15.45–16.45', $slot->refresh()->label());
    }

    public function test_rooms_can_be_added_and_renamed(): void
    {
        $page = $this->page(params: ['tab' => 'semester']);
        $page->callAction('ubahRuang', ['name' => 'Ruang 1'])->assertHasActionErrors(['name']);
        $page->unmountAction()->callAction('ubahRuang', ['name' => 'Lab Robotik'], ['room' => Room::firstWhere('name', 'Ruang 4')->id])->assertHasNoActionErrors();
        $page->callAction('ubahRuang', ['name' => 'Ruang 5'])->assertHasNoActionErrors();

        $this->assertSame(['Ruang 1', 'Ruang 2', 'Ruang 3', 'Lab Robotik', 'Ruang 5'], Room::orderBy('id')->pluck('name')->all());
    }

    public function test_director_and_instructor_only_look(): void
    {
        $group = ClassGroup::factory()->create();

        foreach ([UserRole::Director, UserRole::Instructor] as $role) {
            $this->page($role, ['tab' => 'semester'])
                ->assertSet('tab', 'jadwal')
                ->assertSee('AI Fantasy Zoo')->assertDontSee('Semester &amp; libur', false)
                ->assertActionHidden('tambahKelas')
                ->assertActionHidden('ubahSemester')
                ->assertActionHidden('ubahSesi')
                ->assertActionHidden('ubahRuang')
                ->assertDontSeeHtml("mountAction('ubahKelas'");
        }
        $this->assertModelExists($group);
    }

    public function test_branch_head_cannot_open_the_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::BranchHead]))
            ->get('/panel/kelas-kurikulum')->assertForbidden();
    }
}
