<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Actions\SaveClassGroup;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Pages\KelasKurikulum;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\User;
use App\Support\ClassTimetable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Jawaban Pak Andi, 30 Des 2026: empat kelas SD tiap Selasa sampai Jumat, instruktur menyusul. */
class ClassTimetableTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 09:00');
    }

    public function test_four_classes_open_each_day_from_tuesday_to_friday(): void
    {
        app(ClassTimetable::class)->fill();

        $groups = ClassGroup::with(['module', 'room', 'timeSlot'])->orderBy('weekday')->orderBy('room_id')->get();
        $expected = [];
        foreach (['Aurora', 'Sora', 'Vortex', 'Nova'] as $day) {
            array_push($expected, "$day 1 sesi 1 AI Fantasy Zoo", "$day 2 sesi 2 AI Fantasy Zoo", "$day 3 sesi 1 AI Smart Life", "$day 4 sesi 2 AI Smart Life");
        }
        $this->assertSame($expected, $groups->map(fn (ClassGroup $g) => $g->name().' '.$g->module->name)->all());
        $this->assertSame([10], $groups->pluck('capacity')->unique()->all());
        $this->assertTrue($groups->every(fn (ClassGroup $g) => $g->is_open && $g->instructor_id === null));
    }

    public function test_classes_made_by_staff_are_left_alone(): void
    {
        $group = ClassGroup::factory()->create();
        app(ClassTimetable::class)->fill();

        $this->assertSame([$group->id], ClassGroup::pluck('id')->all());
    }

    public function test_class_without_an_instructor_works_on_every_page(): void
    {
        app(ClassTimetable::class)->fill();
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $staff = User::factory()->create(['role' => UserRole::Admin]);
        $lead = Lead::factory()->create(['status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo, 'parent_user_id' => $parent->id, 'student_user_id' => $student->id, 'trial_skipped_at' => now()]);

        $html = $this->actingAs($parent)->get(route('class-choice.show', $lead))->assertOk()
            ->assertSeeInOrder(['Aurora 1 sesi 1', 'Instruktur menyusul', 'Aurora 2 sesi 2', 'Nova 2 sesi 2'])->assertDontSee('Aurora 3')->getContent();
        $this->assertSame(8, substr_count($html, 'name="class_group_id"'));

        $choices = app(ClassChoices::class);
        $choice = $choices->choose($lead, ClassGroup::firstWhere('weekday', 3), $parent);
        $this->actingAs($staff)->get('/panel/pilihan-jadwal')->assertOk()->assertSee('Instruktur menyusul');
        $choices->confirm($choice, $staff);

        $this->get('/panel/kelas-kurikulum')->assertOk()->assertSee('Instruktur menyusul');
        $this->get('/panel/siswa/'.$lead->fresh()->student->getRouteKey())->assertOk()->assertSee('Instruktur menyusul');
        $this->actingAs($student)->get('/siswa')->assertOk()->assertSee('Instruktur menyusul');
        $this->actingAs($parent)->get(route('child.show', $lead))->assertOk()->assertSee('Instruktur menyusul');
    }

    public function test_staff_can_save_two_classes_without_an_instructor_and_fill_it_in_later(): void
    {
        $data = fn (int $room) => ClassGroup::factory()->at(3, 1, $room)->make(['instructor_id' => null])
            ->only(['module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open']);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        app(SaveClassGroup::class)->handle($data(1));

        // Dua kelas tanpa instruktur pada jam yang sama tidak dianggap bentrok.
        Livewire::test(KelasKurikulum::class)->callAction('tambahKelas', $data(2))->assertHasNoActionErrors();
        $group = ClassGroup::latest('id')->first();
        $this->assertNull($group->instructor_id);

        $teacher = User::factory()->create(['role' => UserRole::Instructor]);
        app(SaveClassGroup::class)->handle(['instructor_id' => $teacher->id], $group);
        $this->assertSame($teacher->id, $group->fresh()->instructor_id);
    }
}
