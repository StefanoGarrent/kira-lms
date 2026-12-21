<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

/** Kelola User hanya untuk Super Admin dan Manajer Akademik & Operasional (Sprint Review 2). Akun tidak dihapus, cukup dinonaktifkan. */
class UserPolicy
{
    private function manages(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::Admin, UserRole::OperationsManager);
    }

    public function viewAny(User $user): bool
    {
        return $this->manages($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->manages($user);
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
