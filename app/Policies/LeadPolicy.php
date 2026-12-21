<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * Rilis 1a: semua staf aktif boleh melihat, menambah, dan mengubah calon siswa.
 * Hak akses rinci per peran menyusul di Sprint 4 (PB-07).
 * Sprint 2: calon siswa boleh dihapus (bisa dipulihkan, tercatat penghapusnya); tidak dihapus permanen.
 */
class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessPanel(filament()->getCurrentOrDefaultPanel());
    }

    public function view(User $user, Lead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Lead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Lead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function restore(User $user, Lead $lead): bool
    {
        return $this->viewAny($user);
    }

    public function restoreAny(User $user): bool
    {
        return $this->viewAny($user);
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
