<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Widgets\LeadStatsOverview;
use App\Models\Lead;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Tampilan panel Admin bergaya KIRA (disetujui Stefano, 21 Des 2026). */
class AdminLookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
    }

    public function test_panel_uses_kira_theme_and_collapsible_sidebar(): void
    {
        $panel = Filament::getPanel('panel');

        $this->assertContains('resources/css/filament/panel/theme.css', (array) $panel->getViteTheme());
        $this->assertTrue($panel->isSidebarCollapsibleOnDesktop());
    }

    public function test_stats_show_waiting_approved_rejected_and_this_week(): void
    {
        Lead::factory()->count(3)->create(['status' => LeadStatus::New]);
        Lead::factory()->count(2)->create(['status' => LeadStatus::Approved]);
        Lead::factory()->create(['status' => LeadStatus::Rejected]);
        Lead::factory()->create(['status' => LeadStatus::Approved, 'created_at' => now()->subWeeks(3)]);

        Livewire::test(LeadStatsOverview::class)
            ->assertSeeInOrder(['Menunggu persetujuan', '3', 'Disetujui', '3', 'Ditolak', '1', 'Pendaftar 7 hari terakhir', '6']);
    }

    public function test_status_tabs_filter_the_table(): void
    {
        $new = Lead::factory()->create(['status' => LeadStatus::New]);
        $approved = Lead::factory()->create(['status' => LeadStatus::Approved]);
        $rejected = Lead::factory()->create(['status' => LeadStatus::Rejected]);

        Livewire::test(ListLeads::class)
            ->assertSee(['Semua', 'Menunggu', 'Disetujui', 'Ditolak'])
            ->set('activeTab', 'menunggu')
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$approved, $rejected])
            ->set('activeTab', 'ditolak')
            ->assertCanSeeTableRecords([$rejected])
            ->assertCanNotSeeTableRecords([$new, $approved]);
    }

    public function test_leads_list_shows_stats_above_table(): void
    {
        $this->get('/panel/leads')->assertOk()->assertSee('Menunggu persetujuan');
    }
}
