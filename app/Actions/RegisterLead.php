<?php

namespace App\Actions;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Menyimpan pendaftaran calon siswa. Pendaftaran ulang anak yang sama (WA orang tua + nama anak sama,
 * masih aktif) memperbarui data lama alih-alih membuat baris ganda.
 */
class RegisterLead
{
    /** Detik maksimal menunggu kiriman lain untuk anak yang sama selesai diproses. */
    public const LOCK_WAIT_SECONDS = 5;

    public static function lockKey(string $whatsapp, string $childName): string
    {
        return 'register-lead:'.$whatsapp.':'.md5(Str::lower(Str::squish($childName)));
    }

    /**
     * Kiriman bersamaan untuk anak yang sama (klik ganda, kirim ulang di sinyal lambat) diproses satu per satu,
     * sehingga kiriman kedua menemukan data pertama dan memperbaruinya.
     */
    public function handle(array $validated): Lead
    {
        $whatsapp = PhoneNumber::normalize($validated['parent_whatsapp']);

        return Cache::lock(self::lockKey($whatsapp, $validated['child_name']), 30)
            ->block(self::LOCK_WAIT_SECONDS, fn () => $this->store($validated));
    }

    /**
     * Versi untuk formulir publik: bila kiriman lain untuk anak yang sama masih diproses terlalu lama,
     * kiriman ini dilewati (data pertama yang dipakai). Mengembalikan null dalam kasus itu.
     */
    public function handleOrSkip(array $validated): ?Lead
    {
        try {
            return $this->handle($validated);
        } catch (LockTimeoutException) {
            return null;
        }
    }

    private function store(array $validated): Lead
    {
        $whatsapp = PhoneNumber::normalize($validated['parent_whatsapp']);
        $childName = Str::squish($validated['child_name']);

        $attributes = [
            'child_name' => $childName,
            'child_birth_date' => $validated['child_birth_date'],
            'child_school' => Str::squish($validated['child_school']),
            'child_grade' => $validated['child_grade'],
            'entry_class' => $validated['entry_class'],
            'parent_name' => Str::squish($validated['parent_name']),
            'parent_domicile' => Str::squish($validated['parent_domicile']),
            'parent_whatsapp' => $whatsapp,
            'child_email' => $validated['child_email'] ?? null,
            'parent_email' => $validated['parent_email'] ?? null,
            'source' => $validated['source'],
            'source_note' => $validated['source_note'] ?? null,
            'consent_at' => now(),
        ];

        // Daftar ulang tanpa kode tidak menghapus kode yang sudah tercatat.
        if (filled($validated['referral_code'] ?? null)) {
            $attributes['referral_code'] = $validated['referral_code'];
        }

        $existing = Lead::active()
            ->where('parent_whatsapp', $whatsapp)
            ->whereRaw('LOWER(child_name) = ?', [Str::lower($childName)])
            ->first();

        if ($existing) {
            // Daftar ulang setelah ditolak: diperiksa lagi dari awal.
            if ($existing->status === LeadStatus::Rejected) {
                $attributes += ['status' => LeadStatus::New, 'rejection_reason' => null];
            }
            $existing->update($attributes);

            return $existing;
        }

        return Lead::create($attributes + ['status' => LeadStatus::New]);
    }
}
