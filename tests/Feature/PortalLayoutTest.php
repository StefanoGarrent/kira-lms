<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Susunan tampilan (keputusan Stefano, 17 Des 2026): menu di sidebar kiri, laci menu di HP, kotak "Langkah berikutnya". */
class PortalLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_has_sidebar_menu_and_next_step(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Rafi Pratama']);
        Lead::factory()->create(['status' => LeadStatus::Approved, 'student_user_id' => $student->id]);

        $this->actingAs($student)->get('/siswa')
            ->assertOk()
            ->assertSee('data-portal-sidebar', false)
            ->assertSee('data-portal-drawer', false)
            ->assertSee('popovertarget="portal-drawer"', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSeeInOrder(['Beranda', 'Jadwal', 'Materi', 'Presensi', 'Tugas &amp; Karya', 'Rapor'], false)
            ->assertSee('Langkah berikutnya')
            ->assertSee('19 Januari 2027');
    }

    public function test_parent_dashboard_has_sidebar_menu_and_next_step(): void
    {
        $parent = User::factory()->create(['role' => UserRole::Parent]);

        $this->actingAs($parent)->get('/orang-tua')
            ->assertOk()
            ->assertSee('data-portal-sidebar', false)
            ->assertSeeInOrder(['Beranda', 'Jadwal Anak', 'Presensi', 'Rapor', 'Portofolio'], false)
            ->assertSee('Langkah berikutnya');
    }

    public function test_profile_menu_sits_in_top_header_with_role_and_logout(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student, 'name' => 'Rafi Pratama']);

        $html = $this->actingAs($student)->get('/siswa')->assertOk()->getContent();

        $header = str($html)->after('<header')->before('</header>');
        $this->assertStringContainsString('data-profile-menu', $header);
        $this->assertStringContainsString('Rafi Pratama', $header);
        $this->assertStringContainsString('Siswa', $header);
        $this->assertStringContainsString(route('logout'), $header);

        $sidebar = str($html)->after('data-portal-sidebar')->before('</aside>');
        $this->assertStringNotContainsString(route('logout'), $sidebar);
    }

    public function test_login_page_has_brand_art_panel_and_form(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-login-art', false)
            ->assertSeeInOrder(['Selamat datang', 'Masuk ke akun Anda', 'Email', 'Kata sandi'], false)
            ->assertSee(route('login.store'), false)
            ->assertSee(route('status.show'), false);
    }

    public function test_guest_pages_show_public_links_not_portal_menu(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertDontSee('data-portal-sidebar', false)
            ->assertDontSee('data-portal-drawer', false)
            ->assertSee('data-public-nav', false)
            ->assertSee(route('login'), false);
    }

    public function test_student_opening_panel_sees_friendly_forbidden_page(): void
    {
        $student = User::factory()->create(['role' => UserRole::Student]);

        $this->actingAs($student)->get('/panel')
            ->assertForbidden()
            ->assertSee('khusus staf')
            ->assertSee(route('student.dashboard'), false);
    }
}
