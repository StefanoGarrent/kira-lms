<?php

namespace App\Http\Requests;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRegistrationRequest extends FormRequest
{
    /** Pilihan "Kelas di sekolah". */
    public const GRADES = [
        'SD kelas 1', 'SD kelas 2', 'SD kelas 3', 'SD kelas 4', 'SD kelas 5', 'SD kelas 6',
        'SMP kelas 7', 'SMP kelas 8', 'SMP kelas 9',
        'SMA kelas 10', 'SMA kelas 11', 'SMA kelas 12',
    ];

    public const MIN_AGE = 5;

    public const MAX_AGE = 18;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'child_name' => ['required', 'string', 'max:100'],
            'child_birth_date' => [
                'required', 'date',
                'before_or_equal:'.now()->subYears(self::MIN_AGE)->toDateString(),
                'after:'.now()->subYears(self::MAX_AGE + 1)->toDateString(),
            ],
            'child_school' => ['required', 'string', 'max:150'],
            'child_grade' => ['required', Rule::in(self::GRADES)],
            'entry_class' => ['required', Rule::enum(EntryClass::class)],
            'parent_name' => ['required', 'string', 'max:100'],
            'parent_domicile' => ['required', 'string', 'max:150'],
            'parent_whatsapp' => ['required', 'string', 'max:25'],
            'child_email' => ['required', 'email', 'max:150', 'different:parent_email'],
            'parent_email' => ['required', 'email', 'max:150'],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'source_note' => ['nullable', 'string', 'max:150'],
            'referral_code' => ['nullable', 'string', 'max:30'],
            'consent' => ['accepted'],
            'website' => ['nullable'],
        ];
    }

    /** Email dirapikan (tanpa spasi, huruf kecil) supaya cek status dan buat akun cocok. */
    protected function prepareForValidation(): void
    {
        foreach (['child_email', 'parent_email'] as $field) {
            if (is_string($value = $this->input($field))) {
                $this->merge([$field => mb_strtolower(trim($value))]);
            }
        }
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $whatsapp = $this->input('parent_whatsapp');
                if (is_string($whatsapp) && $whatsapp !== '' && PhoneNumber::normalize($whatsapp) === null) {
                    $validator->errors()->add('parent_whatsapp', 'Nomor WhatsApp tidak valid.');
                }

                $source = is_string($this->input('source')) ? LeadSource::tryFrom($this->input('source')) : null;
                if ($source?->needsNote() && blank($this->input('source_note'))) {
                    $validator->errors()->add('source_note', $source === LeadSource::SchoolPartnership
                        ? 'Mohon tuliskan nama sekolahnya.'
                        : 'Mohon tuliskan dari mana Anda mengetahui KIRA.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Bagian ini wajib diisi.',
            'child_school.required' => 'Nama sekolah wajib diisi.',
            'parent_domicile.required' => 'Domisili wajib diisi.',
            'child_birth_date.before_or_equal' => 'Usia anak minimal '.self::MIN_AGE.' tahun.',
            'child_birth_date.after' => 'Usia anak maksimal '.self::MAX_AGE.' tahun.',
            'child_birth_date.date' => 'Tanggal lahir tidak valid.',
            'email' => 'Alamat email tidak valid.',
            'child_email.different' => 'Email anak harus berbeda dari email orang tua.',
            'consent.accepted' => 'Persetujuan penggunaan data wajib dicentang.',
            'in' => 'Pilihan tidak valid.',
            'enum' => 'Pilihan tidak valid.',
            'max' => 'Isian terlalu panjang.',
        ];
    }

    /** Kolom jebakan bot terisi. */
    public function isSpam(): bool
    {
        return filled($this->input('website'));
    }
}
