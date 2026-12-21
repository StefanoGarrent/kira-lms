<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\Auth\GantiKataSandi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Ganti kata sandi sendiri untuk semua pengguna (permintaan Stefano, 22 Des 2026). */
class PasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    private function user(UserRole $role): User
    {
        return User::factory()->create(['role' => $role, 'password' => 'sandi-lama-123']);
    }

    public function test_profile_menu_links_to_change_password(): void
    {
        $this->actingAs($this->user(UserRole::Student))
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Ganti kata sandi')
            ->assertSee(route('password.edit'), false);
    }

    public function test_change_password_page_has_three_fields(): void
    {
        $this->actingAs($this->user(UserRole::Parent))
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Kata sandi sekarang')
            ->assertSee('Kata sandi baru')
            ->assertSee('Ulangi kata sandi baru')
            ->assertSee('data-password-art', false)
            ->assertSee('Keamanan akun');
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('password.edit'))->assertRedirect(route('login'));
    }

    public function test_student_changes_password_and_stays_logged_in(): void
    {
        $user = $this->user(UserRole::Student);

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'sandi-lama-123',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diganti.');

        $this->assertTrue(Hash::check('sandi-baru-456', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('password.edit'))->assertOk();
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->user(UserRole::Parent);

        $this->actingAs($user)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'current_password' => 'salah-sekali-1',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors(['current_password' => 'Kata sandi sekarang tidak cocok.']);

        $this->assertTrue(Hash::check('sandi-lama-123', $user->fresh()->password));
    }

    public function test_new_password_needs_eight_characters_and_matching_confirmation(): void
    {
        $user = $this->user(UserRole::Student);

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'sandi-lama-123',
                'password' => 'pendek',
                'password_confirmation' => 'beda',
            ])
            ->assertSessionHasErrors(['password']);

        $this->assertTrue(Hash::check('sandi-lama-123', $user->fresh()->password));
    }

    public function test_staff_user_menu_offers_change_password(): void
    {
        $this->actingAs($this->user(UserRole::BranchHead))
            ->get('/panel')
            ->assertOk()
            ->assertSee('Ganti kata sandi');

        $this->get(GantiKataSandi::getUrl())
            ->assertOk()
            ->assertSee('data-password-art', false)
            ->assertSee('Keamanan akun');
    }

    public function test_staff_changes_password_in_panel(): void
    {
        $user = $this->user(UserRole::Instructor);
        $this->actingAs($user);

        Livewire::test(GantiKataSandi::class)
            ->assertFormFieldDoesNotExist('email')
            ->assertFormFieldDoesNotExist('name')
            ->fillForm([
                'currentPassword' => 'sandi-lama-123',
                'password' => 'sandi-baru-456',
                'passwordConfirmation' => 'sandi-baru-456',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('sandi-baru-456', $user->fresh()->password));
    }

    public function test_staff_wrong_current_password_is_rejected_in_panel(): void
    {
        $user = $this->user(UserRole::Admin);
        $this->actingAs($user);

        Livewire::test(GantiKataSandi::class)
            ->fillForm([
                'currentPassword' => 'salah-sekali-1',
                'password' => 'sandi-baru-456',
                'passwordConfirmation' => 'sandi-baru-456',
            ])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        $this->assertTrue(Hash::check('sandi-lama-123', $user->fresh()->password));
    }
}
