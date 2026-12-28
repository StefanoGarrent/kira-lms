<?php

namespace Tests\Feature;

use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Support\KiraAvatarProvider;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Beranda siswa/orang tua, halaman Segera hadir, dan penyeragaman kecil (mockup disetujui Stefano, 22 Des 2026). */
class PortalHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_home_has_banner_and_journey(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Rafi Pratama']);
        Lead::factory()->create(['status' => LeadStatus::Approved, 'student_user_id' => $student->id, 'entry_class' => EntryClass::SmartLife]);

        $this->actingAs($student)->get('/siswa')->assertOk()
            ->assertSee('data-portal-banner', false)
            ->assertSee('Halo, Rafi!')
            ->assertSee('AI Smart Life (SD 4–6)')
            ->assertSeeInOrder(['Perjalananmu di KIRA', 'Pendaftaran disetujui', 'Akun LMS dibuat', 'Pembagian kelas', 'Tentukan dulu: ikut trial atau tidak', 'Kelas pertama', '11 Januari 2027']);
    }

    public function test_journey_marks_only_finished_steps(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);
        $done = fn (Lead $lead) => collect($lead->journey())->where('done', true)->pluck('label')->all();

        $this->assertSame(['Pendaftaran disetujui', 'Akun LMS dibuat'], $done(Lead::factory()->create(['status' => LeadStatus::Approved, 'student_user_id' => $student->id])));
        $this->assertSame(['Pendaftaran disetujui'], $done(Lead::factory()->create(['status' => LeadStatus::Approved])));
    }

    /** Pendaftaran yang belum disetujui, ditolak, atau berhenti tidak menjanjikan pembagian kelas. */
    public function test_journey_stops_when_registration_is_not_approved(): void
    {
        foreach ([[LeadStatus::New, 'Sedang diperiksa admin'], [LeadStatus::Rejected, 'Ditolak'], [LeadStatus::Dropped, 'Tidak dilanjutkan']] as [$status, $note]) {
            $journey = Lead::factory()->create(['status' => $status])->journey();

            $this->assertCount(1, $journey);
            $this->assertFalse($journey[0]['done']);
            $this->assertSame($note, $journey[0]['note']);
        }
    }

    public function test_parent_home_shows_a_card_for_each_child(): void
    {
        $parent = User::factory()->create(['role' => UserRole::Parent, 'name' => 'Ratna Pratama']);
        Lead::factory()->create(['child_name' => 'Rafi Pratama', 'status' => LeadStatus::Enrolled, 'parent_user_id' => $parent->id]);
        Lead::factory()->create(['child_name' => 'Sari Pratama', 'status' => LeadStatus::Approved, 'parent_user_id' => $parent->id]);

        $html = $this->actingAs($parent)->get('/orang-tua')->assertOk()
            ->assertSee('data-portal-banner', false)
            ->assertSeeInOrder(['Halo, Ratna Pratama', 'Rafi Pratama', 'Terdaftar', 'Sari Pratama', 'Disetujui'])
            ->getContent();

        $this->assertSame(2, substr_count($html, 'data-child-card'));
    }

    public function test_parent_without_children_sees_a_hint(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Parent]))
            ->get('/orang-tua')->assertOk()->assertSee('Belum ada data anak yang terhubung.');
    }

    public function test_every_upcoming_menu_lists_its_features_and_sprint(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        foreach ([
            'siswa' => ['Nomor induk', 'Sprint 4'],
            'presensi' => ['Hadir, Izin, Sakit, dan Alpa', 'Sprint 5'],
            'materi' => ['Ringan dibuka dari HP', 'Sprint 5'],
            'penilaian-rapor' => ['Rapor PDF dengan kode QR', 'Sprint 5 dan 6'],
            'laporan' => ['Jumlah calon siswa per kanal', 'Sprint 3'],
        ] as $slug => [$feature, $sprint]) {
            $this->get("/panel/$slug")->assertOk()
                ->assertSee('data-coming-soon', false)
                ->assertSeeInOrder(['Sedang disiapkan', $feature, "Rencana: $sprint"]);
        }
    }

    public function test_status_colour_is_shared_by_table_and_detail(): void
    {
        $this->assertSame('warning', LeadStatus::New->color());
        $this->assertSame('danger', LeadStatus::Rejected->color());

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);
        $html = Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])->html();
        $this->assertMatchesRegularExpression('/fi-badge[^"]*fi-color-warning|fi-color-warning[^"]*fi-badge/', $html);
    }

    /** Avatar dan isi menu profil sama untuk siswa, orang tua, dan staf. */
    public function test_profile_menu_looks_the_same_for_everyone(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Rafi Pratama', 'email' => 'rafi@example.com']);
        $staff = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Rina Admin', 'email' => 'rina@example.com']);

        $this->actingAs($student)->get('/siswa')->assertSee((new KiraAvatarProvider)->get($student), false);
        $this->actingAs($staff)->get('/akun/kata-sandi')->assertSee((new KiraAvatarProvider)->get($staff), false);
        $this->actingAs($staff)->get('/panel')->assertSee('kira-profile-header', false)->assertSee('rina@example.com');
    }

    /** Setelah modul ditetapkan, Beranda menampilkan kelas itu, bukan lagi minat di formulir (28 Des 2026). */
    public function test_home_shows_the_placed_class_instead_of_the_first_interest(): void
    {
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $lead = Lead::factory()->create(['status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::Undecided, 'parent_user_id' => $parent->id, 'student_user_id' => $student->id]);

        $this->actingAs($parent)->get('/orang-tua')->assertSee('Belum tahu, mohon disarankan');
        $this->actingAs($student)->get('/siswa')->assertSee('Kelas yang kamu minati: Belum tahu');

        $lead->update(['placement_class' => EntryClass::FantasyZoo]);
        $this->actingAs($parent)->get('/orang-tua')->assertSee('AI Fantasy Zoo (SD 1–3)')->assertDontSee('Belum tahu');
        $this->actingAs($student)->get('/siswa')->assertSee('Kelasmu: AI Fantasy Zoo (SD 1–3)')->assertDontSee('Kelas yang kamu minati');
    }
}
