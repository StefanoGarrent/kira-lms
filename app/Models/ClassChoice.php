<?php

namespace App\Models;

use App\Enums\ChoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pilihan jadwal satu anak untuk satu semester. */
class ClassChoice extends Model
{
    protected $fillable = [
        'lead_id', 'semester_id', 'module_id', 'class_group_id', 'status', 'reason', 'chosen_by', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['status' => ChoiceStatus::class, 'decided_at' => 'datetime'];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
