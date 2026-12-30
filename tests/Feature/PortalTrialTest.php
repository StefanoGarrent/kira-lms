<?php

namespace Tests\Feature;

use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use App\Support\TrialReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trial dari akun keluarga, sampai rapor trial. */
class PortalTrialTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;

    private User $student;

    private User $staff;

    private Lead $lead;

    private TrialSlot $slot;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00');
        $this->parent = User::factory()->create(['role' => UserRole::Parent]);
        $this->student = User::factory()->create(['role' => UserRole::Student]);
        $this->staff = User::factory()->create(['role' => UserRole::Admin]);
        $this->slot = TrialSlot::factory()->on('2026-12-30', 2)->create();
        $this->lead = Lead::factory()->create([
            'child_name' => 'Rani Contoh', 'child_grade' => 'SD kelas 2', 'status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo,
            'parent_user_id' => $this->parent->id, 'student_user_id' => $this->student->id,
        ]);
    }

    private function url(string $action = 'show'): string
    {
        return route("trial.$action", $this->lead);
    }

    private function trial(): Trial
    {
        return $this->lead->trial()->sole();
    }

    private function finish(): Trial
    {
        $trials = app(Trials::class);
        $trial = $trials->request($this->lead, $this->slot, $this->parent);
        $trials->approve($trial, $this->staff);
        $this->travelTo('2026-12-30 18:00');
        $trials->submit($trial, ['score_understanding' => 3, 'score_practice' => 3, 'score_creativity' => 4, 'score_project' => 2, 'score_attitude' => 1,
            'progress_note' => 'Cepat paham <b>servo</b>', 'practice_note' => 'Ketelitian', 'recommended_module_id' => Module::forClass(EntryClass::SmartLife)->id], $this->staff);
        $trials->place($trial, EntryClass::FantasyZoo, $this->staff);

        return $trial->refresh();
    }

    public function test_family_chooses_a_slot(): void
    {
        TrialSlot::factory()->on('2027-01-02')->create(['is_open' => false]);
        $this->travelTo('2026-12-28 09:00');

        $this->actingAs($this->parent)->get($this->url())->assertOk()
            ->assertSeeInOrder(['Kelas trial untuk Rani', 'Rabu, 30 Des', '17.30–19.00', 'Sisa 10 tempat', 'Tidak ada yang cocok', 'Lanjut tanpa trial'])
            ->assertDontSee('Sabtu, 2 Jan');
        $this->post($this->url('store'), ['trial_slot_id' => $this->slot->id])->assertRedirect($this->url());
        $this->actingAs($this->student)->get($this->url())->assertSee('Menunggu persetujuan')->assertSee('Rabu, 30 Desember 2026');
        $this->actingAs($this->student)->get('/siswa')->assertSeeInOrder(['Kelas trial', 'Menunggu persetujuan', 'Pembagian kelas', 'Menunggu trial'])->assertSee($this->url());

        $this->post($this->url('cancel'))->assertRedirect($this->url());
        $this->assertSame(0, Trial::count());
    }

    public function test_family_can_ask_for_other_days(): void
    {
        $this->actingAs($this->parent)->post($this->url('other-days'), ['preferred_days' => ['1', '4'], 'note' => 'Sore'])->assertRedirect($this->url());
        $this->assertSame('Senin dan Kamis', $this->trial()->preferredDaysLabel());
        $this->get($this->url())->assertSee('Senin dan Kamis')->assertSee('Admin sedang mencarikan jadwal');

        $this->post($this->url('other-days'), [])->assertSessionHasErrors('preferred_days');
        $this->post($this->url('other-days'), ['preferred_days' => 'x'])->assertSessionHasErrors('preferred_days');
    }

    public function test_bad_input_and_other_families_are_refused(): void
    {
        foreach (['', 'x', 9999] as $id) {
            $this->actingAs($this->parent)->post($this->url('store'), ['trial_slot_id' => $id])->assertSessionHasErrors('trial_slot_id');
        }
        foreach ([UserRole::Parent, UserRole::Student, UserRole::Instructor] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get($this->url())->assertForbidden();
            $this->post($this->url('store'), ['trial_slot_id' => $this->slot->id])->assertForbidden();
            $this->post($this->url('other-days'), ['preferred_days' => [1]])->assertForbidden();
            $this->post($this->url('cancel'))->assertForbidden();
        }
        $this->assertSame(0, Trial::count());
    }

    public function test_class_page_leads_to_the_trial_page(): void
    {
        $this->actingAs($this->parent)->get(route('class-choice.show', $this->lead))->assertSee('Ikut trial dulu')->assertSee($this->url())->assertDontSee('wa.me/6281295031000?text');
        app(Trials::class)->request($this->lead, $this->slot, $this->parent);
        $this->get(route('class-choice.show', $this->lead))->assertRedirect($this->url());
        $this->post(route('class-choice.skip-trial', $this->lead))->assertRedirect(route('class-choice.show', $this->lead));
        $this->assertSame(0, Trial::count());
    }

    public function test_scheduled_trial_is_on_the_home_page(): void
    {
        $trials = app(Trials::class);
        $trials->approve($trials->request($this->lead, $this->slot, $this->parent), $this->staff);

        $this->actingAs($this->student)->get('/siswa')->assertSeeInOrder(['Trial dijadwalkan', 'Rabu, 30 Des, 17.30', 'Kelas trial', 'Rabu, 30 Desember 2026, 17.30–19.00', 'Datang ke kelas trial']);
        $this->actingAs($this->parent)->get('/orang-tua')->assertSee('Lihat trial')->assertSee($this->url());
        $this->get($this->url())->assertSee('Trial sudah dijadwalkan')->assertSee('Ruang 1')->assertDontSee('Batalkan pengajuan');
    }

    public function test_rejection_reason_leads_to_class_choice(): void
    {
        $trials = app(Trials::class);
        $trials->reject($trials->request($this->lead, $this->slot, $this->parent), 'Kuota habis', $this->staff);

        $this->actingAs($this->parent)->get($this->url())->assertSee('Kuota habis')->assertSee(route('class-choice.show', $this->lead));
    }

    public function test_absent_child_can_choose_again(): void
    {
        $trials = app(Trials::class);
        $trials->approve($trial = $trials->request($this->lead, $this->slot, $this->parent), $this->staff);
        $next = TrialSlot::factory()->on('2027-01-02')->create();
        $this->travelTo('2026-12-30 18:00');
        $trials->markAbsent($trial, $this->staff);

        $this->actingAs($this->parent)->get($this->url())->assertSee('tidak hadir')->assertSee('Sabtu, 2 Jan')->assertDontSee('value="'.$this->slot->id.'"', false);
        $this->post($this->url('store'), ['trial_slot_id' => $next->id]);
        $this->assertSame(TrialStatus::Requested, $this->trial()->status);
    }

    public function test_lead_without_a_trial_step_goes_home(): void
    {
        $this->lead->update(['status' => LeadStatus::New]);
        $this->actingAs($this->parent)->get($this->url())->assertRedirect(route('parent.dashboard'));
    }

    public function test_report_has_every_part(): void
    {
        $html = app(TrialReport::class)->html($this->finish());

        foreach (['TRIAL', 'KIRA Academy', 'PT Tirta Widya Pradipta', 'Rani Contoh', 'SD kelas 2', 'Rabu, 30 Desember 2026', $this->slot->instructor->name,
            'Pemahaman materi dan konsep', 'Mahir', 'Sangat Mahir', 'Berkembang', 'Tahap Awal', 'Ketelitian', 'AI Fantasy Zoo (SD 1–3)', 'TRIAL-2026-0001'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('&lt;b&gt;servo&lt;/b&gt;', $html, 'Catatan tidak boleh menjadi HTML');
        $this->assertStringNotContainsStringIgnoringCase('widya.x', $html);
        $this->assertStringNotContainsString('AI Smart Life', $html, 'Orang tua melihat keputusan akhir saja');
    }

    public function test_report_is_a_private_pdf(): void
    {
        $trial = $this->finish();
        foreach ([$this->parent, $this->student, $this->staff, $this->slot->instructor, User::factory()->create(['role' => UserRole::Director])] as $user) {
            $response = $this->actingAs($user)->get(route('trial-report.show', $trial))->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
            $this->assertStringContainsString('private', $response->headers->get('cache-control'));
        }
        foreach ([UserRole::Parent, UserRole::Student, UserRole::Instructor] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('trial-report.show', $trial))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('trial-report.show', $trial))->assertRedirect(route('login'));
    }

    public function test_report_appears_only_after_it_is_issued(): void
    {
        $trials = app(Trials::class);
        $trial = $trials->request($this->lead, $this->slot, $this->parent);
        $this->actingAs($this->parent)->get(route('trial-report.show', $trial))->assertNotFound();
        $this->get('/orang-tua')->assertDontSee('Rapor trial');

        $this->lead->refresh();
        $trials->cancel($this->lead, $this->parent);
        $trial = $this->finish();
        $this->get('/orang-tua')->assertSee('Rapor trial')->assertSee(route('trial-report.show', $trial))->assertSee('Pilih jadwal kelas');
        $this->get($this->url())->assertSee('Unduh rapor trial');
        $this->actingAs($this->student)->get('/siswa')->assertSee(route('trial-report.show', $trial));
    }
}
