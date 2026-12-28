<?php

namespace App\Models;

use App\Enums\EntryClass;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Modul utama kurikulum. `code` sama dengan nilai EntryClass. */
class Module extends Model
{
    use LogsActivity;

    private const CACHE = 'kira.closed-modules';

    protected $fillable = ['code', 'name', 'level', 'position', 'is_open'];

    protected function casts(): array
    {
        return ['is_open' => 'boolean'];
    }

    public static function forClass(?EntryClass $class): ?self
    {
        return $class ? self::where('code', $class->value)->first() : null;
    }

    /** Jenjang anak ini belum dibuka; dipanggil untuk tiap anak di daftar, jadi dibaca sekali per permintaan. */
    public static function closedFor(?EntryClass $class): ?self
    {
        if (! app()->bound(self::CACHE)) {
            app()->instance(self::CACHE, self::where('is_open', false)->get()->keyBy('code'));
        }

        return $class ? app(self::CACHE)->get($class->value) : null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance(self::CACHE));
    }

    /** Membuka atau menutup jenjang. Jenjang yang masih punya kelas semester ini tidak bisa ditutup. */
    public function toggleOpen(): void
    {
        if ($this->is_open && $this->classGroups()->where('semester_id', Semester::current()?->id)->exists()) {
            throw ValidationException::withMessages(['module' => "Masih ada kelas {$this->name} semester ini. Hapus kelasnya dulu."]);
        }

        $this->update(['is_open' => ! $this->is_open]);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('position');
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function loggedFields(): array
    {
        return ['is_open' => 'Jenjang dibuka'];
    }

    public function activityName(): string
    {
        return "jenjang {$this->level} ({$this->name})";
    }
}
