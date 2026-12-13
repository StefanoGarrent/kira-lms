<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Membuat akun Admin pertama dari INITIAL_ADMIN_EMAIL / INITIAL_ADMIN_PASSWORD bila belum ada pengguna.
 * Dipakai karena server produksi tidak punya SSH.
 */
class BootstrapAdmin extends Command
{
    protected $signature = 'kira:bootstrap-admin';

    protected $description = 'Buat akun Admin pertama dari .env bila tabel users masih kosong';

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Sudah ada pengguna; tidak ada yang dibuat.');

            return self::SUCCESS;
        }

        $email = config('kira.initial_admin_email');
        $password = config('kira.initial_admin_password');

        if (blank($email) || blank($password)) {
            $this->warn('INITIAL_ADMIN_EMAIL / INITIAL_ADMIN_PASSWORD kosong; tidak ada yang dibuat.');

            return self::SUCCESS;
        }

        User::create([
            'name' => 'Admin KIRA',
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->info("Admin pertama dibuat: {$email}");

        return self::SUCCESS;
    }
}
