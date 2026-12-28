<?php

namespace App\Models;

use App\Enums\StudentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Siswa resmi: nomor induk dan statusnya. Nama, sekolah, dan kontak tetap di data pendaftaran (Lead). */
class Student extends Model
{
    protected $fillable = [
        'lead_id', 'number', 'year', 'sequence', 'status', 'joined_at', 'left_at', 'left_reason', 'last_class',
    ];

    protected function casts(): array
    {
        return ['status' => StudentStatus::class, 'joined_at' => 'datetime', 'left_at' => 'datetime'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class)->withTrashed();
    }

    public function isActive(): bool
    {
        return $this->status === StudentStatus::Active;
    }
}
