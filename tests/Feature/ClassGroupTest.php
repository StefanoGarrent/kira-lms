<?php

namespace Tests\Feature;

use App\Actions\SaveClassGroup;
use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Room;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClassGroupTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function data(array $changes = []): array
    {
        return [...ClassGroup::factory()->make()->only([
            'module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open',
        ]), ...$changes];
    }

    private function save(array $data, ?ClassGroup $group = null): ClassGroup
    {
        return app(SaveClassGroup::class)->handle($data, $group);
    }

    /** @return array<string, list<string>> */
    private function errorsFrom(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Seharusnya ditolak.');
    }

    private function seat(ClassGroup $group): ClassChoice
    {
        return ClassChoice::create([
            'lead_id' => Lead::factory()->create(['status' => LeadStatus::Approved])->id,
            'semester_id' => $group->semester_id, 'module_id' => $group->module_id,
            'class_group_id' => $group->id, 'status' => ChoiceStatus::Pending,
        ]);
    }

    public function test_class_is_saved_in_the_current_semester(): void
    {
        $group = $this->save($this->data());

        $this->assertSame('Senin, 15.30–17.00', $group->scheduleLabel());
        $this->assertSame(10, $group->seatsLeft());
        $this->assertSame(Semester::current()->id, $group->semester_id);
        $this->assertSame(['Senin 1 sesi 1', 'Senin 1 sesi 1'], [$group->name(), $group->fullName()]);
    }

    /** Pak Andi, 30 Des 2026: nama hari, nomor ruang, lalu sesi. */
    public function test_class_name_follows_day_room_and_session(): void
    {
        $name = fn (int $day, int $slot, int $room) => ClassGroup::factory()->at($day, $slot, $room)->create()->fullName();

        $this->assertSame(['Aurora 1 sesi 1 (Selasa)', 'Sora 1 sesi 2 (Rabu)', 'Vortex 3 sesi 1 (Kamis)', 'Nova 4 sesi 2 (Jumat)', 'Kira 2 sesi 1 (Sabtu)'],
            [$name(2, 1, 1), $name(3, 2, 1), $name(4, 1, 3), $name(5, 2, 4), $name(6, 1, 2)]);
        Room::firstWhere('name', 'Ruang 1')->update(['name' => 'Lab Robotik']);
        $this->assertSame('Sora Lab Robotik sesi 1', ClassGroup::factory()->at(3, 1, 1)->create()->name());
    }

    public function test_room_clash_is_rejected(): void
    {
        ClassGroup::factory()->create();

        $this->assertSame(
            ['room_id' => ['Ruang 1 sudah dipakai AI Fantasy Zoo pada Senin sesi 1. Pilih ruang atau sesi lain.']],
            $this->errorsFrom(fn () => $this->save($this->data())),
        );
    }

    public function test_instructor_clash_is_rejected(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Instructor, 'name' => 'Pak Guru']);
        ClassGroup::factory()->create(['instructor_id' => $teacher->id]);

        $errors = $this->errorsFrom(fn () => $this->save($this->data([
            'instructor_id' => $teacher->id, 'room_id' => Room::firstWhere('name', 'Ruang 2')->id,
        ])));

        $this->assertSame(['instructor_id' => ['Pak Guru sudah mengajar AI Fantasy Zoo pada Senin sesi 1. Pilih instruktur atau sesi lain.']], $errors);
    }

    public function test_same_room_in_another_session_is_allowed(): void
    {
        $first = ClassGroup::factory()->create();
        $data = [...$this->data(), ...ClassGroup::factory()->at(1, 2)->make()->only(['time_slot_id'])];

        $this->assertTrue($this->save([...$data, 'instructor_id' => $first->instructor_id])->exists);
    }

    public function test_day_session_and_module_are_fixed_once_students_are_in(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group);
        $data = $group->only(['module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'capacity', 'is_open']);

        $this->assertArrayHasKey('weekday', $this->errorsFrom(fn () => $this->save([...$data, 'weekday' => 2], $group)));

        $room = Room::firstWhere('name', 'Ruang 3');
        $teacher = User::factory()->create(['role' => UserRole::Instructor]);
        $this->save([...$data, 'room_id' => $room->id, 'instructor_id' => $teacher->id], $group);
        $this->assertSame([$room->id, $teacher->id], [$group->refresh()->room_id, $group->instructor_id]);
    }

    public function test_empty_class_can_move_and_be_deleted(): void
    {
        $group = ClassGroup::factory()->create();
        $this->save([...$this->data(), 'weekday' => 4], $group);
        $this->assertSame('Kamis', $group->refresh()->dayName());

        app(SaveClassGroup::class)->delete($group);
        $this->assertModelMissing($group);
    }

    public function test_class_with_students_cannot_be_deleted(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group);

        $this->assertArrayHasKey('class_group', $this->errorsFrom(fn () => app(SaveClassGroup::class)->delete($group)));
        $this->assertModelExists($group);
    }

    /** Pilihan milik calon siswa yang sudah dihapus tidak menahan penghapusan kelas. */
    public function test_class_left_only_by_deleted_leads_can_be_deleted(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group)->lead->delete();

        app(SaveClassGroup::class)->delete($group);
        $this->assertModelMissing($group);
    }

    public function test_capacity_cannot_go_below_taken_seats(): void
    {
        $group = ClassGroup::factory()->create();
        $this->seat($group);
        $this->seat($group);
        $data = $group->only(['module_id', 'weekday', 'time_slot_id', 'room_id', 'instructor_id', 'is_open']);

        $this->assertArrayHasKey('capacity', $this->errorsFrom(fn () => $this->save([...$data, 'capacity' => 1], $group)));
        $this->assertSame(2, $this->save([...$data, 'capacity' => 2], $group)->capacity);
    }

    public function test_instructor_must_be_an_active_instructor(): void
    {
        foreach ([['role' => UserRole::Parent], ['role' => UserRole::Instructor, 'is_active' => false]] as $state) {
            $user = User::factory()->create($state);
            $this->assertArrayHasKey('instructor_id', $this->errorsFrom(fn () => $this->save($this->data(['instructor_id' => $user->id]))));
        }
    }

    public function test_only_super_admin_and_operations_manager_manage_classes(): void
    {
        $group = ClassGroup::factory()->module(EntryClass::SmartLife)->create();

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);
            $manages = in_array($role, [UserRole::Admin, UserRole::OperationsManager], true);
            $views = $manages || in_array($role, [UserRole::Director, UserRole::Instructor], true);

            $this->assertSame($manages, $user->can('create', ClassGroup::class), $role->value);
            $this->assertSame($manages, $user->can('update', $group), $role->value);
            $this->assertSame($manages, $user->can('delete', $group), $role->value);
            $this->assertSame($views, $user->can('viewAny', ClassGroup::class), $role->value);
        }
    }
}
