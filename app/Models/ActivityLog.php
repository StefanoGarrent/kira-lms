<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Satu catatan log aktivitas. Hanya bisa ditambah. */
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['actor_role' => UserRole::class, 'details' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log aktivitas tidak bisa diubah.'));
        static::deleting(fn () => throw new LogicException('Log aktivitas tidak bisa dihapus.'));
    }

    /** Perubahan isi data oleh Direktur ditandai sebagai koreksi. */
    public function isCorrection(): bool
    {
        return $this->actor_role === UserRole::Director && $this->event === 'updated';
    }
}
