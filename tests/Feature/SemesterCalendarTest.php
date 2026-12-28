<?php

namespace Tests\Feature;

use App\Models\Semester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SemesterCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-28 09:00');
    }

    public function test_meetings_run_every_week_from_the_start(): void
    {
        $this->assertSame('2027-01-11', Semester::current()->weekStart(1)->toDateString());
        $this->assertSame('2027-04-12', Semester::current()->weekStart(14)->toDateString());
    }

    public function test_holiday_week_shifts_later_meetings_only(): void
    {
        $semester = Semester::current();
        $semester->addHoliday(Carbon::parse('2027-03-10'), 'Libur');

        $this->assertSame('2027-03-01', $semester->weekStart(8)->toDateString());
        $this->assertSame('2027-03-15', $semester->weekStart(9)->toDateString());
        $this->assertSame('2027-04-19', $semester->weekStart(14)->toDateString());
    }

    public function test_removing_a_holiday_moves_meetings_back(): void
    {
        $semester = Semester::current();
        $semester->addHoliday(Carbon::parse('2027-03-08'), null);
        $semester->removeHoliday(Carbon::parse('2027-03-08'));

        $this->assertSame('2027-03-08', $semester->weekStart(9)->toDateString());
    }

    public function test_marking_the_same_week_twice_keeps_one_holiday(): void
    {
        $semester = Semester::current();
        $semester->addHoliday(Carbon::parse('2027-03-08'), 'Libur');
        $semester->addHoliday(Carbon::parse('2027-03-09'), 'Lebaran');

        $this->assertSame(1, $semester->holidays()->count());
        $this->assertSame('Lebaran', $semester->holidays()->first()->note);
    }

    public function test_started_week_cannot_become_a_holiday(): void
    {
        $this->expectException(ValidationException::class);
        Semester::current()->addHoliday(Carbon::parse('2027-01-25'), null);
    }

    public function test_week_outside_the_semester_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        Semester::current()->addHoliday(Carbon::parse('2027-06-07'), null);
    }

    public function test_past_holiday_cannot_be_removed(): void
    {
        $semester = Semester::current();
        $semester->addHoliday(Carbon::parse('2027-02-01'), null);
        $this->travelTo('2027-02-03 09:00');

        $this->expectException(ValidationException::class);
        $semester->removeHoliday(Carbon::parse('2027-02-01'));
    }

    /** Tanggal mulai dimundurkan melewati minggu libur: libur lama tidak lagi menggeser pertemuan. */
    public function test_holiday_before_the_start_is_ignored(): void
    {
        $semester = Semester::current();
        $semester->addHoliday(Carbon::parse('2027-02-01'), null);
        $semester->update(['starts_on' => '2027-02-08']);

        $this->assertSame('2027-02-08', $semester->weekStart(1)->toDateString());
    }
}
