<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/panel')->assertRedirect('/panel/login');
    }

    public static function staffRoles(): array
    {
        return [
            'direktur' => [UserRole::Director],
            'manajer operasional' => [UserRole::OperationsManager],
            'admin' => [UserRole::Admin],
            'instruktur' => [UserRole::Instructor],
        ];
    }

    #[DataProvider('staffRoles')]
    public function test_active_staff_can_open_panel(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get('/panel')->assertOk();
    }

    public static function nonStaffRoles(): array
    {
        return [
            'siswa' => [UserRole::Student],
            'orang tua' => [UserRole::Parent],
        ];
    }

    #[DataProvider('nonStaffRoles')]
    public function test_non_staff_cannot_open_panel(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get('/panel')->assertForbidden();
    }

    public function test_inactive_staff_cannot_open_panel(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin, 'is_active' => false]);

        $this->actingAs($user)->get('/panel')->assertForbidden();
    }

    public function test_user_inserted_without_role_cannot_open_panel(): void
    {
        $id = \Illuminate\Support\Facades\DB::table('users')->insertGetId([
            'name' => 'Tanpa Peran',
            'email' => 'tanpa-peran@example.com',
            'password' => bcrypt('rahasia-123456'),
        ]);

        $this->actingAs(User::find($id))->get('/panel')->assertForbidden();
    }

    public function test_role_labels_are_indonesian(): void
    {
        $this->assertSame('Manajer Operasional', UserRole::OperationsManager->label());
        $this->assertTrue(UserRole::Instructor->isStaff());
        $this->assertFalse(UserRole::Parent->isStaff());
    }
}
