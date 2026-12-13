<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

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

    public function test_instructor_cannot_open_staff_accounts(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Instructor]));

        $this->get(UserResource::getUrl('index'))->assertForbidden();
    }

    public function test_director_can_open_staff_accounts(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Director]));

        $this->get(UserResource::getUrl('index'))->assertOk();
    }
}
