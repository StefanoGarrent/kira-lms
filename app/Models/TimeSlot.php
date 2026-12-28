<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Sesi harian, misalnya Sesi 1 pukul 13.30–15.00. */
class TimeSlot extends Model
{
    protected $fillable = ['number', 'starts_at', 'ends_at'];

    public function reschedule(string $startsAt, string $endsAt): void
    {
        [$start, $end] = [substr($startsAt, 0, 5), substr($endsAt, 0, 5)];

        if ($end <= $start) {
            throw ValidationException::withMessages(['ends_at' => 'Jam selesai harus setelah jam mulai.']);
        }

        $clash = self::whereKeyNot($this->id)->where('starts_at', '<', $end)->where('ends_at', '>', $start)->first();
        if ($clash) {
            throw ValidationException::withMessages(['starts_at' => "Jam ini bertabrakan dengan sesi {$clash->number} ({$clash->label()})."]);
        }

        $this->update(['starts_at' => $start, 'ends_at' => $end]);
    }

    public function label(): string
    {
        $time = fn (string $value) => str_replace(':', '.', substr($value, 0, 5));

        return $time($this->starts_at).'–'.$time($this->ends_at);
    }
}
