<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapAdminTest extends TestCase
{
    use RefreshDatabase;

    private function setInitialAdmin(?string $email, ?string $password): void
    {
        config(['kira.initial_admin_email' => $email, 'kira.initial_admin_password' => $password]);
    }

    public function test_creates_first_admin_when_no_users_exist(): void
    {
        $this->setInitialAdmin('admin@academykira.com', 'rahasia-sementara-123');

        $this->artisan('kira:bootstrap-admin')->assertExitCode(0);

        $this->assertSame(1, User::count());
        $admin = User::first();
        $this->assertSame('admin@academykira.com', $admin->email);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('rahasia-sementara-123', $admin->password));
    }

    public function test_does_nothing_when_users_already_exist(): void
    {
        $this->setInitialAdmin('admin@academykira.com', 'rahasia-sementara-123');
        $this->artisan('kira:bootstrap-admin');

        $this->artisan('kira:bootstrap-admin')->assertExitCode(0);

        $this->assertSame(1, User::count());
    }

    public function test_does_nothing_when_env_is_empty(): void
    {
        $this->setInitialAdmin(null, null);

        $this->artisan('kira:bootstrap-admin')->assertExitCode(0);

        $this->assertSame(0, User::count());
    }
}
