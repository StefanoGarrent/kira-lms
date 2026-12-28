<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\User;

/** Kelas dikelola Super Admin dan Manajer A&O; Direktur dan Instruktur hanya melihat. */
class ClassGroupPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->manages($user) || ($user->is_active && $user->hasRole(UserRole::Director, UserRole::Instructor));
    }

    public function create(User $user): bool
    {
        return $this->manages($user);
    }

    public function update(User $user, ClassGroup $group): bool
    {
        return $this->manages($user);
    }

    public function delete(User $user, ClassGroup $group): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return $user->is_active && $user->hasRole(UserRole::Admin, UserRole::OperationsManager);
    }
}
