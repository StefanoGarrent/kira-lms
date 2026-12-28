<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Minggu libur; `week_start` selalu hari Senin. */
class SemesterHoliday extends Model
{
    protected $fillable = ['semester_id', 'week_start', 'note'];

    protected function casts(): array
    {
        return ['week_start' => 'immutable_date'];
    }
}
