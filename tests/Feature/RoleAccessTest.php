<?php

namespace Tests\Feature;

use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Pages\ViewLead;
use App\Filament\Resources\Leads\RelationManagers\FollowUpsRelationManager;
use App\Models\Lead;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Hak akses per peran (PB-07, rancangan 28 Des 2026). */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function actAs(UserRole $role): User
    {
        $this->actingAs($user = User::factory()->create(['role' => $role]));

        return $user;
    }

    public static function leadAbilities(): array
    {
        // lihat, ubah, tambah, putuskan (setujui, tolak, hapus, catatan)
        return [
            'super admin' => [UserRole::Admin, true, true, true, true],
            'manajer' => [UserRole::OperationsManager, true, true, true, true],
            'kepala cabang' => [UserRole::BranchHead, true, true, true, true],
            'direktur' => [UserRole::Director, true, true, false, false],
            'instruktur' => [UserRole::Instructor, false, false, false, false],
            'orang tua' => [UserRole::Parent, false, false, false, false],
            'siswa' => [UserRole::Student, false, false, false, false],
        ];
    }

    #[DataProvider('leadAbilities')]
    public function test_lead_abilities_follow_the_role(UserRole $role, bool $view, bool $edit, bool $create, bool $decide): void
    {
        $user = User::factory()->create(['role' => $role]);
        $lead = Lead::factory()->create();

        $this->assertSame(
            [$view, $view, $edit, $create, $decide, $decide, $decide, $decide],
            [
                $user->can('viewAny', Lead::class), $user->can('view', $lead), $user->can('update', $lead), $user->can('create', Lead::class),
                $user->can('decide', Lead::class), $user->can('delete', $lead), $user->can('deleteAny', Lead::class), $user->can('restore', $lead),
            ],
        );
    }

    public function test_inactive_staff_has_no_access(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin, 'is_active' => false]);

        $this->assertFalse($user->can('viewAny', Lead::class));
        $this->assertFalse($user->can('decide', Lead::class));
    }

    public function test_instructor_does_not_see_applicants_anywhere(): void
    {
        $lead = Lead::factory()->create(['child_name' => 'Pendaftar Rahasia']);
        $this->actAs(UserRole::Instructor);

        $this->get('/panel')->assertOk()->assertDontSee('Pendaftar Rahasia')->assertDontSee('data-waiting-bell', false)
            ->assertDontSee('Asal pendaftar')->assertDontSee('menunggu persetujuan');
        $this->get('/panel/leads')->assertForbidden();
        $this->get("/panel/leads/{$lead->id}")->assertForbidden();
        $this->get("/panel/leads/{$lead->id}/edit")->assertForbidden();
    }

    public function test_director_corrects_data_but_does_not_decide(): void
    {
        $lead = Lead::factory()->create(['status' => LeadStatus::New]);
        $this->actAs(UserRole::Director);

        $this->get('/panel')->assertOk()->assertSee('data-waiting-bell', false);
        Livewire::test(ListLeads::class)
            ->assertActionHidden(TestAction::make('approve')->table($lead))
            ->assertActionHidden(TestAction::make('reject')->table($lead))
            ->assertActionHidden(TestAction::make('delete')->table($lead))
            ->assertActionHidden('create');
        Livewire::test(ViewLead::class, ['record' => $lead->id])
            ->assertActionHidden('approve')->assertActionHidden('reject')->assertActionHidden('delete')->assertActionVisible('edit');

        Livewire::test(EditLead::class, ['record' => $lead->id])
            ->assertFormFieldDisabled('status')
            ->fillForm(['child_school' => 'SD Hasil Koreksi', 'status' => LeadStatus::Approved->value])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame(['SD Hasil Koreksi', LeadStatus::New], [$lead->refresh()->child_school, $lead->status]);
    }

    public function test_only_deciders_add_follow_up_notes(): void
    {
        $lead = Lead::factory()->create();
        $table = fn () => Livewire::test(FollowUpsRelationManager::class, ['ownerRecord' => $lead, 'pageClass' => ViewLead::class]);

        $this->actAs(UserRole::Director);
        $table()->assertActionHidden(TestAction::make('create')->table());
        $this->actAs(UserRole::BranchHead);
        $table()->assertActionVisible(TestAction::make('create')->table());
    }
}
