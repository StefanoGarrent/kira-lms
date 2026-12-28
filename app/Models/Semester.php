<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Semester berjalan: minggu pertama (selalu Senin) dan jumlah pertemuan tiap kelas. */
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

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function hasStarted(): bool
    {
        return now()->gte($this->starts_on);
    }

    /** Senin pada minggu ke-n sejak mulai, tanpa melihat libur. Tanggal pertemuan yang sebenarnya dihitung per kelas. */
    public function weekStart(int $week): CarbonImmutable
    {
        return $this->starts_on->addWeeks($week - 1);
    }

    /**
     * Ubah nama, tanggal mulai, atau jumlah pertemuan. Yang sudah berjalan tidak ikut berubah.
     *
     * @param array{name?: string, starts_on?: string, meetings?: int|string} $data
     */
    public function reschedule(array $data): void
    {
        $meetings = (int) ($data['meetings'] ?? $this->meetings);

        if ($meetings < $this->meetings && now()->gte($this->earliest($meetings + 1))) {
            throw ValidationException::withMessages(['meetings' => 'Pertemuan terakhir sudah dimulai, jadi jumlahnya tidak bisa dikurangi.']);
        }
        if (isset($data['starts_on']) && $this->hasStarted() && ! $this->starts_on->isSameDay($data['starts_on'])) {
            throw ValidationException::withMessages(['starts_on' => 'Semester sudah dimulai, jadi tanggalnya tidak bisa diganti.']);
        }

        $this->update([...$data, 'meetings' => $meetings]);
    }

    /** Waktu kelas pertama yang sampai ke pertemuan ke-n; tanpa kelas, Senin minggu itu. */
    public function earliest(int $meeting): CarbonImmutable
    {
        return $this->classGroups()->with('timeSlot')->get()
            ->map(fn (ClassGroup $group) => $group->setRelation('semester', $this)->meetingAt($meeting))
            ->sort()->first() ?? $this->weekStart($meeting);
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
