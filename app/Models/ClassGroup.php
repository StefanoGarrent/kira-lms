<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use App\Enums\ChoiceStatus;
use App\Enums\LeadStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kelas tetap satu semester: modul, hari, sesi, ruang, instruktur. */
class ClassGroup extends Model
{
    /** @use HasFactory<\Database\Factories\ClassGroupFactory> */
    use HasFactory, LogsActivity;

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

    protected $fillable = [
        'semester_id', 'module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open',
    ];

    protected function casts(): array
    {
        return ['weekday' => 'integer', 'capacity' => 'integer', 'is_open' => 'boolean'];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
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

    public function choices(): HasMany
    {
        return $this->hasMany(ClassChoice::class);
    }

    /** Pilihan yang memakai kursi; calon siswa yang dihapus, ditolak, atau berhenti tidak dihitung. */
    public function seatedChoices(): HasMany
    {
        return $this->choices()
            ->whereIn('status', ChoiceStatus::holdingSeat())
            ->whereHas('lead', fn (Builder $q) => $q->whereNotIn('status', [LeadStatus::Rejected, LeadStatus::Dropped]));
    }

    public function dayName(): string
    {
        return self::DAYS[$this->weekday];
    }

    public function scheduleLabel(): string
    {
        return $this->dayName().', '.$this->timeSlot->label();
    }

    public function sessionLabel(): string
    {
        return $this->dayName().' sesi '.$this->timeSlot->number;
    }

    /** Memakai hitungan `seated_choices_count` bila daftar sudah dimuat dengan withCount. */
    public function seatsTaken(): int
    {
        return (int) ($this->attributes['seated_choices_count'] ?? $this->seatedChoices()->count());
    }

    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->seatsTaken());
    }

    /** Waktu mulai pertemuan ke-n. */
    public function meetingAt(int $meeting): CarbonImmutable
    {
        return $this->semester->weekStart($meeting)
            ->addDays($this->weekday - 1)
            ->setTimeFromTimeString($this->timeSlot->starts_at);
    }

    /** Pertemuan pertama setelah waktu tertentu; null bila semester sudah selesai. */
    public function meetingAfter(CarbonInterface $time): ?CarbonImmutable
    {
        foreach (range(1, $this->semester->meetings) as $meeting) {
            if (($at = $this->meetingAt($meeting))->gt($time)) {
                return $at;
            }
        }

        return null;
    }

    public function loggedFields(): array
    {
        return [
            'module_id' => 'Modul',
            'weekday' => 'Hari',
            'time_slot_id' => 'Sesi',
            'room_id' => 'Ruang',
            'instructor_id' => 'Instruktur',
            'capacity' => 'Kapasitas',
            'is_open' => 'Dibuka untuk dipilih',
        ];
    }

    public function activityName(): string
    {
        // Dibaca ulang: relasi yang sudah dimuat bisa masih berisi data sebelum diubah.
        return 'kelas '.Module::find($this->module_id)?->name.', '.self::DAYS[$this->weekday].' sesi '.TimeSlot::find($this->time_slot_id)?->number;
    }
}
