<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Semester berjalan: tanggal mulai (Senin), jumlah pertemuan, dan minggu libur. */
class Semester extends Model
{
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
            if ($holiday->week_start->lte($week)) {
                $week = $week->addWeek();
            }
        }

        return $week;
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
        $this->holidays()->whereDate('week_start', $this->upcomingMonday($week))->delete();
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
}
