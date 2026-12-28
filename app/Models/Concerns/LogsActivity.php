<?php

namespace App\Models\Concerns;

use App\Support\ActivityRecorder;

/** Mencatat penambahan, perubahan, penghapusan, dan pemulihan ke log aktivitas. */
trait LogsActivity
{
    /** @return array<string, string> Kolom yang boleh masuk log => nama yang dibaca staf. Kolom lain tidak pernah dicatat. */
    abstract public function loggedFields(): array;

    /** Nama data di kalimat log, misalnya "calon siswa Rani". */
    abstract public function activityName(): string;

    /** Kalimat khusus untuk keputusan tertentu; null berarti "Mengubah ...". */
    public function activitySentence(string $event): ?string
    {
        return null;
    }

    public static function bootLogsActivity(): void
    {
        foreach (['created', 'updated', 'deleted', 'restored'] as $event) {
            if ($event !== 'restored' || method_exists(static::class, 'restored')) {
                static::{$event}(fn ($model) => ActivityRecorder::record($model, $event));
            }
        }
    }
}
