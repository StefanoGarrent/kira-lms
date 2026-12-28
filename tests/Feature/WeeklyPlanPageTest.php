<?php

namespace Tests\Feature;

use App\Actions\WeeklyPlan;
use App\Enums\EntryClass;
use App\Enums\UserRole;
use App\Filament\Pages\KelasKurikulum;
use App\Models\ClassGroup;
use App\Models\Module;
use App\Models\ModuleWeek;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Tab Rencana mingguan di Kelas & Kurikulum. */
class WeeklyPlanPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-28 09:00');
    }

    private function page(?User $user = null, EntryClass $class = EntryClass::FantasyZoo): Testable
    {
        $this->actingAs($user ?? User::factory()->create(['role' => UserRole::Admin, 'name' => 'Rina Admin']));

        return Livewire::withQueryParams(['tab' => 'rencana', 'modul' => $class->value])->test(KelasKurikulum::class);
    }

    private function week(int $meeting, EntryClass $class = EntryClass::FantasyZoo): ModuleWeek
    {
        return app(WeeklyPlan::class)->for(Semester::current(), Module::forClass($class))->firstWhere('meeting', $meeting);
    }

    public function test_plan_lists_weeks_with_dates_and_locks(): void
    {
        ClassGroup::factory()->create();
        ClassGroup::factory()->at(4, 1)->create();

        $this->page()->assertOk()
            ->assertSee('Berlaku untuk semua kelas AI Fantasy Zoo.')
            ->assertSee('Senin dan Kamis')
            ->assertSeeInOrder(['11 Jan – 16 Jan', 'Fantasy Zoo', 'Selesai, terkunci', '25 Jan – 30 Jan', 'Whose Big Mouth', 'Sedang berjalan, terkunci', '1 Feb – 6 Feb', 'Talking Elephant', 'Ubah']);
    }

    public function test_week_can_be_edited(): void
    {
        $topics = Module::forClass(EntryClass::FantasyZoo)->topics;
        $this->page()
            ->callAction('ubahMinggu', ['topics' => [$topics[4]->id, $topics[3]->id], 'activity' => 'Latihan'], ['week' => $this->week(4)->id])
            ->assertHasNoActionErrors()
            ->assertSee('Tail-wagging Dog + Talking Elephant + Latihan')
            ->assertSee('Terakhir diubah oleh Rina Admin, 28 Januari 2027 pukul 09.00');
    }

    public function test_weeks_can_be_swapped_with_arrows(): void
    {
        $this->page()->call('geserMinggu', $this->week(5)->id, -1);

        $this->assertSame('Tail-wagging Dog', $this->week(4)->heading());
        $this->assertSame('Talking Elephant', $this->week(5)->heading());
    }

    public function test_locked_week_is_refused_even_when_called_directly(): void
    {
        $this->page()->callAction('ubahMinggu', ['topics' => [], 'activity' => 'Lain'], ['week' => $this->week(2)->id])->assertNotified();
        $this->page()->call('geserMinggu', $this->week(4)->id, -1)->assertNotified();

        $this->assertSame(['Cat Eyes', 'Talking Elephant'], [$this->week(2)->heading(), $this->week(4)->heading()]);
    }

    public function test_instructor_edits_own_module_and_only_reads_others(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Instructor]);
        ClassGroup::factory()->create(['instructor_id' => $teacher->id]);

        $this->page($teacher)->assertSeeHtml("mountAction('ubahMinggu'")->assertActionHidden('tandaiLibur');
        $this->page($teacher, EntryClass::SmartLife)->assertSee('Smart Desk Lamp')->assertDontSeeHtml("mountAction('ubahMinggu'");
        $this->page($teacher, EntryClass::SmartLife)->call('geserMinggu', $this->week(5, EntryClass::SmartLife)->id, 1)->assertForbidden();
    }

    public function test_holiday_can_be_marked_and_cancelled(): void
    {
        $this->page()->callAction('tandaiLibur', ['week' => '2027-03-08', 'note' => 'Libur Lebaran'])->assertHasNoActionErrors();
        $page = $this->page()->assertSeeInOrder(['1 Mar – 6 Mar', 'Snail Tentacles', '8 Mar – 13 Mar', 'Minggu libur', 'Libur Lebaran', '15 Mar – 20 Mar', 'Scorpion']);

        $page->callAction('batalkanLibur', arguments: ['week' => '2027-03-08'])->assertDontSee('Minggu libur');
    }

    public function test_unknown_module_falls_back_to_the_first(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Director]));
        Livewire::withQueryParams(['tab' => 'rencana', 'modul' => 'xyz'])->test(KelasKurikulum::class)
            ->assertOk()->assertSet('modul', 'ai_fantasy_zoo');
    }
}
