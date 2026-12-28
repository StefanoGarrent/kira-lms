<?php

namespace Tests\Feature;

use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Filament\Pages\JadwalTrial;
use App\Filament\Pages\PenilaianTrial;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Layar Jadwal Trial (staf pendaftaran) dan Penilaian Trial (instruktur). */
class TrialPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private TrialSlot $slot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00');
        $this->teacher = User::factory()->create(['role' => UserRole::Instructor, 'name' => 'Pak Guru']);
        $this->slot = TrialSlot::factory()->on('2026-12-30', 2)->create(['instructor_id' => $this->teacher->id]);
    }

    private function staff(string $tab = 'pengajuan'): Testable
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::BranchHead]));

        return Livewire::withQueryParams(['tab' => $tab])->test(JadwalTrial::class);
    }

    private function assessPage(?User $user = null): Testable
    {
        $this->actingAs($user ?? $this->teacher);

        return Livewire::test(PenilaianTrial::class);
    }

    private function trial(string $name = 'Rani Contoh', bool $approved = false): Trial
    {
        $lead = Lead::factory()->create(['child_name' => $name, 'status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $trial = app(Trials::class)->request($lead, $this->slot, $admin);
        if ($approved) {
            app(Trials::class)->approve($trial, $admin);
        }

        return $trial->refresh();
    }

    private function scores(array $changes = []): array
    {
        return ['score_understanding' => 3, 'score_practice' => 3, 'score_creativity' => 4, 'score_project' => 2, 'score_attitude' => 4,
            'progress_note' => 'Cepat paham', 'practice_note' => 'Ketelitian', 'recommended_module_id' => Module::forClass(EntryClass::SmartLife)->id, ...$changes];
    }

    public function test_requests_are_listed_with_a_menu_badge(): void
    {
        $this->assertNull(JadwalTrial::getNavigationBadge());
        $this->trial();
        $lead = Lead::factory()->create(['child_name' => 'Bima Contoh', 'status' => LeadStatus::Approved, 'entry_class' => EntryClass::Undecided]);
        app(Trials::class)->requestOtherDays($lead, [1, 4], 'Setelah pukul 15.00', $this->teacher);

        $this->staff()->assertOk()
            ->assertSeeInOrder(['Rani Contoh', 'Rabu, 30 Desember 2026, 17.30–19.00', 'Setujui', 'Jadwal lain', 'Tolak'])
            ->assertSeeInOrder(['Bima Contoh', 'Bisa Senin dan Kamis', 'Setelah pukul 15.00', 'Pilihkan jadwal']);
        $this->assertSame('2', JadwalTrial::getNavigationBadge());
    }

    public function test_request_can_be_approved_moved_and_rejected(): void
    {
        [$a, $b, $c] = [$this->trial('A'), $this->trial('B'), $this->trial('C')];
        $other = TrialSlot::factory()->on('2027-01-02')->create();

        $this->staff()->callAction('setujui', arguments: ['trial' => $a->id])->assertNotified('Trial disetujui')->assertDispatched('refresh-sidebar');
        $this->staff()->callAction('jadwalkan', ['trial_slot_id' => $other->id], ['trial' => $b->id])->assertHasNoActionErrors();
        $page = $this->staff()->callAction('tolak', ['reason' => ''], ['trial' => $c->id])->assertHasActionErrors(['reason']);
        $page->unmountAction()->callAction('tolak', ['reason' => 'Penuh'], ['trial' => $c->id])->assertHasNoActionErrors();

        $this->assertSame([TrialStatus::Scheduled, TrialStatus::Scheduled, TrialStatus::Rejected], [$a->refresh()->status, $b->refresh()->status, $c->refresh()->status]);
        $this->assertSame($other->id, $b->trial_slot_id);
    }

    public function test_slot_can_be_created_edited_and_deleted(): void
    {
        $data = [...TrialSlot::factory()->on('2026-12-30', 2)->make()->only(['time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open']), 'date' => '2026-12-30'];
        $page = $this->staff('jadwal')->callAction('buatJadwal', $data)->assertHasActionErrors(['room_id']);
        $page->unmountAction()->callAction('buatJadwal', [...$data, 'date' => '2026-12-31'])->assertHasNoActionErrors();

        $slot = TrialSlot::latest('id')->first();
        $this->staff('jadwal')->assertSee('Kamis, 31 Desember 2026')
            ->callAction('ubahJadwal', ['capacity' => 4], ['slot' => $slot->id])->assertHasNoActionErrors();
        $this->assertSame(4, $slot->refresh()->capacity);

        $this->staff('jadwal')->callAction('hapusJadwal', arguments: ['slot' => $slot->id]);
        $this->assertModelMissing($slot);
        $this->trial();
        $this->staff('jadwal')->callAction('hapusJadwal', arguments: ['slot' => $this->slot->id])->assertNotified();
        $this->assertModelExists($this->slot);
    }

    public function test_instructor_assesses_with_draft_and_submit(): void
    {
        $trial = $this->trial(approved: true);
        $this->assessPage()->assertSee('Rani Contoh')->assertSee('Dibuka saat trial dimulai');
        $this->travelTo('2026-12-30 18:00');
        $this->assertSame('1', PenilaianTrial::getNavigationBadge());

        $this->assessPage()->mountAction('nilai', ['trial' => $trial->id])->setActionData(['score_understanding' => 2])->call('simpanDraf');
        $this->assertSame([2, TrialStatus::Scheduled], [$trial->refresh()->score_understanding, $trial->status]);

        $page = $this->assessPage()->callAction('nilai', $this->scores(['score_project' => null]), ['trial' => $trial->id])->assertHasActionErrors(['score_project']);
        $page->unmountAction()->callAction('nilai', $this->scores(), ['trial' => $trial->id])->assertHasNoActionErrors();
        $this->assertSame(TrialStatus::Assessed, $trial->refresh()->status);
        $this->assertNull(PenilaianTrial::getNavigationBadge());
    }

    public function test_instructor_marks_absent(): void
    {
        $trial = $this->trial(approved: true);
        $this->travelTo('2026-12-30 18:00');
        $this->assessPage()->callAction('tidakHadir', arguments: ['trial' => $trial->id]);
        $this->assertSame(TrialStatus::Absent, $trial->refresh()->status);
    }

    public function test_instructor_sees_only_own_children(): void
    {
        $this->trial(approved: true);
        $this->assessPage(User::factory()->create(['role' => UserRole::Instructor]))->assertDontSee('Rani Contoh');
        $this->assessPage(User::factory()->create(['role' => UserRole::OperationsManager]))->assertSee('Rani Contoh');
    }

    public function test_staff_places_the_child(): void
    {
        $trial = $this->trial(approved: true);
        $this->travelTo('2026-12-30 18:00');
        app(Trials::class)->submit($trial, $this->scores(), $this->teacher);

        $this->staff('keputusan')->assertSeeInOrder(['Rani Contoh', 'Saran instruktur', 'AI Smart Life', 'Penyelesaian proyek', '2', 'Berkembang', 'Tetapkan modul'])
            ->mountAction('tetapkan', ['trial' => $trial->id])->assertActionDataSet(['placement_class' => EntryClass::SmartLife->value])
            ->setActionData(['placement_class' => EntryClass::FantasyZoo->value])->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame(EntryClass::FantasyZoo, $trial->lead->refresh()->placement_class);

        $this->staff('selesai')->assertSee('Rani Contoh')->assertSee('TRIAL-2026-0001')->assertSee(route('trial-report.show', $trial));
    }

    public function test_page_access_per_role(): void
    {
        foreach (UserRole::staff() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $decides = in_array($role, [UserRole::Admin, UserRole::OperationsManager, UserRole::BranchHead], true);
            $assesses = in_array($role, [UserRole::Admin, UserRole::OperationsManager, UserRole::Instructor], true);
            $this->actingAs($user)->get('/panel/jadwal-trial')->assertStatus($decides ? 200 : 403);
            $this->actingAs($user)->get('/panel/penilaian-trial')->assertStatus($assesses ? 200 : 403);
        }
    }
}
