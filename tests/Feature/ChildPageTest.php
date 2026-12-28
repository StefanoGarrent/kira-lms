<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Actions\Students;
use App\Actions\WeeklyPlan;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\Lead;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman satu anak: profil, kelas, dan jadwal semester (PB-14, PB-16). */
class ChildPageTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private User $student;

    private User $staff;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 09:00');
        $this->parent = User::factory()->create(['role' => UserRole::Parent]);
        $this->student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Rani Contoh']);
        $this->staff = User::factory()->create(['role' => UserRole::OperationsManager]);
        $this->lead = Lead::factory()->create([
            'child_name' => 'Rani Contoh', 'child_school' => 'SD Contoh Satu', 'child_grade' => 'SD kelas 2', 'child_birth_date' => '2018-05-04',
            'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo,
            'parent_user_id' => $this->parent->id, 'student_user_id' => $this->student->id,
        ]);
    }

    private function enrol(): ClassGroup
    {
        $group = ClassGroup::factory()->create();
        app(ClassChoices::class)->confirm(app(ClassChoices::class)->choose($this->lead, $group, $this->parent), $this->staff);

        return $group;
    }

    private function url(): string
    {
        return "/anak/{$this->lead->id}";
    }

    public function test_family_sees_profile_class_and_all_meetings(): void
    {
        $group = $this->enrol();

        foreach ([$this->parent, $this->student] as $user) {
            $html = $this->actingAs($user)->get($this->url())->assertOk()
                ->assertSee(['Rani Contoh', 'KIRA-2027-0001', 'SD Contoh Satu', '4 Mei 2018', 'Senin, 15.30–17.00', 'Aurora', $group->instructor->name, '14 pertemuan'])
                ->assertSeeInOrder(['Senin, 18 Januari', 'Fantasy Zoo', 'Berikutnya', 'Senin, 25 Januari', 'Cat Eyes', 'Senin, 3 Mei', 'Dinosaur'])
                ->assertSee('Aurora 1')
                ->getContent();
            $this->assertSame(14, substr_count($html, 'data-meeting='));
            $this->assertSame(1, substr_count($html, 'Berikutnya'));
        }
    }

    public function test_holidays_and_plan_changes_show_up(): void
    {
        $group = $this->enrol();
        Holiday::add(CarbonImmutable::parse('2027-02-01'), CarbonImmutable::parse('2027-02-02'), 'Kegiatan lembaga');
        $weeks = app(WeeklyPlan::class)->for(Semester::current(), $group->module);
        app(WeeklyPlan::class)->swap($weeks[0], $weeks[1], $this->staff);

        $this->actingAs($this->parent)->get($this->url())
            ->assertSeeInOrder(['14 pertemuan, 18 Jan sampai 10 Mei', 'Senin, 18 Januari', 'Cat Eyes', 'Senin, 25 Januari', 'Fantasy Zoo', 'Senin, 1 Februari', 'Kegiatan lembaga', 'Libur', 'Senin, 8 Februari',
                'Senin, 8 Maret', 'Nyepi', 'Senin, 15 Maret', 'Cuti bersama Idul Fitri', 'Senin, 22 Maret', 'Senin, 10 Mei', 'Dinosaur'])
            ->assertDontSee('Selasa, 2 Februari')->assertDontSee('Cuti bersama Imlek');
    }

    public function test_next_meeting_moves_forward(): void
    {
        $this->enrol();
        $this->travelTo('2027-01-19 09:00');

        $this->actingAs($this->parent)->get($this->url())->assertSeeInOrder(['Senin, 18 Januari', 'Selesai', 'Senin, 25 Januari', 'Berikutnya', 'Senin, 1 Februari']);
    }

    public function test_other_people_cannot_open_it(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));

        foreach ([UserRole::Parent, UserRole::Student, UserRole::Admin, UserRole::Instructor] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get($this->url())->assertForbidden();
        }
    }

    public function test_before_a_class_is_set_the_page_shows_the_next_step(): void
    {
        $this->actingAs($this->parent)->get($this->url())->assertOk()
            ->assertSee(['SD Contoh Satu', 'Belum ada kelas', 'Pilih jadwal kelas'])->assertDontSee('KIRA-2027')->assertDontSee('data-meeting=', false);
    }

    public function test_home_links_to_the_page(): void
    {
        $this->actingAs($this->parent)->get('/orang-tua')->assertSee($this->url())->assertSee('Profil anak');
        $this->enrol();

        $this->actingAs($this->parent)->get('/orang-tua')->assertSee($this->url())->assertSee('Lihat jadwal kelas')->assertDontSee('Profil anak');
        $this->actingAs($this->student)->get('/siswa')->assertSee($this->url())->assertSee('Lihat jadwal kelas');
    }

    /** Setelah dikonfirmasi, halaman pilih jadwal tidak dipakai lagi. */
    public function test_schedule_choice_leads_to_the_child_page_once_confirmed(): void
    {
        $this->enrol();

        $this->actingAs($this->parent)->get("/jadwal-kelas/{$this->lead->id}")->assertRedirect($this->url());
    }

    public function test_schedule_menu_opens_the_child_with_a_class(): void
    {
        $sibling = Lead::factory()->create(['child_name' => 'Adik Contoh', 'status' => LeadStatus::Approved, 'parent_user_id' => $this->parent->id]);
        $this->enrol();

        foreach ([$this->parent, $this->student] as $user) {
            $this->actingAs($user)->get('/jadwal')->assertRedirect($this->url());
        }
        // Orang tua dengan beberapa anak bisa berpindah anak dari halaman ini.
        $this->actingAs($this->parent)->get($this->url())->assertSee(route('child.show', $sibling))->assertSee('Adik Contoh');
        $this->actingAs($this->student)->get($this->url())->assertDontSee('Adik Contoh');

        $this->actingAs(User::factory()->create(['role' => UserRole::Parent]))->get('/jadwal')->assertRedirect('/orang-tua');
        $this->actingAs($this->staff)->get('/jadwal')->assertForbidden();
    }

    public function test_student_who_left_keeps_the_number_without_a_schedule(): void
    {
        $this->enrol();
        app(Students::class)->leave($this->lead->refresh()->student, 'Alasan internal', $this->staff);

        $this->actingAs($this->parent)->get($this->url())->assertOk()
            ->assertSee(['KIRA-2027-0001', 'Berhenti'])->assertDontSee('Alasan internal')->assertDontSee('data-meeting=', false);
    }
}
