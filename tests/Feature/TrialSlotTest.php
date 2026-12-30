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
use App\Models\TimeSlot;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->assertSame('Rabu, 30 Desember 2026, 15.30–17.00', $slot->scheduleLabel());
        $this->assertSame(10, $slot->seatsLeft());
    }

    public function test_trials_do_not_clash_with_each_other(): void
    {
        $first = TrialSlot::factory()->on('2026-12-30')->create();

        $this->assertSame(
            ['room_id' => ['Ruang 1 sudah dipakai trial pada 30 Desember 15.30–17.00. Pilih ruang atau sesi lain.']],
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
            $this->errorsFrom(fn () => $this->save($this->data('2027-01-18'))),
        );
        $this->assertTrue($this->save($this->data('2027-01-11'))->exists, 'Semester belum mulai');
        $this->assertTrue($this->save($this->data('2027-01-19'))->exists, 'Hari lain');
        $this->assertTrue($this->save($this->data('2027-05-10'))->exists, 'Semester sudah selesai');
        $this->assertArrayHasKey('room_id', $this->errorsFrom(fn () => $this->save($this->data('2027-05-03'))), 'Pertemuan terakhir setelah dua Senin libur');
    }

    public function test_new_class_does_not_clash_with_an_upcoming_trial(): void
    {
        TrialSlot::factory()->on('2027-01-18')->create();
        $data = ClassGroup::factory()->make()->only(['module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open']);

        $this->assertSame(
            ['room_id' => ['Ruang 1 sudah dipakai trial pada 18 Januari 15.30–17.00. Pilih ruang atau sesi lain.']],
            $this->errorsFrom(fn () => app(SaveClassGroup::class)->handle($data)),
        );
        $this->assertTrue(app(SaveClassGroup::class)->handle([...$data, 'weekday' => 2])->exists);

        $this->travelTo('2027-01-20 09:00');
        $this->assertTrue(app(SaveClassGroup::class)->handle($data)->exists, 'Trial sudah lewat');
    }

    /** Sesi trial 14.30–15.30 dan 16.00–17.00 bersinggungan dengan sesi kelas 15.30–17.00. */
    public function test_overlapping_hours_clash_even_in_another_session(): void
    {
        $at = fn (string $start) => ['time_slot_id' => TimeSlot::where('for_trial', true)->where('starts_at', $start)->sole()->id];
        $first = TrialSlot::factory()->on('2027-01-06')->create();

        $this->assertArrayHasKey('room_id', $this->errorsFrom(fn () => $this->save($this->data('2027-01-06', $at('16:00:00')))));
        $this->assertArrayHasKey('instructor_id', $this->errorsFrom(fn () => $this->save($this->data('2027-01-06', [
            ...$at('16:00:00'), 'room_id' => Room::firstWhere('name', 'Ruang 2')->id, 'instructor_id' => $first->instructor_id,
        ]))));
        $this->assertTrue($this->save($this->data('2027-01-06', $at('14:30:00')))->exists, 'Selesai tepat saat sesi lain mulai');

        ClassGroup::factory()->create(); // Senin 15.30, Ruang 1
        $this->assertArrayHasKey('room_id', $this->errorsFrom(fn () => $this->save($this->data('2027-01-18', $at('16:00:00')))));
    }

    public function test_instructor_can_follow_later(): void
    {
        $slot = $this->save($this->data('2027-01-06', ['instructor_id' => null]));
        $this->assertSame('Instruktur menyusul', $slot->instructorLabel());
        $this->assertTrue($this->save($this->data('2027-01-06', ['instructor_id' => null, 'room_id' => Room::firstWhere('name', 'Ruang 2')->id]))->exists);

        $teacher = User::factory()->create(['role' => UserRole::Instructor, 'name' => 'Pak Guru']);
        $this->assertSame('Pak Guru', $this->save(['instructor_id' => $teacher->id], $slot)->instructorLabel());
    }

    public function test_past_dates_and_holidays_are_rejected_but_sundays_are_fine(): void
    {
        $this->assertArrayHasKey('date', $this->errorsFrom(fn () => $this->save($this->data('2026-12-26'))));
        $this->assertSame(['date' => ['Tanggal ini libur (Isra Mikraj).']], $this->errorsFrom(fn () => $this->save($this->data('2027-01-05'))));

        $sunday = $this->save($this->data('2027-01-10', ['time_slot_id' => TimeSlot::firstWhere('for_trial', true)->id]));
        $this->assertSame('Minggu, 10 Januari 2027, 09.00–10.00', $sunday->scheduleLabel());
        $this->travelTo('2026-12-28 15:31');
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
