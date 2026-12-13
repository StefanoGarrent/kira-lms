<?php

namespace App\Actions;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;

/**
 * Menyimpan pendaftaran calon siswa. Pendaftaran ulang anak yang sama (WA orang tua + nama anak sama,
 * masih aktif) memperbarui data lama alih-alih membuat baris ganda.
 */
class RegisterLead
{
    public function handle(array $validated): Lead
    {
        $whatsapp = PhoneNumber::normalize($validated['parent_whatsapp']);
        $childName = Str::squish($validated['child_name']);

        $attributes = [
            'child_name' => $childName,
            'child_birth_date' => $validated['child_birth_date'],
            'child_school' => $validated['child_school'] ?? null,
            'child_grade' => $validated['child_grade'],
            'entry_class' => $validated['entry_class'],
            'parent_name' => Str::squish($validated['parent_name']),
            'parent_whatsapp' => $whatsapp,
            'parent_email' => $validated['parent_email'] ?? null,
            'source' => $validated['source'],
            'source_note' => $validated['source_note'] ?? null,
            'consent_at' => now(),
        ];

        $existing = Lead::active()
            ->where('parent_whatsapp', $whatsapp)
            ->whereRaw('LOWER(child_name) = ?', [Str::lower($childName)])
            ->first();

        if ($existing) {
            $existing->update($attributes);

            return $existing;
        }

        return Lead::create($attributes + ['status' => LeadStatus::New]);
    }
}
