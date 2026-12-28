<?php

namespace App\Models;

use App\Enums\EntryClass;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modul utama kurikulum. `code` sama dengan nilai EntryClass. */
class Module extends Model
{
    protected $fillable = ['code', 'name', 'level', 'position'];

    public static function forClass(?EntryClass $class): ?self
    {
        return $class ? self::where('code', $class->value)->first() : null;
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('position');
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }
}
