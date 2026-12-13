<?php

namespace Tests\Feature;

use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_lead_defaults_to_status_new(): void
    {
        $lead = Lead::factory()->create();

        $this->assertSame(LeadStatus::New, $lead->fresh()->status);
        $this->assertInstanceOf(LeadSource::class, $lead->source);
        $this->assertInstanceOf(EntryClass::class, $lead->entry_class);
    }

    public function test_active_scope_excludes_enrolled_and_dropped_leads(): void
    {
        $active = Lead::factory()->create(['status' => LeadStatus::TrialScheduled]);
        Lead::factory()->create(['status' => LeadStatus::Enrolled]);
        Lead::factory()->create(['status' => LeadStatus::Dropped]);

        $this->assertSame([$active->id], Lead::active()->pluck('id')->all());
    }

    public function test_follow_up_is_stored_on_lead(): void
    {
        $lead = Lead::factory()->create();

        $lead->followUps()->create([
            'note' => 'Sudah dihubungi via WA, minta jadwal trial Sabtu.',
            'contacted_at' => now(),
        ]);

        $this->assertCount(1, $lead->fresh()->followUps);
    }

    public function test_status_labels_are_indonesian(): void
    {
        $this->assertSame('Baru', LeadStatus::New->label());
        $this->assertSame('Menunggu kelas', LeadStatus::WaitingClass->label());
        $this->assertSame('Iklan / Instagram (media sosial)', LeadSource::SocialMedia->label());
        $this->assertSame('AI Fantasy Zoo (SD 1–3)', EntryClass::FantasyZoo->label());
    }
}
