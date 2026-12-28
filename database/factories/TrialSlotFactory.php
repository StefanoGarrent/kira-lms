<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Room;
use App\Models\TimeSlot;
use App\Models\TrialSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrialSlot> */
class TrialSlotFactory extends Factory
{
    /** Bawaan: tujuh hari lagi, sesi 1, Aurora, instruktur baru. */
    public function definition(): array
    {
        return [
            'date' => today()->addWeek()->toDateString(),
            'time_slot_id' => fn () => TimeSlot::firstWhere('number', 1)->id,
            'room_id' => fn () => Room::firstWhere('name', 'Aurora')->id,
            'instructor_id' => User::factory()->state(['role' => UserRole::Instructor]),
            'capacity' => 10,
            'is_open' => true,
        ];
    }

    public function on(string $date, int $slot = 1, int $room = 1): static
    {
        return $this->state(fn () => [
            'date' => $date,
            'time_slot_id' => TimeSlot::firstWhere('number', $slot)->id,
            'room_id' => Room::firstWhere('name', Room::orderBy('id')->pluck('name')[$room - 1])->id,
        ]);
    }
}
