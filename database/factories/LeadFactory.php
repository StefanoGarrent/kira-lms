<?php

namespace Database\Factories;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'child_name' => fake('id_ID')->firstName().' '.fake('id_ID')->lastName(),
            'child_birth_date' => now()->subYears(fake()->numberBetween(6, 16))->subDays(fake()->numberBetween(0, 300))->toDateString(),
            'child_school' => 'SD Negeri '.fake()->numberBetween(1, 20).' Kalideres',
            'child_grade' => 'SD kelas '.fake()->numberBetween(1, 6),
            'entry_class' => fake()->randomElement([EntryClass::FantasyZoo, EntryClass::SmartLife]), // jenjang yang dibuka
            'parent_name' => fake('id_ID')->name(),
            'parent_domicile' => 'Kalideres, Jakarta Barat',
            'parent_whatsapp' => '62812'.fake()->numerify('########'),
            'child_email' => fake()->unique()->safeEmail(),
            'parent_email' => fake()->unique()->safeEmail(),
            'source' => LeadSource::SocialMedia,
            'source_note' => null,
            'consent_at' => now(),
        ];
    }
}
