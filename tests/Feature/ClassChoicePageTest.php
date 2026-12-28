<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Pages\PilihanJadwal;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Layar Pilihan Jadwal: keputusan staf pendaftaran. */
class ClassChoicePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00');
    }

    private function page(string $tab = 'menunggu', UserRole $role = UserRole::BranchHead): Testable
    {
        $this->actingAs(User::factory()->create(['role' => $role]));

        return Livewire::withQueryParams(['tab' => $tab])->test(PilihanJadwal::class);
    }

    private function choice(ClassGroup $group, string $name = 'Rani Contoh'): ClassChoice
    {
        $lead = Lead::factory()->create(['child_name' => $name, 'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo]);

        return app(ClassChoices::class)->choose($lead, $group, User::factory()->create(['role' => UserRole::Parent]));
    }

    public function test_waiting_choices_are_listed_with_a_menu_badge(): void
    {
        $this->assertNull(PilihanJadwal::getNavigationBadge());
        $this->choice(ClassGroup::factory()->create());

        $this->page()->assertOk()->assertSeeInOrder(['Menunggu', 'Rani Contoh', 'AI Fantasy Zoo', 'Senin, 15.30–17.00', 'Sisa 9 kursi', 'Konfirmasi', 'Pindahkan', 'Tolak']);
        $this->assertSame('1', PilihanJadwal::getNavigationBadge());
    }

    public function test_choice_can_be_confirmed(): void
    {
        $choice = $this->choice(ClassGroup::factory()->create());
        $this->page()->callAction('konfirmasi', arguments: ['choice' => $choice->id])->assertNotified('Jadwal dikonfirmasi')
            ->assertDispatched('refresh-sidebar');

        $this->assertSame(ChoiceStatus::Confirmed, $choice->refresh()->status);
        $this->page('dikonfirmasi')->assertSee('Rani Contoh');
    }

    public function test_choice_can_be_moved_only_to_classes_with_seats(): void
    {
        $choice = $this->choice(ClassGroup::factory()->create());
        $thursday = ClassGroup::factory()->at(4, 1)->create();
        $full = ClassGroup::factory()->at(5, 1)->create(['capacity' => 1]);
        $this->choice($full, 'Anak Lain');
        $magic = ClassGroup::factory()->module(EntryClass::MagicWorld)->at(6, 1)->create();

        $page = $this->page();
        $this->assertSame([$thursday->id], array_keys($page->instance()->moveOptions($choice)));

        $page->callAction('pindahkan', ['class_group_id' => $magic->id], ['choice' => $choice->id])->assertHasActionErrors(['class_group_id']);
        $page->unmountAction()->callAction('pindahkan', ['class_group_id' => $thursday->id], ['choice' => $choice->id])->assertHasNoActionErrors();
        $this->assertSame([ChoiceStatus::Confirmed, $thursday->id], [$choice->refresh()->status, $choice->class_group_id]);
    }

    public function test_rejecting_needs_a_reason(): void
    {
        $choice = $this->choice(ClassGroup::factory()->create());
        $page = $this->page()->callAction('tolak', ['reason' => ''], ['choice' => $choice->id])->assertHasActionErrors(['reason']);
        $page->unmountAction()->callAction('tolak', ['reason' => 'Kelas digabung'], ['choice' => $choice->id])->assertHasNoActionErrors();

        $this->assertSame('Kelas digabung', $choice->refresh()->reason);
        $this->page('belum')->assertSeeInOrder(['Rani Contoh', 'Pilihan sebelumnya ditolak']);
    }

    public function test_waitlisted_child_can_be_placed(): void
    {
        $group = ClassGroup::factory()->create(['capacity' => 1]);
        $this->choice($group, 'Anak Pertama');
        $lead = Lead::factory()->create(['child_name' => 'Bima Contoh', 'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo]);
        $waiting = app(ClassChoices::class)->joinWaitlist($lead, User::factory()->create(['role' => UserRole::Parent]));
        $extra = ClassGroup::factory()->at(2, 1)->create();

        $this->page('tunggu')->assertSee('Bima Contoh')
            ->callAction('pindahkan', ['class_group_id' => $extra->id], ['choice' => $waiting->id])->assertHasNoActionErrors();
        $this->assertSame(ChoiceStatus::Confirmed, $waiting->refresh()->status);
    }

    public function test_children_without_a_choice_are_listed_with_what_is_missing(): void
    {
        Lead::factory()->create(['child_name' => 'Anak Baru', 'status' => LeadStatus::New]);
        Lead::factory()->create(['child_name' => 'Belum Trial', 'status' => LeadStatus::Approved, 'entry_class' => EntryClass::SmartLife]);
        $undecided = Lead::factory()->create(['child_name' => 'Belum Modul', 'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::Undecided]);
        Lead::factory()->create(['child_name' => 'Siap Pilih', 'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::SmartLife]);

        $this->page('belum')->assertDontSee('Anak Baru')
            ->assertSeeInOrder(['Belum Modul', 'Modul belum ditetapkan', 'Belum Trial', 'Belum memutuskan trial', 'Siap Pilih', 'Belum memilih jadwal'])
            ->callAction('tetapkanModul', ['placement_class' => EntryClass::MagicWorld->value], ['lead' => $undecided->id])
            ->assertHasNoActionErrors();
        $this->assertSame(EntryClass::MagicWorld, $undecided->refresh()->placement());
    }

    public function test_stale_choice_shows_a_message(): void
    {
        $choice = $this->choice(ClassGroup::factory()->create());
        $page = $this->page();
        $choice->lead->delete();

        $page->callAction('konfirmasi', arguments: ['choice' => $choice->id])->assertNotified('Pilihan ini sudah tidak ada. Muat ulang halaman.');
    }

    /** Calon siswa yang dihapus tidak ikut tampil dan tidak dihitung di angka menu. */
    public function test_deleted_leads_are_not_counted(): void
    {
        $this->choice(ClassGroup::factory()->create())->lead->delete();

        $this->assertNull(PilihanJadwal::getNavigationBadge());
        $this->page()->assertDontSee('Rani Contoh');
    }

    public function test_only_registration_staff_can_open_it(): void
    {
        foreach (UserRole::staff() as $role) {
            $allowed = in_array($role, [UserRole::Admin, UserRole::OperationsManager, UserRole::BranchHead], true);
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/panel/pilihan-jadwal')->assertStatus($allowed ? 200 : 403);
        }
    }
}
