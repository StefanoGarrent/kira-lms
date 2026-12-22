<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Menu Kelola User (Sprint Review 2, 21 Des 2026): semua akun, dikelola Super Admin dan Manajer Akademik & Operasional. */
class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_instructor_account(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Rina Instruktur',
                'email' => 'rina@academykira.com',
                'role' => UserRole::Instructor->value,
                'is_active' => true,
                'password' => 'sandi-awal-rina-123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'rina@academykira.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Instructor, $user->role);
    }

    public function test_new_accounts_are_staff_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Bu Kepala',
                'email' => 'kepala@academykira.com',
                'role' => UserRole::BranchHead->value,
                'is_active' => true,
                'password' => 'sandi-awal-kepala-1',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Siswa Manual',
                'email' => 'siswa-manual@example.com',
                'role' => UserRole::Student->value,
                'is_active' => true,
                'password' => 'sandi-awal-siswa-1',
            ])
            ->call('create')
            ->assertHasFormErrors(['role']);

        $this->assertDatabaseMissing('users', ['email' => 'siswa-manual@example.com']);
    }

    public static function managers(): array
    {
        return [
            'super admin' => [UserRole::Admin],
            'manajer akademik & operasional' => [UserRole::OperationsManager],
        ];
    }

    #[DataProvider('managers')]
    public function test_managers_can_open_user_management(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(UserResource::getUrl('index'))->assertOk()->assertSee('Kelola User');
    }

    public static function nonManagers(): array
    {
        return [
            'direktur' => [UserRole::Director],
            'kepala cabang' => [UserRole::BranchHead],
            'instruktur' => [UserRole::Instructor],
        ];
    }

    #[DataProvider('nonManagers')]
    public function test_other_staff_cannot_open_user_management(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(UserResource::getUrl('index'))->assertForbidden();
    }

    public function test_list_includes_students_and_parents_and_filters_by_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $student = User::factory()->create(['role' => UserRole::Student]);
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $instructor = User::factory()->create(['role' => UserRole::Instructor]);

        Livewire::test(ListUsers::class)
            ->assertCanSeeTableRecords([$student, $parent, $instructor])
            ->filterTable('role', UserRole::Student->value)
            ->assertCanSeeTableRecords([$student])
            ->assertCanNotSeeTableRecords([$parent, $instructor]);
    }

    public function test_manager_edits_student_account_but_not_its_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::OperationsManager]));
        $student = User::factory()->create(['role' => UserRole::Student, 'is_active' => true]);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm([
                'name' => 'Nama Baru Siswa',
                'is_active' => false,
                'password' => 'sandi-baru-siswa-9',
                'role' => UserRole::Admin->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $student->refresh();
        $this->assertSame('Nama Baru Siswa', $student->name);
        $this->assertFalse($student->is_active);
        $this->assertTrue(Hash::check('sandi-baru-siswa-9', $student->password));
        $this->assertSame(UserRole::Student, $student->role);
    }
}
