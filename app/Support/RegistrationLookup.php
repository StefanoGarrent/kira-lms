<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Mencari pendaftaran dari email yang diisi di formulir. Email anak → akun Siswa (satu anak);
 * email orang tua → akun Orang tua (semua anaknya).
 */
class RegistrationLookup
{
    /** @param Collection<int, Lead> $leads */
    private function __construct(
        public readonly string $email,
        public readonly ?UserRole $role,
        public readonly Collection $leads,
    ) {}

    public static function for(string $email): self
    {
        $email = Str::lower(trim($email));

        $child = Lead::where('child_email', $email)->latest()->first();
        if ($child) {
            return new self($email, UserRole::Student, collect([$child]));
        }

        $children = Lead::where('parent_email', $email)->latest()->get();

        return new self($email, $children->isEmpty() ? null : UserRole::Parent, $children);
    }

    public function found(): bool
    {
        return $this->role !== null;
    }

    public function hasAccount(): bool
    {
        return User::where('email', $this->email)->exists();
    }

    /** Boleh membuat akun: minimal satu pendaftaran sudah disetujui dan email belum punya akun. */
    public function canCreateAccount(): bool
    {
        return $this->found()
            && ! $this->hasAccount()
            && $this->leads->contains(fn (Lead $lead) => $lead->status->allowsAccount());
    }

    /** Nama pemilik akun: nama anak untuk Siswa, nama orang tua untuk Orang tua. */
    public function accountName(): string
    {
        $lead = $this->leads->first();

        return $this->role === UserRole::Student ? $lead->child_name : $lead->parent_name;
    }

    public function linkTo(User $user): void
    {
        $column = $this->role === UserRole::Student ? 'student_user_id' : 'parent_user_id';
        $key = $this->role === UserRole::Student ? 'child_email' : 'parent_email';

        Lead::where($key, $this->email)->update([$column => $user->id]);
    }
}
