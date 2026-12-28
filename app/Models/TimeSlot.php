<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Sesi harian, misalnya Sesi 1 pukul 15.30–17.00. Sesi `for_trial` hanya untuk jadwal trial. */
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

    public function reschedule(string $startsAt, string $endsAt): void
    {
        [$start, $end] = [substr($startsAt, 0, 5), substr($endsAt, 0, 5)];

        if ($end <= $start) {
            throw ValidationException::withMessages(['ends_at' => 'Jam selesai harus setelah jam mulai.']);
        }

        $clash = self::whereKeyNot($this->id)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->first();
        if ($clash) {
            throw ValidationException::withMessages(['starts_at' => "Jam ini bertabrakan dengan ".lcfirst($clash->name())." ({$clash->label()})."]);
        }

        $this->update(['starts_at' => $start, 'ends_at' => $end]);
    }

    public function label(): string
    {
        $time = fn (string $value) => str_replace(':', '.', substr($value, 0, 5));

        return $time($this->starts_at).'–'.$time($this->ends_at);
    }
}
