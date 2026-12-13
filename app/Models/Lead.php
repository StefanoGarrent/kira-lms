<?php

namespace App\Models;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Calon siswa (CRM). */
class Lead extends Model
{
    /** @use HasFactory<\Database\Factories\LeadFactory> */
    use HasFactory;

    protected $fillable = [
        'child_name',
        'child_birth_date',
        'child_school',
        'child_grade',
        'entry_class',
        'parent_name',
        'parent_whatsapp',
        'parent_email',
        'source',
        'source_note',
        'consent_at',
        'status',
    ];

    protected $attributes = [
        'status' => 'baru',
    ];

    protected function casts(): array
    {
        return [
            'child_birth_date' => 'date',
            'consent_at' => 'datetime',
            'entry_class' => EntryClass::class,
            'source' => LeadSource::class,
            'status' => LeadStatus::class,
        ];
    }

    protected static function booted(): void
    {
        // Keterangan kanal hanya berlaku untuk "Kerja sama sekolah" dan "Lainnya".
        static::saving(function (Lead $lead) {
            if (! $lead->source?->needsNote()) {
                $lead->source_note = null;
            }
        });
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(LeadFollowUp::class)->latest('contacted_at');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNotIn('status', [LeadStatus::Enrolled->value, LeadStatus::Dropped->value]);
    }
}
