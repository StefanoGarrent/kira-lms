<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
