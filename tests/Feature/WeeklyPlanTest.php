<?php

namespace Tests\Feature;

use App\Actions\WeeklyPlan;
use App\Enums\EntryClass;
use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\ModuleWeek;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WeeklyPlanTest extends TestCase
{
    use RefreshDatabase;

    private WeeklyPlan $plan;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00');
        $this->plan = app(WeeklyPlan::class);
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    private function week(int $meeting, EntryClass $class = EntryClass::FantasyZoo): ModuleWeek
    {
        return $this->plan->for(Semester::current(), Module::forClass($class))->firstWhere('meeting', $meeting);
    }

    /** @return list<string> */
    private function titles(int $meeting, EntryClass $class = EntryClass::FantasyZoo): array
    {
        return $this->week($meeting, $class)->topics->pluck('title')->all();
    }

    private function assertRejected(callable $callback): void
    {
        try {
            $callback();
        } catch (ValidationException) {
            $this->addToAssertionCount(1);

            return;
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_plan_starts_with_one_topic_per_week(): void
    {
        $this->assertSame(['Cat Eyes'], $this->titles(2));
        $this->assertSame(['Sorting Robotic Arm'], $this->titles(13, EntryClass::SmartLife));
        $this->assertSame([], $this->titles(14, EntryClass::SmartLife));
        $this->assertSame([], $this->titles(12, EntryClass::SuperBuilder));
        $this->assertCount(14, $this->plan->for(Semester::current(), Module::forClass(EntryClass::SuperBuilder)));
        $this->assertSame(28 + 14, ModuleWeek::count(), 'Rencana hanya dibuat sekali per modul');
    }

    public function test_topic_can_be_split_and_topics_can_share_a_week(): void
    {
        [$first, $second, $third] = Module::forClass(EntryClass::FantasyZoo)->topics->take(3)->all();

        $this->plan->update($this->week(2), [$first->id], null, $this->admin);
        $this->plan->update($this->week(3), [$third->id, $second->id], null, $this->admin);

        $this->assertSame(['Fantasy Zoo'], $this->titles(1));
        $this->assertSame(['Fantasy Zoo'], $this->titles(2));
        $this->assertSame(['Whose Big Mouth', 'Cat Eyes'], $this->titles(3));
    }

    public function test_empty_week_can_hold_an_activity(): void
    {
        $this->plan->update($this->week(14, EntryClass::SmartLife), [], '  Latihan proyek ', $this->admin);

        $this->assertSame('Latihan proyek', $this->week(14, EntryClass::SmartLife)->activity);
        $this->assertSame('Latihan proyek', $this->week(14, EntryClass::SmartLife)->heading());
        $this->assertSame('Belum diisi', $this->week(12, EntryClass::SuperBuilder)->heading());
    }

    public function test_swap_exchanges_topics_and_activity(): void
    {
        $this->plan->update($this->week(14, EntryClass::SmartLife), [], 'Latihan', $this->admin);
        $this->plan->swap($this->week(13, EntryClass::SmartLife), $this->week(14, EntryClass::SmartLife), $this->admin);

        $this->assertSame('Latihan', $this->week(13, EntryClass::SmartLife)->activity);
        $this->assertSame(['Sorting Robotic Arm'], $this->titles(14, EntryClass::SmartLife));
        $this->assertNull($this->week(14, EntryClass::SmartLife)->activity);
    }

    public function test_week_locks_when_the_first_class_starts(): void
    {
        ClassGroup::factory()->at(6, 1)->create();
        ClassGroup::factory()->at(4, 1)->create();

        $this->travelTo('2027-01-21 13:29');
        $this->assertFalse($this->plan->isLocked($this->week(2)));

        $this->travelTo('2027-01-21 13:30');
        $this->assertTrue($this->plan->isLocked($this->week(2)));
        $this->assertFalse($this->plan->isLocked($this->week(3)));
        $this->assertRejected(fn () => $this->plan->update($this->week(2), [], 'Lain', $this->admin));
        $this->assertRejected(fn () => $this->plan->swap($this->week(3), $this->week(2), $this->admin));
    }

    public function test_week_without_classes_locks_on_monday(): void
    {
        $this->travelTo('2027-01-10 23:59');
        $this->assertFalse($this->plan->isLocked($this->week(1)));
        $this->travelTo('2027-01-11 00:00');
        $this->assertTrue($this->plan->isLocked($this->week(1)));
    }

    public function test_instructor_edits_only_modules_they_teach(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Instructor]);
        ClassGroup::factory()->create(['instructor_id' => $teacher->id]);

        $this->plan->update($this->week(2), [], 'Latihan', $teacher);
        $this->assertSame('Latihan', $this->week(2)->activity);

        $this->expectException(AuthorizationException::class);
        $this->plan->update($this->week(2, EntryClass::SmartLife), [], 'Latihan', $teacher);
    }

    public function test_who_may_edit(): void
    {
        $zoo = Module::forClass(EntryClass::FantasyZoo);
        foreach (UserRole::cases() as $role) {
            $this->assertSame(
                in_array($role, [UserRole::Admin, UserRole::OperationsManager], true),
                $this->plan->canEdit(User::factory()->create(['role' => $role]), $zoo, Semester::current()),
                $role->value,
            );
        }
    }

    public function test_editor_and_time_are_recorded(): void
    {
        $this->assertNull($this->week(5)->updated_by);
        $this->travelTo('2027-01-05 10:15');
        $this->plan->update($this->week(5), $this->week(5)->topics->pluck('id')->all(), null, $this->admin);

        $this->assertTrue($this->week(5)->editor->is($this->admin));
        $this->assertSame('2027-01-05 10:15', $this->week(5)->updated_at->format('Y-m-d H:i'));
    }

    public function test_topic_of_another_module_is_rejected(): void
    {
        $other = Module::forClass(EntryClass::MagicWorld)->topics->first();
        $this->assertRejected(fn () => $this->plan->update($this->week(2), [$other->id], null, $this->admin));
    }

    public function test_weeks_of_different_modules_cannot_be_swapped(): void
    {
        $this->assertRejected(fn () => $this->plan->swap($this->week(2), $this->week(2, EntryClass::SmartLife), $this->admin));
    }
}
