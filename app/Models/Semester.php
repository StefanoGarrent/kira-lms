<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Semester berjalan: tanggal mulai (Senin), jumlah pertemuan, dan minggu libur. */
class Semester extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'starts_on', 'meetings', 'is_active'];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'is_active' => 'boolean', 'meetings' => 'integer'];
    }

    public static function current(): ?self
    {
        return self::where('is_active', true)->latest('starts_on')->first();
    }

    public function holidays(): HasMany
    {
        return $this->hasMany(SemesterHoliday::class)->orderBy('week_start');
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function hasStarted(): bool
    {
        return now()->gte($this->starts_on);
    }

    /** Senin pada minggu pertemuan ke-n, melewati minggu libur. */
    public function weekStart(int $meeting): CarbonImmutable
    {
        $week = $this->starts_on->addWeeks($meeting - 1);

        foreach ($this->holidays as $holiday) {
            if ($holiday->week_start->between($this->starts_on, $week)) {
                $week = $week->addWeek();
            }
        }

        return $week;
    }

    /** Nomor pertemuan pada minggu tanggal itu; null bila libur atau di luar semester. */
    public function meetingOn(CarbonInterface $date): ?int
    {
        $monday = CarbonImmutable::parse($date)->startOfWeek(CarbonInterface::MONDAY);

        foreach (range(1, $this->meetings) as $meeting) {
            if ($this->weekStart($meeting)->isSameDay($monday)) {
                return $meeting;
            }
        }

        return null;
    }

    /**
     * Ubah nama, tanggal mulai, atau jumlah pertemuan. Yang sudah berjalan tidak ikut berubah.
     *
     * @param array{name?: string, starts_on?: string, meetings?: int|string} $data
     */
    public function reschedule(array $data): void
    {
        $meetings = (int) ($data['meetings'] ?? $this->meetings);

        if ($meetings < $this->meetings && now()->gte($this->weekStart($meetings + 1))) {
            throw ValidationException::withMessages(['meetings' => 'Pertemuan terakhir sudah dimulai, jadi jumlahnya tidak bisa dikurangi.']);
        }
        if (isset($data['starts_on']) && $this->hasStarted() && ! $this->starts_on->isSameDay($data['starts_on'])) {
            throw ValidationException::withMessages(['starts_on' => 'Semester sudah dimulai, jadi tanggalnya tidak bisa diganti.']);
        }

        $this->update([...$data, 'meetings' => $meetings]);
    }

    /** Tandai satu minggu libur; pertemuan sesudahnya bergeser satu minggu. */
    public function addHoliday(CarbonInterface $week, ?string $note): void
    {
        $monday = $this->upcomingMonday($week);

        if ($monday->lt($this->starts_on) || $monday->gt($this->weekStart($this->meetings))) {
            throw ValidationException::withMessages(['week' => 'Minggu ini di luar semester.']);
        }

        $this->holidays()->updateOrCreate(['week_start' => $monday->toDateString()], ['note' => $note]);
        $this->unsetRelation('holidays');
    }

    public function removeHoliday(CarbonInterface $week): void
    {
        // Lewat model, supaya pembatalan libur ikut tercatat di log.
        $this->holidays()->whereDate('week_start', $this->upcomingMonday($week))->get()->each->delete();
        $this->unsetRelation('holidays');
    }

    private function upcomingMonday(CarbonInterface $week): CarbonImmutable
    {
        $monday = CarbonImmutable::parse($week)->startOfWeek(CarbonInterface::MONDAY);

        if (now()->gte($monday)) {
            throw ValidationException::withMessages(['week' => 'Minggu ini sudah dimulai, jadi tidak bisa diubah.']);
        }

        return $monday;
    }

    public function loggedFields(): array
    {
        return [
            'name' => 'Nama',
            'starts_on' => 'Tanggal mulai',
            'meetings' => 'Jumlah pertemuan',
            'is_active' => 'Aktif',
        ];
    }

    public function activityName(): string
    {
        return $this->name;
    }
}
