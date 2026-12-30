<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = ['name'];

    /** Untuk nama kelas: "Ruang 1" menjadi "1"; nama lain dipakai utuh. */
    public function shortName(): string
    {
        return preg_replace('/^Ruang\s+(?=\d+$)/iu', '', $this->name);
    }

    public function trialSlots(): HasMany
    {
        return $this->hasMany(TrialSlot::class);
    }
}
