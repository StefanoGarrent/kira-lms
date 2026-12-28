<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Sesi harian, misalnya Sesi 1 pukul 13.30–15.00. */
class TimeSlot extends Model
{
    protected $fillable = ['number', 'starts_at', 'ends_at'];

    public function label(): string
    {
        $time = fn (string $value) => str_replace(':', '.', substr($value, 0, 5));

        return $time($this->starts_at).'–'.$time($this->ends_at);
    }
}
