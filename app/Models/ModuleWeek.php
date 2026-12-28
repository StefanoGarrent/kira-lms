<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Satu minggu dalam rencana modul; berlaku untuk semua kelas modul itu. */
class ModuleWeek extends Model
{
    protected $fillable = ['semester_id', 'module_id', 'meeting', 'activity', 'updated_by'];

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'module_week_topic')->withPivot('position')->orderByPivot('position');
    }

    /** Judul minggu: topik, lalu kegiatan. */
    public function heading(): string
    {
        return $this->topics->pluck('title')->push($this->activity)->filter()->join(' + ') ?: 'Belum diisi';
    }
}
