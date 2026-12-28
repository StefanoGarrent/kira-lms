<?php

namespace App\Policies;

use App\Actions\ClassChoices;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;

/**
 * Hak akses calon siswa (PB-07, 28 Des 2026): Super Admin, Manajer A&O, dan Kepala Cabang mengelola;
 * Direktur melihat dan mengoreksi isi data tanpa mengambil keputusan; Instruktur tidak memegang data ini.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->decide($user) || ($user->is_active && $user->hasRole(UserRole::Director));
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->decide($user);
    }

    /** Menyetujui, menolak, mengganti status, dan mencatat tindak lanjut. */
    public function decide(User $user): bool
    {
        return ClassChoices::canDecide($user);
    }

    /** Siswa resmi tidak dihapus, hanya ditandai berhenti dari menu Siswa. */
    public function delete(User $user, Lead $lead): bool
    {
        return $this->decide($user) && $lead->student === null;
    }

    public function deleteAny(User $user): bool
    {
        return $this->decide($user);
    }

    public function restore(User $user, Lead $lead): bool
    {
        return $this->decide($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->decide($user);
    }

    /** Data tidak pernah dihapus permanen dari panel. */
    public function forceDelete(User $user, Lead $lead): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
