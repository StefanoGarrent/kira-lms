<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('status-check');
        RateLimiter::clear('login');
    }

    private function approvedLead(array $attributes = []): Lead
    {
        return Lead::factory()->create(array_merge([
            'child_name' => 'Rafi Pratama',
            'child_email' => 'rafi@example.com',
            'parent_name' => 'Sri Wahyuni',
            'parent_email' => 'sri@example.com',
            'status' => LeadStatus::Approved,
        ], $attributes));
    }

    private function checkStatus(string $email): void
    {
        $this->post('/status', ['email' => $email]);
    }

    private function createAccount(string $password = 'rahasia123'): \Illuminate\Testing\TestResponse
    {
        return $this->post('/akun/buat', ['password' => $password, 'password_confirmation' => $password]);
    }

    public function test_create_account_page_needs_status_check_first(): void
    {
        $this->get('/akun/buat')->assertRedirect(route('status.show'));
    }

    public function test_student_creates_account_and_lands_on_student_dashboard(): void
    {
        $lead = $this->approvedLead();
        $this->checkStatus('rafi@example.com');

        $this->get('/akun/buat')->assertOk()->assertSee('rafi@example.com')->assertSee('Siswa');
        $this->createAccount()->assertRedirect(route('student.dashboard'));

        $user = User::where('email', 'rafi@example.com')->first();
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertSame('Rafi Pratama', $user->name);
        $this->assertSame($user->id, $lead->fresh()->student_user_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_parent_account_is_linked_to_all_children(): void
    {
        $first = $this->approvedLead();
        $second = $this->approvedLead(['child_name' => 'Nadia', 'child_email' => 'nadia@example.com', 'status' => LeadStatus::New]);
        $this->checkStatus('sri@example.com');

        $this->createAccount()->assertRedirect(route('parent.dashboard'));

        $user = User::where('email', 'sri@example.com')->first();
        $this->assertSame(UserRole::Parent, $user->role);
        $this->assertSame($user->id, $first->fresh()->parent_user_id);
        $this->assertSame($user->id, $second->fresh()->parent_user_id);
    }

    public function test_cannot_create_account_when_not_approved(): void
    {
        $this->approvedLead(['status' => LeadStatus::New]);
        $this->checkStatus('rafi@example.com');

        $this->get('/akun/buat')->assertRedirect(route('status.show'));
        $this->createAccount()->assertRedirect(route('status.show'));
        $this->assertSame(0, User::count());
    }

    public function test_cannot_create_second_account_for_same_email(): void
    {
        $this->approvedLead();
        User::factory()->create(['email' => 'rafi@example.com', 'role' => UserRole::Student]);
        $this->checkStatus('rafi@example.com');

        $this->createAccount()->assertRedirect(route('status.show'));
        $this->assertSame(1, User::count());
    }

    public function test_password_must_be_confirmed_and_long_enough(): void
    {
        $this->approvedLead();
        $this->checkStatus('rafi@example.com');

        $this->post('/akun/buat', ['password' => 'pendek', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_student_can_log_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'rafi@example.com', 'role' => UserRole::Student, 'password' => 'rahasia123']);

        $this->get('/masuk')->assertOk();
        $this->post('/masuk', ['email' => 'RAFI@example.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/keluar')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_staff_login_redirects_to_panel(): void
    {
        User::factory()->create(['email' => 'admin@example.com', 'role' => UserRole::Admin, 'password' => 'rahasia123']);

        $this->post('/masuk', ['email' => 'admin@example.com', 'password' => 'rahasia123'])->assertRedirect('/panel');
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'rafi@example.com', 'role' => UserRole::Student, 'password' => 'rahasia123']);

        $this->post('/masuk', ['email' => 'rafi@example.com', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'rafi@example.com', 'role' => UserRole::Student, 'password' => 'rahasia123', 'is_active' => false]);

        $this->post('/masuk', ['email' => 'rafi@example.com', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['email' => 'rafi@example.com', 'password' => 'salah']);
        }

        $this->post('/masuk', ['email' => 'rafi@example.com', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_dashboards_require_login_and_matching_role(): void
    {
        $this->get('/siswa')->assertRedirect(route('login'));
        $this->get('/orang-tua')->assertRedirect(route('login'));

        $student = User::factory()->create(['role' => UserRole::Student]);
        $this->actingAs($student)->get('/orang-tua')->assertForbidden();
        $this->actingAs($student)->get('/siswa')->assertOk()->assertSee('Segera hadir');
    }

    public function test_parent_dashboard_lists_own_children_only(): void
    {
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $this->approvedLead(['child_name' => 'Rafi Pratama', 'parent_user_id' => $parent->id]);
        $this->approvedLead(['child_name' => 'Anak Orang Lain', 'child_email' => 'lain@example.com', 'parent_email' => 'lain.ortu@example.com']);

        $this->actingAs($parent)->get('/orang-tua')
            ->assertOk()
            ->assertSee('Rafi Pratama')
            ->assertDontSee('Anak Orang Lain');
    }
}
