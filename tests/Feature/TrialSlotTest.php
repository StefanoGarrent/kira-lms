<?php

namespace Tests\Feature;

use App\Actions\SaveClassGroup;
use App\Actions\SaveTrialSlot;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Room;
use App\Models\Semester;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TrialSlotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00');
    }

    private function data(string $date, array $changes = []): array
    {
        return [...TrialSlot::factory()->on($date)->make()->only(['time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open']), 'date' => $date, ...$changes];
    }

    private function save(array $data, ?TrialSlot $slot = null): TrialSlot
    {
        return app(SaveTrialSlot::class)->handle($data, $slot);
    }

    private function errorsFrom(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Seharusnya ditolak.');
    }

    private function seat(TrialSlot $slot, TrialStatus $status = TrialStatus::Requested): Trial
    {
        return Trial::create(['lead_id' => Lead::factory()->create(['status' => LeadStatus::Approved])->id, 'trial_slot_id' => $slot->id, 'status' => $status]);
    }

    public function test_slot_is_saved(): void
    {
        $slot = $this->save($this->data('2026-12-30'));

        $this->assertSame('Rabu, 30 Desember 2026, 13.30–15.00', $slot->scheduleLabel());
        $this->assertSame(10, $slot->seatsLeft());
    }

    public function test_trials_do_not_clash_with_each_other(): void
    {
        $first = TrialSlot::factory()->on('2026-12-30')->create();

        $this->assertSame(
            ['room_id' => ['Ruang 1 sudah dipakai trial pada 30 Desember sesi 1. Pilih ruang atau sesi lain.']],
            $this->errorsFrom(fn () => $this->save($this->data('2026-12-30'))),
        );
        $this->assertArrayHasKey('instructor_id', $this->errorsFrom(fn () => $this->save($this->data('2026-12-30', [
            'room_id' => Room::firstWhere('name', 'Ruang 2')->id, 'instructor_id' => $first->instructor_id,
        ]))));
        $this->assertTrue($this->save($this->data('2026-12-31'))->exists);
    }

    public function test_trial_does_not_clash_with_a_class_during_the_semester(): void
    {
        ClassGroup::factory()->create(); // Senin sesi 1, Ruang 1

        $this->assertSame(
            ['room_id' => ['Ruang 1 sudah dipakai kelas AI Fantasy Zoo pada Senin sesi 1. Pilih ruang atau sesi lain.']],
            $this->errorsFrom(fn () => $this->save($this->data('2027-01-11'))),
        );
        $this->assertTrue($this->save($this->data('2027-01-04'))->exists, 'Semester belum mulai');
        $this->assertTrue($this->save($this->data('2027-01-12'))->exists, 'Hari lain');

        Semester::current()->addHoliday(Carbon::parse('2027-03-08'), null);
        $this->assertTrue($this->save($this->data('2027-03-08'))->exists, 'Minggu libur');
        $this->assertTrue($this->save($this->data('2027-04-26'))->exists, 'Semester sudah selesai');
        $this->assertArrayHasKey('room_id', $this->errorsFrom(fn () => $this->save($this->data('2027-04-19'))));
    }

    public function test_new_class_does_not_clash_with_an_upcoming_trial(): void
    {
        TrialSlot::factory()->on('2027-01-18')->create();
        $data = ClassGroup::factory()->make()->only(['module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open']);

        $this->assertSame(
            ['room_id' => ['Ruang 1 sudah dipakai trial pada 18 Januari sesi 1. Pilih ruang atau sesi lain.']],
            $this->errorsFrom(fn () => app(SaveClassGroup::class)->handle($data)),
        );
        $this->assertTrue(app(SaveClassGroup::class)->handle([...$data, 'weekday' => 2])->exists);

        $this->travelTo('2027-01-20 09:00');
        $this->assertTrue(app(SaveClassGroup::class)->handle($data)->exists, 'Trial sudah lewat');
    }

    public function test_past_dates_and_sundays_are_rejected(): void
    {
        $this->assertArrayHasKey('date', $this->errorsFrom(fn () => $this->save($this->data('2026-12-26'))));
        $this->assertArrayHasKey('date', $this->errorsFrom(fn () => $this->save($this->data('2027-01-03'))));
        $this->travelTo('2026-12-28 13:31');
        $this->assertArrayHasKey('date', $this->errorsFrom(fn () => $this->save($this->data('2026-12-28'))));
    }

    public function test_slot_with_children_keeps_its_date_and_cannot_be_deleted(): void
    {
        $slot = TrialSlot::factory()->on('2026-12-30')->create();
        $this->seat($slot);
        $data = $slot->only(['time_slot_id', 'room_id', 'instructor_id', 'is_open']);

        $this->assertArrayHasKey('date', $this->errorsFrom(fn () => $this->save([...$data, 'date' => '2026-12-31', 'capacity' => 10], $slot)));
        $this->assertArrayHasKey('capacity', $this->errorsFrom(fn () => $this->save([...$data, 'capacity' => 0], $slot)));
        $this->assertSame(5, $this->save([...$data, 'date' => '2026-12-30', 'capacity' => 5], $slot)->capacity);
        $this->assertArrayHasKey('trial_slot', $this->errorsFrom(fn () => app(SaveTrialSlot::class)->delete($slot)));
    }

    public function test_empty_slot_can_be_deleted(): void
    {
        $slot = TrialSlot::factory()->create();
        app(SaveTrialSlot::class)->delete($slot);
        $this->assertModelMissing($slot);
    }

    public function test_absent_and_deleted_children_do_not_take_a_seat(): void
    {
        $slot = TrialSlot::factory()->create();
        $this->seat($slot, TrialStatus::Absent);
        $this->seat($slot)->lead->delete();
        $this->seat($slot, TrialStatus::Done);

        $this->assertSame(9, $slot->seatsLeft());
    }

    public function test_instructor_must_be_active(): void
    {
        $parent = User::factory()->create(['role' => UserRole::Parent]);
        $this->assertArrayHasKey('instructor_id', $this->errorsFrom(fn () => $this->save($this->data('2026-12-30', ['instructor_id' => $parent->id]))));
    }
}
