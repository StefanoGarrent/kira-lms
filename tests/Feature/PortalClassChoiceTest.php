<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Enums\ChoiceStatus;
use App\Models\Module;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Orang tua dan siswa memilih jadwal kelas dari akunnya. */
class PortalClassChoiceTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private User $student;

    private Lead $lead;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00');
        $this->parent = User::factory()->create(['role' => UserRole::Parent]);
        $this->student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Rani Contoh']);
        $this->lead = Lead::factory()->create([
            'child_name' => 'Rani Contoh', 'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo,
            'parent_user_id' => $this->parent->id, 'student_user_id' => $this->student->id,
        ]);
    }

    private function url(string $action = 'show', ?Lead $lead = null): string
    {
        return route("class-choice.$action", $lead ?? $this->lead);
    }

    private function staff(): User
    {
        return User::factory()->create(['role' => UserRole::BranchHead]);
    }

    public function test_available_classes_are_shown(): void
    {
        $group = ClassGroup::factory()->create();
        ClassGroup::factory()->at(4, 1)->create(['is_open' => false]);
        ClassGroup::factory()->module(EntryClass::MagicWorld)->at(5, 1)->create();

        $this->actingAs($this->parent)->get($this->url())->assertOk()
            ->assertSeeInOrder(['Pilih jadwal kelas Rani', 'AI Fantasy Zoo', 'Senin 1 sesi 1 berarti hari Senin, Ruang 1, sesi 1', 'Senin, 15.30–17.00', $group->instructor->name, 'mulai 18 Jan', 'Sisa 10 kursi'])
            ->assertDontSee('Kamis')->assertDontSee('Jumat');
    }

    public function test_parent_and_student_share_one_choice(): void
    {
        $monday = ClassGroup::factory()->create();
        $thursday = ClassGroup::factory()->at(4, 1)->create();

        $this->actingAs($this->parent)->post($this->url('store'), ['class_group_id' => $monday->id])->assertRedirect($this->url());
        $this->actingAs($this->student)->get($this->url())->assertSee('Menunggu konfirmasi')->assertSee('Senin, 15.30–17.00');

        $this->actingAs($this->student)->post($this->url('store'), ['class_group_id' => $thursday->id]);
        $this->assertSame($thursday->id, $this->lead->classChoice()->sole()->class_group_id);
        $this->assertSame(10, $monday->seatsLeft());
    }

    public function test_other_families_cannot_open_or_choose(): void
    {
        $group = ClassGroup::factory()->create();

        foreach ([UserRole::Parent, UserRole::Student, UserRole::Admin] as $role) {
            $other = User::factory()->create(['role' => $role]);
            $this->actingAs($other)->get($this->url())->assertForbidden();
            $this->actingAs($other)->post($this->url('store'), ['class_group_id' => $group->id])->assertForbidden();
            $this->actingAs($other)->post($this->url('skip-trial'))->assertForbidden();
            $this->actingAs($other)->post($this->url('waitlist'))->assertForbidden();
        }
        $this->assertSame(10, $group->seatsLeft());
    }

    public function test_guest_and_inactive_account_are_refused(): void
    {
        $this->get($this->url())->assertRedirect(route('login'));
        $this->parent->update(['is_active' => false]);
        $this->actingAs($this->parent)->get($this->url())->assertForbidden();
    }

    public function test_full_or_foreign_class_is_refused_with_a_message(): void
    {
        $full = ClassGroup::factory()->create(['capacity' => 1]);
        app(ClassChoices::class)->choose(Lead::factory()->create(['status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo]), $full, $this->parent);
        $magic = ClassGroup::factory()->module(EntryClass::MagicWorld)->at(5, 1)->create();

        $this->actingAs($this->parent)->from($this->url())->post($this->url('store'), ['class_group_id' => $full->id])
            ->assertRedirect($this->url())->assertSessionHasErrors(['class_group_id' => ClassChoices::FULL]);
        foreach ([$magic->id, 99999, '', 'abc'] as $id) {
            $this->post($this->url('store'), ['class_group_id' => $id])->assertSessionHasErrors('class_group_id');
        }
    }

    public function test_waitlist_is_offered_when_every_class_is_full(): void
    {
        $full = ClassGroup::factory()->create(['capacity' => 1]);
        $this->actingAs($this->parent)->get($this->url())->assertDontSee('Masuk daftar tunggu');

        app(ClassChoices::class)->choose(Lead::factory()->create(['status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo]), $full, $this->parent);
        $this->get($this->url())->assertSee('Penuh')->assertSee('Masuk daftar tunggu');
        $this->post($this->url('waitlist'))->assertRedirect($this->url());
        $this->get($this->url())->assertSee('Daftar tunggu')->assertDontSee('Masuk daftar tunggu');
    }

    /** Belum ada kelas berarti jadwal belum disiapkan, bukan penuh. */
    public function test_no_class_yet_is_not_a_waitlist(): void
    {
        $this->actingAs($this->parent)->get($this->url())->assertSee('Jadwal sedang disiapkan')->assertDontSee('Masuk daftar tunggu');
        $this->post($this->url('waitlist'))->assertSessionHasErrors('class_group_id');
        $this->assertNull($this->lead->classChoice()->first());
    }

    public function test_family_can_continue_without_a_trial(): void
    {
        ClassGroup::factory()->create();
        $this->lead->update(['status' => LeadStatus::Approved]);

        $this->actingAs($this->parent)->get($this->url())->assertSee('Lanjut tanpa trial')->assertSee('Ikut trial dulu')->assertDontSee('Sisa 10 kursi');
        $this->post($this->url('skip-trial'))->assertRedirect($this->url());
        $this->assertNotNull($this->lead->refresh()->trial_skipped_at);
        $this->get($this->url())->assertSee('Sisa 10 kursi')->assertDontSee('Lanjut tanpa trial');
    }

    public function test_undecided_module_waits_for_staff(): void
    {
        $this->lead->update(['entry_class' => EntryClass::Undecided]);
        $this->actingAs($this->parent)->get($this->url())->assertOk()->assertSee('Admin akan menetapkan modul');
    }

    public function test_unapproved_registration_has_nothing_to_choose(): void
    {
        $this->lead->update(['status' => LeadStatus::New]);
        $this->actingAs($this->parent)->get($this->url())->assertRedirect(route('parent.dashboard'));
        $this->actingAs($this->student)->get($this->url())->assertRedirect(route('student.dashboard'));
    }

    public function test_rejection_reason_is_shown_and_family_can_choose_again(): void
    {
        $group = ClassGroup::factory()->create();
        $choices = app(ClassChoices::class);
        $choices->reject($choices->choose($this->lead, $group, $this->parent), 'Kelas digabung', $this->staff());

        $this->actingAs($this->parent)->get($this->url())->assertSee('Kelas digabung')->assertSee('Sisa 10 kursi');
        $this->get('/orang-tua')->assertSee('Pilih jadwal lagi');
    }

    /** Kelas yang ditutup setelah dipilih tetap terlihat sebagai pilihan keluarga itu. */
    public function test_chosen_class_stays_visible_after_it_closes(): void
    {
        $group = ClassGroup::factory()->create();
        app(ClassChoices::class)->choose($this->lead, $group, $this->parent);
        $group->update(['is_open' => false]);

        $this->actingAs($this->parent)->get($this->url())->assertSee('Senin, 15.30–17.00')->assertSee('Menunggu konfirmasi');
    }

    public function test_home_follows_every_step(): void
    {
        $group = ClassGroup::factory()->at(4, 2)->create();
        $choices = app(ClassChoices::class);
        $home = fn () => $this->actingAs($this->student)->get('/siswa')->assertOk();

        $home()->assertSeeInOrder(['Pembagian kelas', 'Belum memilih jadwal'])->assertSee($this->url());

        $choice = $choices->choose($this->lead, $group, $this->parent);
        $home()->assertSeeInOrder(['Pembagian kelas', 'Menunggu konfirmasi admin']);

        $choices->confirm($choice, $this->staff());
        $home()->assertSeeInOrder(['Pertemuan berikutnya', 'Kamis, 21 Jan, 17.30', 'Pembagian kelas', 'Vortex 1 sesi 2, Kamis, 17.30–19.00', 'Kelas pertama', 'Kamis, 21 Januari 2027'])
            ->assertSee($group->room->name);
        $this->actingAs($this->parent)->get('/orang-tua')->assertSee('Terdaftar')->assertSee('Kamis, 17.30–19.00');
        $this->get($this->url())->assertRedirect(route('child.show', $this->lead));
    }

    public function test_first_class_step_is_done_after_the_first_meeting(): void
    {
        $choices = app(ClassChoices::class);
        $this->travelTo('2027-02-02 09:00');
        $choices->confirm($choices->choose($this->lead, ClassGroup::factory()->create(), $this->parent), $this->staff());

        $step = fn () => collect($this->lead->fresh()->journey())->last();
        $this->assertSame([false, 'Senin, 8 Februari 2027'], [$step()['done'], $step()['note']]);
        $this->travelTo('2027-02-08 17:30');
        $this->assertTrue($step()['done']);
    }

    /** Pak Andi, 28 Des 2026: sekarang hanya SD. SMP dan SMA tetap bisa mendaftar, lalu menunggu. */
    public function test_level_that_is_not_open_goes_to_the_waiting_list(): void
    {
        $lead = Lead::factory()->create([
            'child_name' => 'Dewi Contoh', 'status' => LeadStatus::Approved, 'entry_class' => EntryClass::MagicWorld,
            'parent_user_id' => $this->parent->id, 'student_user_id' => User::factory()->create(['role' => UserRole::Student])->id,
        ]);

        $this->actingAs($this->parent)->get('/orang-tua')->assertSee('Masuk daftar tunggu');
        $this->get($this->url('show', $lead))->assertSee(['Kelas SMP belum dibuka', 'Masuk daftar tunggu'])->assertDontSee('Ikut kelas trial dulu?')->assertDontSee('Pilih jadwal kelas');
        $this->get(route('trial.show', $lead))->assertRedirect('/orang-tua');

        $this->post($this->url('waitlist', $lead))->assertRedirect($this->url('show', $lead));
        $this->assertSame([ChoiceStatus::Waitlisted, LeadStatus::WaitingClass], [$lead->classChoice()->sole()->status, $lead->refresh()->status]);
        $this->get($this->url('show', $lead))->assertSee('sudah ada di daftar tunggu')->assertDontSee('action="'.$this->url('waitlist', $lead).'"', false);
        $this->actingAs($lead->studentUser)->get('/siswa')->assertSee(['Kelas SMP belum dibuka', 'Lihat daftar tunggu']);

        // Setelah staf membuka jenjangnya, anak memilih kelas seperti biasa.
        $group = ClassGroup::factory()->module(EntryClass::MagicWorld)->at(5, 2)->create();
        $this->actingAs($this->parent)->post($this->url('store', $lead), ['class_group_id' => $group->id])->assertSessionHasErrors('class_group_id');
        Module::forClass(EntryClass::MagicWorld)->toggleOpen();
        $this->get($this->url('show', $lead))->assertSee('Nova 1 sesi 2')->assertDontSee('belum dibuka');
        $this->post($this->url('store', $lead), ['class_group_id' => $group->id])->assertSessionHasNoErrors();
        $this->assertSame(ChoiceStatus::Pending, $lead->classChoice()->sole()->status);
    }

    public function test_parent_with_two_children_gets_a_button_for_each(): void
    {
        $sibling = Lead::factory()->create(['child_name' => 'Sari Contoh', 'status' => LeadStatus::Approved, 'parent_user_id' => $this->parent->id]);

        $this->actingAs($this->parent)->get('/orang-tua')->assertSee($this->url())->assertSee($this->url('show', $sibling));
    }
}
