<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\ChoiceStatus;
use App\Enums\StudentStatus;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Siswa resmi: nomor induk dan statusnya. Nama, sekolah, dan kontak tetap di data pendaftaran (Lead). */
class Student extends Model
{
    use LogsActivity;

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

    /** Siswa yang punya kelas terkonfirmasi semester ini, dengan syarat kelas tertentu. */
    public function scopeInConfirmedClass(Builder $query, Closure $class): void
    {
        $query->whereHas('lead.classChoice', fn (Builder $q) => $q
            ->where('status', ChoiceStatus::Confirmed)->whereHas('classGroup', $class));
    }

    public function scopeTaughtBy(Builder $query, User $instructor): void
    {
        $query->inConfirmedClass(fn (Builder $class) => $class->where('instructor_id', $instructor->id));
    }

    /** @return list<array{string, CarbonInterface}> Terbaru di atas. */
    public function history(): array
    {
        $lead = $this->lead;

        return collect([
            ['Mendaftar', $lead->created_at],
            ['Pendaftaran disetujui', $lead->decided_at],
            ['Trial selesai, rapor terbit', $lead->trial?->placed_at],
            ['Menjadi siswa resmi', $this->joined_at],
            ['Berhenti', $this->left_at],
        ])->filter(fn (array $row) => $row[1] !== null)->sortBy(fn (array $row) => $row[1]->getTimestamp())->reverse()->values()->all();
    }

    public function isActive(): bool
    {
        return $this->status === StudentStatus::Active;
    }

    public function loggedFields(): array
    {
        return [
            'number' => 'Nomor induk',
            'status' => 'Status',
            'left_reason' => 'Alasan berhenti',
            'last_class' => 'Kelas terakhir',
        ];
    }

    public function activityName(): string
    {
        return 'siswa '.$this->lead->child_name;
    }

    public function activitySentence(string $event): ?string
    {
        return match (true) {
            $event === 'created' => "{$this->lead->child_name} menjadi siswa resmi {$this->number}",
            $event !== 'updated' || ! $this->wasChanged('status') => null,
            $this->isActive() => "Mengaktifkan lagi {$this->lead->child_name}",
            default => "Menandai {$this->lead->child_name} berhenti",
        };
    }
}
