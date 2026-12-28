<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\ChoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pilihan jadwal satu anak untuk satu semester. */
class ClassChoice extends Model
{
    use LogsActivity;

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

    public function loggedFields(): array
    {
        return [
            'status' => 'Status',
            'module_id' => 'Modul',
            'class_group_id' => 'Jadwal',
            'reason' => 'Alasan',
        ];
    }

    public function activityName(): string
    {
        return 'pilihan jadwal '.$this->childName();
    }

    public function activitySentence(string $event): ?string
    {
        if ($event === 'deleted' || ($event === 'updated' && ! $this->wasChanged(['status', 'class_group_id']))) {
            return null;
        }

        return match ($this->status) {
            ChoiceStatus::Pending => 'Memilih jadwal kelas untuk ',
            ChoiceStatus::Confirmed => $this->wasChanged('status') ? 'Mengonfirmasi jadwal kelas ' : 'Memindahkan jadwal kelas ',
            ChoiceStatus::Rejected => 'Menolak pilihan jadwal ',
            ChoiceStatus::Waitlisted => 'Memasukkan ke daftar tunggu: ',
        }.$this->childName();
    }

    private function childName(): string
    {
        return Lead::withTrashed()->find($this->lead_id)?->child_name ?? '-';
    }
}
