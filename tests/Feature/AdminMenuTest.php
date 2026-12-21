<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_upcoming_menus(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get('/panel');

        foreach (['Jadwal Trial', 'Kelas & Kurikulum', 'Siswa', 'Presensi', 'Materi', 'Penilaian & Rapor', 'Laporan'] as $menu) {
            $response->assertSee($menu);
        }
    }

    public function test_upcoming_menu_page_says_coming_soon(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get('/panel/presensi')->assertOk()->assertSee('Segera hadir');
    }

    // Sprint Review 2 (21 Des 2026): Kepala Cabang hanya memegang menu Pendaftaran.
    public function test_branch_head_sees_only_registration_menus(): void
    {
        $head = User::factory()->create(['role' => UserRole::BranchHead]);

        $response = $this->actingAs($head)->get('/panel')->assertOk();

        $response->assertSee('Calon Siswa')->assertSee('Jadwal Trial');
        foreach (['Kelas &amp; Kurikulum', 'Presensi', 'Materi', 'Penilaian &amp; Rapor', 'Laporan', 'Kelola User'] as $menu) {
            $response->assertDontSee($menu, false);
        }
    }

    public function test_branch_head_cannot_open_other_menus_by_url(): void
    {
        $head = User::factory()->create(['role' => UserRole::BranchHead]);

        $this->actingAs($head)->get('/panel/jadwal-trial')->assertOk();
        $this->actingAs($head)->get('/panel/presensi')
            ->assertForbidden()
            ->assertSee('Menu ini bukan untuk peran Anda');
    }

    public function test_branch_head_can_approve_lead(): void
    {
        $head = User::factory()->create(['role' => UserRole::BranchHead]);
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);
        $this->actingAs($head);

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('approve')->table($lead))
            ->assertHasNoActionErrors();

        $this->assertSame(LeadStatus::Approved, $lead->refresh()->status);
    }
}
