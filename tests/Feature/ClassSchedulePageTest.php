<?php

namespace Tests\Feature;

use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Pages\KelasKurikulum;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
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
            ->assertSee('Semester mulai 11 Januari 2027, 14 pertemuan')
            ->assertSeeInOrder(['Senin', 'Sabtu', 'Sesi 1', '13.30–15.00', 'AI Fantasy Zoo', 'Ruang 1', $group->instructor->name, '1 dari 10 kursi', 'AI Smart Life', 'Ditutup']);
    }

    public function test_empty_schedule_explains_the_next_step(): void
    {
        $this->page()->assertSee('Belum ada kelas');
    }

    public function test_class_can_be_added(): void
    {
        $this->page()->callAction('tambahKelas', $this->formData(['weekday' => 4]))->assertHasNoActionErrors();

        $this->assertSame('Kamis, 13.30–15.00', ClassGroup::sole()->scheduleLabel());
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
        $page->unmountAction()->callAction('ubahSemester', ['name' => 'Semester Awal', 'starts_on' => '2027-01-18', 'meetings' => 13])
            ->assertHasNoActionErrors();

        $semester = Semester::current();
        $this->assertSame(['Semester Awal', '2027-01-18', 13], [$semester->name, $semester->starts_on->toDateString(), $semester->meetings]);
    }

    public function test_start_date_is_fixed_after_the_semester_starts(): void
    {
        $this->travelTo('2027-02-01 09:00');
        $this->page(params: ['tab' => 'semester'])
            ->callAction('ubahSemester', ['name' => 'Semester 1', 'starts_on' => '2027-02-15', 'meetings' => 13]);

        $this->assertSame(['2027-01-11', 13], [Semester::current()->starts_on->toDateString(), Semester::current()->meetings]);
    }

    public function test_session_times_must_not_overlap(): void
    {
        $slot = TimeSlot::firstWhere('number', 3);
        $page = $this->page(params: ['tab' => 'semester']);

        $page->callAction('ubahSesi', ['starts_at' => '16:30', 'ends_at' => '18:00'], ['slot' => $slot->id])->assertHasActionErrors(['starts_at']);
        $page->unmountAction()->callAction('ubahSesi', ['starts_at' => '19:00', 'ends_at' => '18:00'], ['slot' => $slot->id])->assertHasActionErrors(['ends_at']);
        $page->unmountAction()->callAction('ubahSesi', ['starts_at' => '18:00', 'ends_at' => '19:30'], ['slot' => $slot->id])->assertHasNoActionErrors();

        $this->assertSame('18.00–19.30', $slot->refresh()->label());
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
                ->assertSee('AI Fantasy Zoo')->assertDontSee('Semester, sesi &amp; ruang', false)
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
