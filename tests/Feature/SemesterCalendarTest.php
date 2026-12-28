<?php

namespace Tests\Feature;

use App\Actions\WeeklyPlan;
use App\Enums\EntryClass;
use App\Models\ClassGroup;
use App\Models\Holiday;
use App\Models\Module;
use App\Models\Semester;
use App\Models\TrialSlot;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Tanggal pertemuan menurut kalender akademik 2027 dari Pak Andi. */
class SemesterCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-28 09:00');
    }

    private function day(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }

    /** @return list<string> */
    private function dates(ClassGroup $group): array
    {
        return $group->meetingDates()->map->format('m-d')->all();
    }

    private function rejects(callable $callback): string
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->getMessage();
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_every_class_matches_the_academic_calendar(): void
    {
        $expected = [
            2 => ['01-19', '01-26', '02-02', '02-09', '02-16', '02-23', '03-02', '03-16', '03-23', '03-30', '04-06', '04-13', '04-20', '04-27'],
            3 => ['01-20', '01-27', '02-03', '02-10', '02-17', '02-24', '03-03', '03-17', '03-24', '03-31', '04-07', '04-14', '04-21', '04-28'],
            4 => ['01-21', '01-28', '02-04', '02-11', '02-18', '02-25', '03-04', '03-18', '04-01', '04-08', '04-15', '04-22', '04-29', '05-13'],
            5 => ['01-22', '01-29', '02-12', '02-19', '02-26', '03-05', '03-19', '04-02', '04-09', '04-16', '04-23', '04-30', '05-07', '05-14'],
        ];

        foreach ($expected as $weekday => $dates) {
            $this->assertSame($dates, $this->dates(ClassGroup::factory()->at($weekday, 1)->create()), "Hari $weekday");
        }
    }

    public function test_a_holiday_only_moves_the_class_on_that_day(): void
    {
        [$wednesday, $thursday] = [ClassGroup::factory()->at(3, 1)->create(), ClassGroup::factory()->at(4, 1)->create()];

        Holiday::add($this->day('2027-04-08'), null, 'Kegiatan lembaga');

        $this->assertSame('2027-04-15 15:30', $thursday->meetingAt(10)->format('Y-m-d H:i'));
        $this->assertSame('2027-05-27', $thursday->meetingAt(14)->toDateString(), '20 Mei juga libur');
        $this->assertSame('2027-04-28', $wednesday->meetingAt(14)->toDateString());

        Holiday::cancel($this->day('2027-04-08'));
        $this->assertSame('2027-05-13', $thursday->meetingAt(14)->toDateString());
    }

    public function test_several_days_can_be_added_at_once(): void
    {
        $before = Holiday::count();
        Holiday::add($this->day('2027-04-06'), $this->day('2027-04-08'), 'Pelatihan');
        Holiday::add($this->day('2027-04-07'), null, 'Pelatihan guru');

        $this->assertSame($before + 3, Holiday::count(), 'Tanggal yang sama tidak dobel');
        $this->assertSame('Pelatihan guru', Holiday::named()['2027-04-07']);
        $this->rejects(fn () => Holiday::add($this->day('2027-04-08'), $this->day('2027-04-06'), 'Terbalik'));
        $this->rejects(fn () => Holiday::add($this->day('2027-04-08'), $this->day('2027-06-30'), 'Terlalu panjang'));
    }

    public function test_past_and_current_dates_stay_as_they_were(): void
    {
        $thursday = ClassGroup::factory()->at(4, 1)->create();

        $this->rejects(fn () => Holiday::add($this->day('2027-01-28'), null, 'Hari ini'));
        $this->rejects(fn () => Holiday::add($this->day('2027-01-20'), null, 'Lewat'));
        $this->travelTo('2027-02-06 09:00');
        $this->rejects(fn () => Holiday::cancel($this->day('2027-02-05')));

        Holiday::add($this->day('2027-02-11'), null, 'Libur');
        $this->assertSame(['01-21', '01-28', '02-04', '02-18'], array_slice($this->dates($thursday), 0, 4));
    }

    public function test_a_day_with_a_trial_cannot_become_a_holiday(): void
    {
        TrialSlot::factory()->on('2027-02-10')->create();

        $this->assertStringContainsString('jadwal trial', $this->rejects(fn () => Holiday::add($this->day('2027-02-09'), $this->day('2027-02-11'), 'Libur')));
        $this->assertArrayNotHasKey('2027-02-09', Holiday::named());
    }

    public function test_topics_follow_the_meeting_number_and_lock_with_the_earliest_class(): void
    {
        $module = Module::forClass(EntryClass::FantasyZoo);
        ClassGroup::factory()->at(5, 1)->create();
        ClassGroup::factory()->at(4, 1)->create();
        $plan = app(WeeklyPlan::class);
        $week = fn (int $n) => $plan->for(Semester::current(), $module)->firstWhere('meeting', $n);

        $this->assertSame('2027-02-04 15:30', $plan->startsAt($week(3))->format('Y-m-d H:i'));
        // Bila Kamis libur, kelas Jumat yang lebih dulu sampai ke pertemuan 3.
        Holiday::add($this->day('2027-02-04'), null, 'Libur');
        Holiday::cancel($this->day('2027-02-05'));
        $this->assertSame('2027-02-05 15:30', $plan->startsAt($week(3))->format('Y-m-d H:i'));
    }

    public function test_last_meeting_without_a_topic_is_a_showcase(): void
    {
        $weeks = app(WeeklyPlan::class)->for(Semester::current(), Module::forClass(EntryClass::SmartLife));

        $this->assertSame('Showcase', $weeks->firstWhere('meeting', 14)->heading());
        $this->assertSame('Dinosaur', app(WeeklyPlan::class)->for(Semester::current(), Module::forClass(EntryClass::FantasyZoo))->last()->heading());
    }
}
