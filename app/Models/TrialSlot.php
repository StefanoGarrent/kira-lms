<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jadwal trial: satu tanggal dan sesi, bisa berisi beberapa anak. */
class TrialSlot extends Model
{
    /** @use HasFactory<\Database\Factories\TrialSlotFactory> */
    use HasFactory, LogsActivity;

    /** Trial juga diadakan hari Minggu; kelas tetap Senin sampai Sabtu. */
    public const DAYS = ClassGroup::DAYS + [7 => 'Minggu'];

    protected $fillable = ['date', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'capacity' => 'integer', 'is_open' => 'boolean'];
    }

    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /** Instruktur boleh ditentukan belakangan (Pak Andi, 30 Des 2026). */
    public function instructorLabel(): string
    {
        return $this->instructor?->name ?? 'Instruktur menyusul';
    }

    public function trials(): HasMany
    {
        return $this->hasMany(Trial::class);
    }

    /** Trial yang memakai tempat; calon siswa yang dihapus, ditolak, atau berhenti tidak dihitung. */
    public function seatedTrials(): HasMany
    {
        return $this->trials()
            ->whereIn('status', TrialStatus::holdingSeat())
            ->whereHas('lead', fn (Builder $q) => $q->whereNotIn('status', [LeadStatus::Rejected, LeadStatus::Dropped]));
    }

    public function seatsTaken(): int
    {
        return (int) ($this->attributes['seated_trials_count'] ?? $this->seatedTrials()->count());
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->seatsTaken());
    }

    public function startsAt(): CarbonImmutable
    {
        return $this->date->setTimeFromTimeString($this->timeSlot->starts_at);
    }

    public function dateLabel(string $format = 'l, j F Y'): string
    {
        return $this->date->locale('id')->translatedFormat($format);
    }

    /** Misalnya "Rabu, 30 Desember 2026, 15.30–17.00". */
    public function scheduleLabel(): string
    {
        return $this->dateLabel().', '.$this->timeSlot->label();
    }

    public function loggedFields(): array
    {
        return [
            'date' => 'Tanggal',
            'time_slot_id' => 'Sesi',
            'room_id' => 'Ruang',
            'instructor_id' => 'Instruktur',
            'capacity' => 'Kapasitas',
            'is_open' => 'Dibuka untuk dipilih',
        ];
    }

    public function activityName(): string
    {
        return 'jadwal trial '.$this->dateLabel().' '.TimeSlot::find($this->time_slot_id)?->label();
    }
}
