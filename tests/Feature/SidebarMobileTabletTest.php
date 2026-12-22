<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sidebar di HP dan tablet (permintaan Stefano, 22 Des 2026):
 * tombol panah tutup di pojok kiri atas sidebar, dan di tablet sidebar yang ditutup
 * menyisakan deret ikon menu, bukan hilang seperti di HP.
 */
class SidebarMobileTabletTest extends TestCase
{
    use RefreshDatabase;

    public function test_drawer_has_close_arrow_button(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $html = $this->get('/panel')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-sidebar-close[^>]*>/',
            $html,
        );
        $this->assertStringContainsString('$store.sidebar.close()', $html);
        $this->assertStringContainsString('aria-label="Tutup menu"', $html);
    }

    public function test_tablet_rail_lists_menu_icons_for_super_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $html = $this->get('/panel')->assertOk()->getContent();

        $this->assertStringContainsString('data-tablet-rail', $html);
        $this->assertMatchesRegularExpression('/data-tablet-rail-item[^>]*href="'.preg_quote(LeadResource::getUrl('index'), '/').'"/', $html);
        $this->assertMatchesRegularExpression('/data-tablet-rail-item[^>]*href="'.preg_quote(UserResource::getUrl('index'), '/').'"/', $html);
        $this->assertStringContainsString('aria-label="Calon Siswa"', $html);
    }

    public function test_tablet_rail_follows_role_menus(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::BranchHead]));

        $html = $this->get('/panel')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-tablet-rail-item[^>]*href="'.preg_quote(LeadResource::getUrl('index'), '/').'"/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-tablet-rail-item[^>]*href="'.preg_quote(UserResource::getUrl('index'), '/').'"/', $html);
    }

    public function test_tablet_rail_marks_the_active_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $html = $this->get(LeadResource::getUrl('index'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/data-tablet-rail-item[^>]*href="'.preg_quote(LeadResource::getUrl('index'), '/').'"[^>]*aria-current="page"/',
            $html,
        );
    }
}
