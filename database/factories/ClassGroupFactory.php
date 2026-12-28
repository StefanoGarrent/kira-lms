<?php

namespace Database\Factories;

use App\Enums\EntryClass;
use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\Room;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClassGroup> */
class ClassGroupFactory extends Factory
{
    /** Bawaan: AI Fantasy Zoo, Senin sesi 1, Aurora, instruktur baru. */
    public function definition(): array
    {
        return [
            'semester_id' => fn () => Semester::current()->id,
            'module_id' => fn () => Module::forClass(EntryClass::FantasyZoo)->id,
            'weekday' => 1,
            'time_slot_id' => fn () => TimeSlot::firstWhere('number', 1)->id,
            'room_id' => fn () => Room::firstWhere('name', 'Aurora')->id,
            'instructor_id' => User::factory()->state(['role' => UserRole::Instructor]),
            'capacity' => 10,
            'is_open' => true,
        ];
    }

    public function module(EntryClass $class): static
    {
        return $this->state(fn () => ['module_id' => Module::forClass($class)->id]);
    }

    public function at(int $weekday, int $slot, int $room = 1): static
    {
        return $this->state(fn () => [
            'weekday' => $weekday,
            'time_slot_id' => TimeSlot::firstWhere('number', $slot)->id,
            'room_id' => Room::firstWhere('name', Room::orderBy('id')->pluck('name')[$room - 1])->id,
        ]);
    }
}
