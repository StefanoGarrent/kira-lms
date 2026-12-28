<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\ModuleWeek;
use App\Models\Semester;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Rencana topik: satu per modul per semester. Topik mengikuti nomor pertemuan; tanggalnya milik tiap kelas. */
class WeeklyPlan
{
    /** @return Collection<int, ModuleWeek> Pertemuan 1 sampai terakhir; yang belum ada dibuat dengan topik ke-n. */
    public function for(Semester $semester, Module $module): Collection
    {
        $query = ModuleWeek::where('semester_id', $semester->id)->where('module_id', $module->id)
            ->where('meeting', '<=', $semester->meetings);

        $missing = collect(range(1, $semester->meetings))->diff((clone $query)->pluck('meeting'));

        if ($missing->isNotEmpty()) {
            DB::transaction(function () use ($semester, $module, $missing) {
                foreach ($missing as $meeting) {
                    $week = ModuleWeek::firstOrCreate(['semester_id' => $semester->id, 'module_id' => $module->id, 'meeting' => $meeting]);
                    $topic = $module->topics->firstWhere('position', $meeting);
                    if ($week->wasRecentlyCreated && $topic) {
                        $week->topics()->attach($topic->id, ['position' => 1]);
                    } elseif ($week->wasRecentlyCreated && $meeting === $semester->meetings) {
                        $week->update(['activity' => 'Showcase']);
                    }
                }
            });
        }

        return $query->with(['topics', 'editor'])->orderBy('meeting')->get()
            ->each(fn (ModuleWeek $week) => $week->setRelation('semester', $semester)->setRelation('module', $module));
    }

    /** @param list<int|string> $topicIds Urutan topik mengikuti urutan daftar. */
    public function update(ModuleWeek $week, array $topicIds, ?string $activity, User $by): void
    {
        $this->authorize($by, $week);
        $this->guardUnlocked($week);

        $topicIds = array_values(array_unique(array_map('intval', $topicIds)));
        if ($week->module->topics()->whereKey($topicIds)->count() !== count($topicIds)) {
            throw ValidationException::withMessages(['topics' => 'Topik harus dari modul yang sama.']);
        }

        DB::transaction(fn () => $this->write($week, $topicIds, trim((string) $activity) ?: null, $by));
    }

    public function swap(ModuleWeek $a, ModuleWeek $b, User $by): void
    {
        if ($a->semester_id !== $b->semester_id || $a->module_id !== $b->module_id) {
            throw ValidationException::withMessages(['week' => 'Hanya minggu dalam modul yang sama yang bisa ditukar.']);
        }
        $this->authorize($by, $a);
        $this->guardUnlocked($a);
        $this->guardUnlocked($b);

        DB::transaction(function () use ($a, $b, $by) {
            [$topicsA, $activityA] = [$a->topics()->pluck('topics.id')->all(), $a->activity];
            [$topicsB, $activityB] = [$b->topics()->pluck('topics.id')->all(), $b->activity];
            $this->write($a, $topicsB, $activityB, $by);
            $this->write($b, $topicsA, $activityA, $by);
        });
    }

    /** Terkunci sejak kelas pertama modul itu menjalani pertemuan tersebut. */
    public function isLocked(ModuleWeek $week): bool
    {
        return now()->gte($this->startsAt($week));
    }

    public function startsAt(ModuleWeek $week): CarbonImmutable
    {
        return ClassGroup::with('timeSlot')->where('semester_id', $week->semester_id)->where('module_id', $week->module_id)->get()
            ->map(fn (ClassGroup $group) => $group->setRelation('semester', $week->semester)->meetingAt($week->meeting))
            ->sort()->first() ?? $week->semester->weekStart($week->meeting);
    }

    public function canEdit(User $user, Module $module, Semester $semester): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->hasRole(UserRole::Admin, UserRole::OperationsManager)
            || ($user->hasRole(UserRole::Instructor) && ClassGroup::where('semester_id', $semester->id)
                ->where('module_id', $module->id)->where('instructor_id', $user->id)->exists());
    }

    private function authorize(User $user, ModuleWeek $week): void
    {
        if (! $this->canEdit($user, $week->module, $week->semester)) {
            throw new AuthorizationException('Rencana modul ini hanya bisa diubah oleh pengajarnya.');
        }
    }

    private function guardUnlocked(ModuleWeek $week): void
    {
        if ($this->isLocked($week)) {
            throw ValidationException::withMessages(['week' => 'Pertemuan ini sudah dimulai, jadi tidak bisa diubah.']);
        }
    }

    /** @param list<int> $topicIds */
    private function write(ModuleWeek $week, array $topicIds, ?string $activity, User $by): void
    {
        $week->topics()->sync(collect($topicIds)->mapWithKeys(fn (int $id, int $i) => [$id => ['position' => $i + 1]])->all());
        $week->forceFill(['activity' => $activity, 'updated_by' => $by->id, 'updated_at' => now()])->save();
        $week->unsetRelation('topics');
    }
}
