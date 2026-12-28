<?php

namespace App\Models;

use App\Enums\TrialAspect;
use App\Enums\TrialStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trial satu anak, dari pengajuan sampai penempatan. */
class Trial extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => TrialStatus::class,
            'preferred_days' => 'array',
            'decided_at' => 'datetime',
            'assessed_at' => 'datetime',
            'placed_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TrialSlot::class, 'trial_slot_id');
    }

    public function recommendedModule(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'recommended_module_id');
    }

    public function placedModule(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'placed_module_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    /** Hari yang bisa, misalnya "Senin dan Kamis". */
    public function preferredDaysLabel(): string
    {
        return collect($this->preferred_days)->map(fn ($day) => ClassGroup::DAYS[$day] ?? null)->filter()->join(', ', ' dan ');
    }

    /** @return list<array{label: string, score: ?int, grade: ?string}> */
    public function results(): array
    {
        return array_map(fn (TrialAspect $aspect) => [
            'label' => $aspect->label(),
            'score' => $score = $this->{$aspect->column()},
            'grade' => TrialAspect::GRADES[$score] ?? null,
        ], TrialAspect::cases());
    }
}
