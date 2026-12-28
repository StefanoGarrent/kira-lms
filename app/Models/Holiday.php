<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Satu tanggal libur lembaga. Kelas yang harinya libur mundur satu minggu, kelas lain tetap. */
class Holiday extends Model
{
    use LogsActivity;

    /** Paling banyak hari dalam sekali tambah, supaya salah ketik tahun tidak menutup satu semester. */
    public const MAX_DAYS = 31;

    private const CACHE = 'kira.holidays';

    protected $fillable = ['date', 'name'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance(self::CACHE));
        static::deleted(fn () => app()->forgetInstance(self::CACHE));
    }

    /** @return array<string, string> Tanggal (Y-m-d) => nama; dibaca sekali per permintaan. */
    public static function named(): array
    {
        if (! app()->bound(self::CACHE)) {
            app()->instance(self::CACHE, self::orderBy('date')->get()
                ->mapWithKeys(fn (self $holiday) => [$holiday->date->toDateString() => $holiday->name])->all());
        }

        return app(self::CACHE);
    }

    /** Tanggal dari awal sampai akhir, setelah diperiksa. @return list<string> */
    public static function range(CarbonInterface $from, ?CarbonInterface $until): array
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $until = CarbonImmutable::parse($until ?? $from)->startOfDay();

        self::guardUpcoming($from);
        if ($until->lt($from)) {
            throw ValidationException::withMessages(['until' => 'Tanggal akhir harus sama atau sesudah tanggal awal.']);
        }
        if ($from->diffInDays($until) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['until' => 'Paling banyak '.self::MAX_DAYS.' hari sekali tambah.']);
        }

        return collect(range(0, (int) $from->diffInDays($until)))->map(fn (int $i) => $from->addDays($i)->toDateString())->all();
    }

    public static function add(CarbonInterface $from, ?CarbonInterface $until, string $name): void
    {
        $dates = self::range($from, $until);

        $trial = TrialSlot::whereIn('date', $dates)->orderBy('date')->first();
        if ($trial) {
            throw ValidationException::withMessages([
                'from' => 'Ada jadwal trial pada '.$trial->dateLabel().'. Pindahkan atau hapus dulu di menu Jadwal Trial.',
            ]);
        }

        DB::transaction(function () use ($dates, $name) {
            foreach ($dates as $date) {
                (self::whereDate('date', $date)->first() ?? new self(['date' => $date]))->fill(['name' => trim($name)])->save();
            }
        });
    }

    public static function cancel(CarbonInterface $date): void
    {
        self::guardUpcoming($date);
        self::whereDate('date', $date)->first()?->delete();
    }

    private static function guardUpcoming(CarbonInterface $date): void
    {
        if (CarbonImmutable::parse($date)->startOfDay()->lte(today())) {
            throw ValidationException::withMessages(['from' => 'Hanya tanggal sesudah hari ini yang bisa diubah.']);
        }
    }

    public function dateLabel(): string
    {
        return $this->date->locale('id')->translatedFormat('l, j F Y');
    }

    public function loggedFields(): array
    {
        return ['date' => 'Tanggal', 'name' => 'Keterangan'];
    }

    public function activityName(): string
    {
        return "libur {$this->name}, {$this->dateLabel()}";
    }
}
