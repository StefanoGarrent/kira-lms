<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Leads\RelationManagers\FollowUpsRelationManager;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LeadResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staff = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($this->staff);
    }

    public function test_staff_sees_leads_in_table(): void
    {
        $leads = Lead::factory()->count(3)->create();

        Livewire::test(ListLeads::class)->assertCanSeeTableRecords($leads);
    }

    public function test_search_by_local_whatsapp_format_finds_lead(): void
    {
        $match = Lead::factory()->create(['parent_whatsapp' => '6281295031000']);
        $other = Lead::factory()->create(['parent_whatsapp' => '6285700000000']);

        Livewire::test(ListLeads::class)
            ->searchTable('0812-9503')
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_filter_by_status(): void
    {
        $new = Lead::factory()->create(['status' => LeadStatus::New]);
        $dropped = Lead::factory()->create(['status' => LeadStatus::Dropped]);

        Livewire::test(ListLeads::class)
            ->filterTable('status', LeadStatus::New->value)
            ->assertCanSeeTableRecords([$new])
            ->assertCanNotSeeTableRecords([$dropped]);
    }

    public function test_follow_up_is_recorded_with_current_staff(): void
    {
        $lead = Lead::factory()->create();

        Livewire::test(FollowUpsRelationManager::class, ['ownerRecord' => $lead, 'pageClass' => ViewLead::class])
            ->callAction(TestAction::make('create')->table(), [
                'note' => 'Sudah dihubungi, trial Sabtu pukul 10.00.',
                'contacted_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertHasNoActionErrors();

        $followUp = $lead->followUps()->first();
        $this->assertNotNull($followUp);
        $this->assertSame($this->staff->id, $followUp->user_id);
    }

    public function test_editing_source_to_social_media_clears_source_note(): void
    {
        $lead = Lead::factory()->create([
            'source' => LeadSource::SchoolPartnership,
            'source_note' => 'SDN 05 Kalideres',
        ]);

        Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
            ->fillForm(['source' => LeadSource::SocialMedia->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($lead->fresh()->source_note);
    }

    public function test_leads_cannot_be_deleted(): void
    {
        $lead = Lead::factory()->create();

        $this->assertFalse(LeadResource::canDelete($lead));
        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
            ->assertActionDoesNotExist(DeleteAction::class);
        Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
            ->assertActionDoesNotExist(DeleteAction::class);
    }

    public function test_navigation_badge_counts_new_leads(): void
    {
        Lead::factory()->count(2)->create(['status' => LeadStatus::New]);
        Lead::factory()->create(['status' => LeadStatus::TrialScheduled]);

        $this->assertSame('2', LeadResource::getNavigationBadge());
    }

    public function test_view_page_shows_whatsapp_link(): void
    {
        $lead = Lead::factory()->create(['parent_whatsapp' => '6281295031000']);

        $this->get(LeadResource::getUrl('view', ['record' => $lead]))
            ->assertOk()
            ->assertSee('https://wa.me/6281295031000');
    }
}
