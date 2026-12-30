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

    public function test_referral_code_is_listed_and_searchable(): void
    {
        $match = Lead::factory()->create(['referral_code' => 'SALES01']);
        // "01" pada kode bukan potongan nomor WhatsApp (621...).
        $other = Lead::factory()->create(['parent_whatsapp' => '6281262100000']);

        Livewire::test(ListLeads::class)
            ->assertTableColumnHasDescription('created_at', 'Referral SALES01', $match)
            ->assertTableColumnDoesNotHaveDescription('created_at', 'Referral', $other)
            ->searchTable('sales01')
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }

    public function test_view_page_shows_referral_code_and_staff_can_correct_it(): void
    {
        $lead = Lead::factory()->create(['referral_code' => 'SALES01']);

        Livewire::test(ViewLead::class, ['record' => $lead->id])->assertSee('Kode referral')->assertSee('SALES01');
        Livewire::test(EditLead::class, ['record' => $lead->id])
            ->fillForm(['referral_code' => 'sales02'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('SALES02', $lead->fresh()->referral_code);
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

    public function test_staff_can_delete_lead_and_it_is_recorded(): void
    {
        $lead = Lead::factory()->create();

        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertSoftDeleted($lead);
        $this->assertSame($this->staff->id, Lead::withTrashed()->find($lead->id)->deleted_by);
    }

    public function test_deleted_lead_can_be_restored(): void
    {
        $lead = Lead::factory()->create();
        $lead->delete();

        Livewire::test(ListLeads::class)
            ->filterTable('trashed', true)
            ->callAction(TestAction::make('restore')->table($lead));

        $this->assertNotSoftDeleted($lead);
        $this->assertNull($lead->fresh()->deleted_by);
    }

    public function test_deleted_lead_is_hidden_from_default_list(): void
    {
        $kept = Lead::factory()->create();
        $deleted = Lead::factory()->create();
        $deleted->delete();

        Livewire::test(ListLeads::class)
            ->assertCanSeeTableRecords([$kept])
            ->assertCanNotSeeTableRecords([$deleted]);
    }

    public function test_leads_cannot_be_force_deleted(): void
    {
        $this->assertFalse(LeadResource::canForceDelete(Lead::factory()->create()));
    }

    public function test_staff_can_approve_new_lead(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('approve')->table($lead))
            ->assertHasNoActionErrors();

        $lead->refresh();
        $this->assertSame(LeadStatus::Approved, $lead->status);
        $this->assertSame($this->staff->id, $lead->decided_by);
        $this->assertNotNull($lead->decided_at);
    }

    public function test_reject_requires_reason(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);

        Livewire::test(ListLeads::class)
            ->callAction(TestAction::make('reject')->table($lead), ['rejection_reason' => ''])
            ->assertHasActionErrors(['rejection_reason' => 'required']);

        $this->assertSame(LeadStatus::New, $lead->fresh()->status);
    }

    public function test_staff_can_reject_with_reason(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);

        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
            ->callAction('reject', ['rejection_reason' => 'Usia anak belum sesuai kelas yang dipilih.'])
            ->assertHasNoActionErrors();

        $lead->refresh();
        $this->assertSame(LeadStatus::Rejected, $lead->status);
        $this->assertSame('Usia anak belum sesuai kelas yang dipilih.', $lead->rejection_reason);
    }

    public function test_approving_clears_previous_rejection_reason(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::Rejected, 'rejection_reason' => 'Data kurang']);

        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])->callAction('approve');

        $this->assertNull($lead->fresh()->rejection_reason);
    }

    public function test_approve_action_hidden_for_enrolled_lead(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::Enrolled]);

        Livewire::test(ListLeads::class)
            ->assertActionHidden(TestAction::make('approve')->table($lead));
    }

    public function test_whatsapp_link_for_approved_lead_contains_status_page_message(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::Approved, 'parent_whatsapp' => '6281295031000']);

        $this->get(LeadResource::getUrl('view', ['record' => $lead]))
            ->assertOk()
            ->assertSee('https://wa.me/6281295031000?text=', false)
            ->assertSee(urlencode(route('status.show')), false);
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

    public function test_view_page_shows_domicile(): void
    {
        $lead = Lead::factory()->create(['parent_domicile' => 'Menteng, Jakarta Pusat']);

        Livewire::test(ViewLead::class, ['record' => $lead->getRouteKey()])
            ->assertSee('Domisili')
            ->assertSee('Menteng, Jakarta Pusat');
    }

    /** Pendaftar dari formulir lama belum punya domisili; staf tetap bisa melengkapi data lain. */
    public function test_old_lead_without_domicile_can_be_edited(): void
    {
        $lead = Lead::factory()->create(['parent_domicile' => null, 'child_school' => null, 'child_email' => null]);

        Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
            ->fillForm(['child_email' => 'anak@example.com'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('anak@example.com', $lead->fresh()->child_email);

        Livewire::test(EditLead::class, ['record' => $lead->getRouteKey()])
            ->fillForm(['parent_domicile' => 'Kalideres, Jakarta Barat'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('Kalideres, Jakarta Barat', $lead->fresh()->parent_domicile);
    }

    /** Angka di menu dan lonceng ikut berubah tanpa memuat ulang halaman (28 Des 2026). */
    public function test_decisions_refresh_the_menu_and_bell_counts(): void
    {
        $this->actingAs(\App\Models\User::factory()->create(['role' => \App\Enums\UserRole::Admin]));
        $table = fn (string $action, array $data = []) => \Livewire\Livewire::test(\App\Filament\Resources\Leads\Pages\ListLeads::class)
            ->callAction(\Filament\Actions\Testing\TestAction::make($action)->table(\App\Models\Lead::factory()->create()), $data)
            ->assertDispatched('refresh-sidebar')->assertDispatched('refresh-topbar');

        $table('approve');
        $table('reject', ['rejection_reason' => 'Contoh']);
    }
}
