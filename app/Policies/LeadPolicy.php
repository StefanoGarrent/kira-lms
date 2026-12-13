<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

/**
 * Rilis 1a: semua staf aktif boleh melihat, menambah, dan mengubah calon siswa.
 * Hak akses rinci per peran menyusul di Sprint 2 (PB-07).
 * Calon siswa tidak dihapus; status "Tidak lanjut" dipakai sebagai gantinya.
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
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
