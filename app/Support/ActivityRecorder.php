<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\TrialSlot;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** Menulis log aktivitas dari kejadian model, dalam transaksi yang sama dengan perubahannya (PB-07). */
class ActivityRecorder
{
    private const VERBS = ['created' => 'Menambah', 'updated' => 'Mengubah', 'deleted' => 'Menghapus', 'restored' => 'Memulihkan'];

    public static function record(Model $model, string $event): void
    {
        $details = $event === 'updated' ? self::changes($model) : [];
        // Kata sandi: hanya kejadiannya yang dicatat, tidak pernah isinya.
        $passwordChanged = $event === 'updated' && $model instanceof User && $model->wasChanged('password');

        if ($event === 'updated' && $details === [] && ! $passwordChanged) {
            return;
        }
        if ($passwordChanged && $details !== []) {
            $details[] = ['label' => 'Kata sandi', 'from' => null, 'to' => 'Diganti'];
        }

        $actor = auth()->user();

        ActivityLog::create([
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? (app()->runningInConsole() && ! app()->runningUnitTests() ? 'Sistem' : 'Halaman publik'),
            'actor_role' => $actor?->role,
            'event' => $event,
            'subject_type' => class_basename($model),
            'subject_id' => $model->getKey(),
            'description' => mb_substr(match (true) {
                $passwordChanged && $details === [] => 'Mengganti kata sandi '.$model->activityName(),
                default => $model->activitySentence($event) ?? self::VERBS[$event].' '.$model->activityName(),
            }, 0, 500),
            'details' => $details ?: null,
        ]);
    }

    /** @return list<array{label: string, from: ?string, to: ?string}> */
    private static function changes(Model $model): array
    {
        $changes = [];

        foreach ($model->loggedFields() as $field => $label) {
            if ($model->wasChanged($field)) {
                [$from, $to] = [self::text($field, $model->getOriginal($field)), self::text($field, $model->getAttribute($field))];
                if ($from !== $to) {
                    $changes[] = ['label' => $label, 'from' => $from, 'to' => $to];
                }
            }
        }

        return $changes;
    }

    private static function text(string $field, mixed $value): ?string
    {
        return match (true) {
            $value === null, $value === '' => null,
            $value instanceof BackedEnum => $value->label(),
            $value instanceof CarbonInterface => $value->locale('id')->translatedFormat('j F Y'),
            is_bool($value) => $value ? 'Ya' : 'Tidak',
            $field === 'weekday' => ClassGroup::DAYS[$value] ?? (string) $value,
            $field === 'class_group_id' => ($class = ClassGroup::with(['timeSlot', 'room'])->find($value)) ? $class->name().', '.$class->scheduleLabel() : null,
            $field === 'trial_slot_id' => TrialSlot::with('timeSlot')->find($value)?->scheduleLabel(),
            $field === 'time_slot_id' => TimeSlot::find($value)?->label(),
            $field === 'room_id' => Room::find($value)?->name,
            $field === 'instructor_id' => User::find($value)?->name,
            in_array($field, ['module_id', 'recommended_module_id', 'placed_module_id'], true) => Module::find($value)?->name,
            default => (string) $value,
        };
    }
}
