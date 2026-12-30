<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\Module;
use App\Models\Room;
use App\Models\Semester;
use App\Models\TimeSlot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Data awal kalender 2027 yang diisi migrasi. */
class CalendarDataTest extends TestCase
{
    use RefreshDatabase;

    private function rerun(): void
    {
        (require database_path('migrations/2026_12_28_400002_apply_academic_calendar.php'))->up();
        (require database_path('migrations/2026_12_30_000003_number_the_rooms.php'))->up();
    }

    public function test_calendar_from_the_academy_is_filled_in(): void
    {
        $semester = Semester::current();

        $this->assertSame(['Semester Genap 2027', '2027-01-18', 14], [$semester->name, $semester->starts_on->toDateString(), $semester->meetings]);
        $this->assertSame(['Ruang 1', 'Ruang 2', 'Ruang 3', 'Ruang 4'], Room::orderBy('id')->pluck('name')->all());
        $this->assertSame(['Sesi 1 15.30–17.00', 'Sesi 2 17.30–19.00',
            'Sesi trial 09.00–10.00', 'Sesi trial 10.30–11.30', 'Sesi trial 13.00–14.00', 'Sesi trial 14.00–15.00', 'Sesi trial 14.30–15.30', 'Sesi trial 16.00–17.00'],
            TimeSlot::orderBy('number')->get()->map(fn (TimeSlot $s) => $s->name().' '.$s->label())->all());
        $this->assertSame(['SD 1–3', 'SD 4–6'], Module::where('is_open', true)->orderBy('position')->pluck('level')->all());
        $this->assertSame(24, Holiday::count());
        $this->assertSame('Idul Fitri', Holiday::named()['2027-03-10']);
    }

    public function test_running_again_keeps_what_staff_changed(): void
    {
        Semester::current()->update(['name' => 'Semester Awal', 'starts_on' => '2027-01-11']);
        Room::firstWhere('name', 'Ruang 2')->update(['name' => 'Lab']);
        TimeSlot::firstWhere('number', 1)->update(['starts_at' => '15:45', 'ends_at' => '17:15']);
        $this->rerun();

        $this->assertSame('2027-01-11', Semester::current()->starts_on->toDateString());
        $this->assertSame(['Ruang 1', 'Lab', 'Ruang 3', 'Ruang 4'], Room::orderBy('id')->pluck('name')->all());
        $this->assertSame(['15.45–17.15', '17.30–19.00'], TimeSlot::where('for_trial', false)->orderBy('number')->get()->map->label()->all());
        $this->assertSame(8, DB::table('time_slots')->count());
    }
}
