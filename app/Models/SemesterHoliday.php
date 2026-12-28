<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

/** Minggu libur; `week_start` selalu hari Senin. */
class SemesterHoliday extends Model
{
    use LogsActivity;

    protected $fillable = ['semester_id', 'week_start', 'note'];

    protected function casts(): array
    {
        return ['week_start' => 'immutable_date'];
    }

    public function loggedFields(): array
    {
        return [
            'week_start' => 'Minggu',
            'note' => 'Keterangan',
        ];
    }

    public function activityName(): string
    {
        return 'minggu libur '.$this->week_start->locale('id')->translatedFormat('j F Y');
    }
}
