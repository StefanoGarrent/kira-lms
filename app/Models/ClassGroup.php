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
use Illuminate\Support\Collection;

/** Kelas tetap satu semester: modul, hari, sesi, ruang, instruktur. */
class ClassGroup extends Model
{
    /** @use HasFactory<\Database\Factories\ClassGroupFactory> */
    use HasFactory, LogsActivity;

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];

    /** Nama kelas tiap hari dari Pak Andi (30 Des 2026); Senin belum punya nama. */
    public const DAY_CLASSES = [2 => 'Aurora', 3 => 'Sora', 4 => 'Vortex', 5 => 'Nova', 6 => 'Kira'];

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

    /** Instruktur boleh ditentukan belakangan (Pak Andi, 30 Des 2026). */
    public function instructorLabel(): string
    {
        return $this->instructor?->name ?? 'Instruktur menyusul';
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

    /** Nama kelas hari itu, misalnya "Sora" untuk Rabu. */
    public static function dayClass(int $weekday): string
    {
        return self::DAY_CLASSES[$weekday] ?? self::DAYS[$weekday];
    }

    /** Misalnya "Sora (Rabu)"; hari tanpa nama kelas cukup harinya. */
    public static function dayLabel(int $weekday): string
    {
        return isset(self::DAY_CLASSES[$weekday]) ? self::DAY_CLASSES[$weekday].' ('.self::DAYS[$weekday].')' : self::DAYS[$weekday];
    }

    /** Nama yang dipilih keluarga: hari, ruang, dan sesi, misalnya "Sora 1 sesi 2". */
    public function name(): string
    {
        return self::makeName($this->weekday, $this->room, $this->timeSlot);
    }

    /** Dengan nama harinya, misalnya "Sora 1 sesi 2 (Rabu)". */
    public function fullName(): string
    {
        return $this->name().(isset(self::DAY_CLASSES[$this->weekday]) ? ' ('.$this->dayName().')' : '');
    }

    private static function makeName(int $weekday, ?Room $room, ?TimeSlot $slot): string
    {
        return self::dayClass($weekday).' '.$room?->shortName().' sesi '.$slot?->number;
    }

    /**
     * Waktu mulai semua pertemuan; tanggal libur dilewati dan jumlah pertemuan tetap.
     *
     * @param list<string> $alsoOff Tanggal (Y-m-d) yang dianggap libur juga, untuk pratinjau.
     * @param list<string> $notOff Tanggal yang dianggap tidak libur.
     * @return Collection<int, CarbonImmutable>
     */
    public function meetingDates(array $alsoOff = [], array $notOff = [], ?int $count = null): Collection
    {
        $off = array_diff_key(Holiday::named() + array_fill_keys($alsoOff, ''), array_flip($notOff));
        $day = $this->semester->starts_on->addDays($this->weekday - 1)->setTimeFromTimeString($this->timeSlot->starts_at);
        $dates = collect();

        while ($dates->count() < ($count ?? $this->semester->meetings)) {
            if (! isset($off[$day->toDateString()])) {
                $dates->push($day);
            }
            $day = $day->addWeek();
        }

        return $dates;
    }

    /** Waktu mulai pertemuan ke-n. */
    public function meetingAt(int $meeting): CarbonImmutable
    {
        return $this->meetingDates(count: $meeting)->last();
    }

    /** Pertemuan pertama setelah waktu tertentu; null bila semester sudah selesai. */
    public function meetingAfter(CarbonInterface $time): ?CarbonImmutable
    {
        return $this->meetingDates()->first(fn (CarbonImmutable $at) => $at->gt($time));
    }

    public function meetsOn(CarbonInterface $date): bool
    {
        return $this->meetingDates()->contains(fn (CarbonImmutable $at) => $at->isSameDay($date));
    }

    /** Misalnya "19 Jan sampai 27 Apr". */
    public function periodLabel(): string
    {
        $dates = $this->meetingDates();

        return $dates->first()->locale('id')->translatedFormat('j M').' sampai '.$dates->last()->locale('id')->translatedFormat('j M');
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
        return 'kelas '.self::makeName($this->weekday, Room::find($this->room_id), TimeSlot::find($this->time_slot_id)).', '.Module::find($this->module_id)?->name;
    }
}
