<?php

namespace App\Http\Controllers\Portal\Concerns;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;

/** Halaman satu anak: hanya untuk orang tua atau siswa yang terhubung ke data itu. */
trait ServesFamily
{
    protected function isFamily(User $user, ?Lead $lead): bool
    {
        return $lead !== null && $user->is_active
            && (($user->hasRole(UserRole::Parent) && $lead->parent_user_id === $user->id)
                || ($user->hasRole(UserRole::Student) && $lead->student_user_id === $user->id));
    }

    protected function authorizeFamily(User $user, Lead $lead): void
    {
        abort_unless($this->isFamily($user, $lead), 403);
    }

    protected function homeRoute(User $user): string
    {
        return $user->hasRole(UserRole::Parent) ? 'parent.dashboard' : 'student.dashboard';
    }
}
