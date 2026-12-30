<?php

namespace App\Models;

use App\Support\ScheduleClash;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Sesi harian, misalnya Sesi 1 pukul 15.30–17.00. Sesi `for_trial` hanya untuk jadwal trial dan boleh bersinggungan jamnya. */
class TimeSlot extends Model
{
    protected $fillable = ['number', 'starts_at', 'ends_at', 'for_trial'];

    protected function casts(): array
    {
        return ['for_trial' => 'boolean'];
    }

    public function name(): string
    {
        return $this->for_trial ? 'Sesi trial' : "Sesi {$this->number}";
    }

    /** Sesi yang jamnya bersinggungan, termasuk sesi ini sendiri. Selesai tepat saat sesi lain mulai tidak dihitung. */
    public function scopeOverlapping(Builder $query, self $slot): void
    {
        $query->where('starts_at', '<', $slot->ends_at)->where('ends_at', '>', $slot->starts_at);
    }

    public function reschedule(string $startsAt, string $endsAt): void
    {
        [$start, $end] = [substr($startsAt, 0, 5), substr($endsAt, 0, 5)];

        if ($end <= $start) {
            throw ValidationException::withMessages(['ends_at' => 'Jam selesai harus setelah jam mulai.']);
        }

        // Sesi kelas tidak boleh saling bertabrakan. Sesi trial boleh, selama jadwalnya tidak bentrok.
        $clash = $this->for_trial ? null : self::whereKeyNot($this->id)->where('for_trial', false)
            ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->first();
        if ($clash) {
            throw ValidationException::withMessages(['starts_at' => "Jam ini bertabrakan dengan ".lcfirst($clash->name())." ({$clash->label()})."]);
        }

        DB::transaction(function () use ($start, $end) {
            $this->update(['starts_at' => $start, 'ends_at' => $end]);

            foreach (TrialSlot::whereDate('date', '>=', today())->get() as $trial) {
                try {
                    ScheduleClash::forTrial($trial);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['starts_at' => $e->getMessage()]);
                }
            }
        });
    }

    public function label(): string
    {
        $time = fn (string $value) => str_replace(':', '.', substr($value, 0, 5));

        return $time($this->starts_at).'–'.$time($this->ends_at);
    }
}
