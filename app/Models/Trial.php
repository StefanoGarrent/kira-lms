<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\TrialAspect;
use App\Enums\TrialStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trial satu anak, dari pengajuan sampai penempatan. */
class Trial extends Model
{
    use LogsActivity;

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

    public function loggedFields(): array
    {
        return [
            'status' => 'Status',
            'trial_slot_id' => 'Jadwal trial',
            'reason' => 'Alasan',
            ...collect(TrialAspect::cases())->mapWithKeys(fn (TrialAspect $a) => [$a->column() => $a->label()])->all(),
            'recommended_module_id' => 'Modul yang disarankan',
            'placed_module_id' => 'Modul yang ditetapkan',
            'report_number' => 'Nomor rapor',
        ];
    }

    public function activityName(): string
    {
        return 'trial '.$this->childName();
    }

    public function activitySentence(string $event): ?string
    {
        if ($event === 'deleted') {
            return 'Membatalkan trial '.$this->childName();
        }
        if ($event === 'updated' && ! $this->wasChanged(['status', 'trial_slot_id'])) {
            return null;
        }

        return match ($this->status) {
            TrialStatus::Requested => 'Mengajukan trial untuk ',
            TrialStatus::Scheduled => 'Menjadwalkan trial ',
            TrialStatus::Absent => 'Menandai tidak hadir trial: ',
            TrialStatus::Assessed => 'Mengirim penilaian trial ',
            TrialStatus::Done => 'Menetapkan modul dan menerbitkan rapor trial ',
            TrialStatus::Rejected => 'Menolak trial ',
        }.$this->childName();
    }

    private function childName(): string
    {
        return Lead::withTrashed()->find($this->lead_id)?->child_name ?? '-';
    }
}
