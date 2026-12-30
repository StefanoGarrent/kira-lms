<?php

namespace Tests\Feature;

use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\TrialSlot;
use App\Models\User;
use App\Support\TrialCalendar;
use App\Support\TrialReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Jawaban Pak Andi, 30 Des 2026: trial 6 sampai 18 Januari, instruktur menyusul; sesi 60 menit dipilih Stefano. */
class TrialCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 09:00');
    }

    private function times(string $date): array
    {
        return TrialSlot::with('timeSlot')->whereDate('date', $date)->get()->sortBy(fn (TrialSlot $s) => $s->startsAt())
            ->map(fn (TrialSlot $s) => $s->timeSlot->label())->values()->all();
    }

    public function test_trial_season_follows_the_hours_from_the_academy(): void
    {
        app(TrialCalendar::class)->openSeason();

        $weekday = ['13.00–14.00', '14.30–15.30', '16.00–17.00'];
        $weekend = ['09.00–10.00', '10.30–11.30', '13.00–14.00', '14.00–15.00'];
        foreach ([6, 7, 11, 12, 13, 14, 18] as $day) {
            $this->assertSame($weekday, $this->times("2027-01-$day"), "tanggal $day");
        }
        foreach ([8, 9, 15, 16] as $day) {
            $this->assertSame($weekend, $this->times("2027-01-$day"), "tanggal $day");
        }
        $this->assertSame(37, TrialSlot::count());
        $this->assertSame(0, TrialSlot::whereNotNull('instructor_id')->count());
        $this->assertSame('Sora', TrialSlot::whereDate('date', '2027-01-06')->first()->room->name);
    }

    public function test_opening_again_adds_nothing_and_keeps_staff_changes(): void
    {
        $taken = TrialSlot::factory()->on('2027-01-06', 1, 2)->create(); // Sora 15.30–17.00
        app(TrialCalendar::class)->openSeason();
        app(TrialCalendar::class)->openSeason();

        // 14.30–15.30 selesai tepat saat 15.30 mulai; hanya 16.00–17.00 yang bertabrakan.
        $this->assertSame(['13.00–14.00', '14.30–15.30', '15.30–17.00'], $this->times('2027-01-06'));
        $this->assertModelExists($taken);
        $this->assertSame(37, TrialSlot::count());
    }

    public function test_past_sessions_are_not_opened(): void
    {
        $this->travelTo('2027-01-06 13:30');
        app(TrialCalendar::class)->openSeason();

        $this->assertSame(['14.30–15.30', '16.00–17.00'], $this->times('2027-01-06'));
    }

    public function test_sessions_changed_by_staff_are_kept(): void
    {
        DB::table('time_slots')->where('for_trial', true)->delete();
        DB::table('time_slots')->insert(['number' => 3, 'starts_at' => '08:00', 'ends_at' => '09:00', 'for_trial' => true]);
        app(TrialCalendar::class)->prepareSessions();

        $this->assertSame(['08.00–09.00'], TimeSlot::where('for_trial', true)->get()->map->label()->all());
    }

    public function test_family_chooses_a_time_under_each_date(): void
    {
        app(TrialCalendar::class)->openSeason();
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $lead = Lead::factory()->create(['status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo, 'parent_user_id' => $parent->id]);

        $html = $this->actingAs($parent)->get(route('trial.show', $lead))->assertOk()
            ->assertSeeInOrder(['Rabu, 6 Januari', '13.00–14.00', '14.30–15.30', '16.00–17.00', 'Kamis, 7 Januari'])
            ->assertDontSee('menyusul')->getContent();
        $this->assertSame(1, substr_count($html, 'Rabu, 6 Januari'));
        $this->assertSame(37, substr_count($html, 'name="trial_slot_id"'));
    }

    public function test_trial_without_an_instructor_runs_until_the_report(): void
    {
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $student = User::factory()->create(['role' => UserRole::Student]);
        $staff = User::factory()->create(['role' => UserRole::Admin, 'name' => 'Admin Penilai']);
        $lead = Lead::factory()->create(['status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo, 'parent_user_id' => $parent->id, 'student_user_id' => $student->id]);
        $slot = TrialSlot::factory()->on('2027-01-06')->create(['instructor_id' => null]);
        $trials = app(Trials::class);

        $trial = $trials->request($lead, $slot, $parent);
        $this->actingAs($staff)->get('/panel/jadwal-trial')->assertOk()->assertSee('Instruktur menyusul');
        $this->get('/panel/jadwal-trial?tab=jadwal')->assertOk()->assertSee('Instruktur menyusul');
        $trials->approve($trial, $staff);
        $this->actingAs($parent)->get(route('trial.show', $lead))->assertOk()->assertSee('Instruktur menyusul');
        $this->actingAs($student)->get('/siswa')->assertOk()->assertSee('Instruktur menyusul');

        $this->travelTo('2027-01-06 18:00');
        $this->actingAs($staff)->get('/panel/penilaian-trial')->assertOk()->assertSee('Instruktur menyusul');
        $trials->submit($trial, ['score_understanding' => 3, 'score_practice' => 3, 'score_creativity' => 3, 'score_project' => 3, 'score_attitude' => 3,
            'recommended_module_id' => Module::forClass(EntryClass::FantasyZoo)->id], $staff);
        $trials->place($trial, EntryClass::FantasyZoo, $staff);

        $this->assertSame(TrialStatus::Done, $trial->refresh()->status);
        $this->assertStringContainsString('Admin Penilai', app(TrialReport::class)->html($trial));
    }

    public function test_rooms_per_weekday_exist(): void
    {
        app(TrialCalendar::class)->openSeason();

        $this->assertSame(['Aurora', 'Nova', 'Sora', 'Vortex'], Room::whereHas('trialSlots')->orderBy('name')->pluck('name')->all());
    }
}
