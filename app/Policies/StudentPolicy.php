<?php

namespace App\Policies;

use App\Actions\Students;
use App\Enums\UserRole;
use App\Models\Student;
use App\Models\User;

/** Siswa resmi (PB-07): Super Admin dan Manajer A&O mengelola, Direktur mengoreksi, Instruktur melihat siswa kelasnya. */
class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->update($user) || ($user->is_active && $user->hasRole(UserRole::Instructor));
    }

    public function view(User $user, Student $student): bool
    {
        return $this->update($user)
            || ($user->is_active && $user->hasRole(UserRole::Instructor) && Student::taughtBy($user)->whereKey($student->id)->exists());
    }

    /** Juga syarat melihat kontak keluarga. */
    public function update(User $user, ?Student $student = null): bool
    {
        return $this->manage($user) || ($user->is_active && $user->hasRole(UserRole::Director));
    }

    /** Menandai berhenti dan membuka lagi. */
    public function manage(User $user): bool
    {
        return Students::canManage($user);
    }

    /** Siswa hanya ada lewat konfirmasi jadwal, dan tidak pernah dihapus. */
    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Student $student): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
