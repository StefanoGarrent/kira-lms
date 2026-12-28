<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Actions\Students;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\Pages\ViewStudent;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Menu Siswa di panel (PB-13, mockup disetujui 28 Des 2026). */
class StudentResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private ClassGroup $zoo;

    private Student $rani;

    private Student $bima;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 09:00');
        $this->manager = User::factory()->create(['role' => UserRole::OperationsManager]);
        $this->zoo = ClassGroup::factory()->create();
        $this->rani = $this->enrol('Rani Contoh', $this->zoo);
        $this->bima = $this->enrol('Bima Contoh', ClassGroup::factory()->module(EntryClass::SmartLife)->at(2, 2)->create());
    }

    private function enrol(string $name, ClassGroup $group): Student
    {
        $lead = Lead::factory()->create([
            'child_name' => $name, 'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::from($group->module->code),
            'parent_name' => 'Wali '.$name, 'parent_whatsapp' => '6281299990000', 'child_school' => 'SD Contoh Satu',
        ]);
        app(ClassChoices::class)->confirm(app(ClassChoices::class)->choose($lead, $group, $this->manager), $this->manager);

        return $lead->refresh()->student;
    }

    private function actAs(UserRole $role): static
    {
        return $this->actingAs(User::factory()->create(['role' => $role]));
    }

    public function test_list_searches_and_filters(): void
    {
        $this->actingAs($this->manager);

        Livewire::test(ListStudents::class)
            ->assertCanSeeTableRecords([$this->rani, $this->bima])
            ->assertSee(['KIRA-2027-0001', 'Rani Contoh', 'Aurora 1 (Senin)'])
            ->searchTable('Bima')->assertCanSeeTableRecords([$this->bima])->assertCanNotSeeTableRecords([$this->rani])
            ->searchTable('2027-0001')->assertCanSeeTableRecords([$this->rani])->assertCanNotSeeTableRecords([$this->bima])
            ->searchTable('')
            ->filterTable('module', Module::forClass(EntryClass::SmartLife)->id)->assertCanSeeTableRecords([$this->bima])->assertCanNotSeeTableRecords([$this->rani])
            ->resetTableFilters()
            ->filterTable('class_group', $this->zoo->id)->assertCanSeeTableRecords([$this->rani])->assertCanNotSeeTableRecords([$this->bima]);
    }

    public function test_tabs_separate_active_and_left_students(): void
    {
        app(Students::class)->leave($this->rani, 'Pindah kota', $this->manager);
        $this->actingAs($this->manager);

        Livewire::test(ListStudents::class)->assertCanSeeTableRecords([$this->bima])->assertCanNotSeeTableRecords([$this->rani])
            ->set('activeTab', 'berhenti')->assertCanSeeTableRecords([$this->rani])->assertCanNotSeeTableRecords([$this->bima])
            ->set('activeTab', 'semua')->assertCanSeeTableRecords([$this->rani, $this->bima]);
    }

    public function test_detail_shows_class_child_parent_and_history(): void
    {
        $this->actingAs($this->manager)->get("/panel/siswa/{$this->rani->id}")->assertOk()
            ->assertSee(['KIRA-2027-0001', 'Rani Contoh', 'AI Fantasy Zoo', 'Aurora', $this->zoo->instructor->name, 'SD Contoh Satu', 'Wali Rani Contoh', '6281299990000', 'Menjadi siswa resmi', '18 Januari 2027']);
    }

    public function test_manager_marks_left_and_reopens(): void
    {
        $this->actingAs($this->manager);
        $page = fn () => Livewire::test(ViewStudent::class, ['record' => $this->rani->id]);

        $page()->assertActionHidden('aktifkan')->callAction('berhenti', ['reason' => ''])->assertHasActionErrors(['reason']);
        $page()->callAction('berhenti', ['reason' => 'Pindah kota'])->assertHasNoActionErrors();
        $this->assertSame(StudentStatus::Left, $this->rani->refresh()->status);

        $page()->assertSee(['Pindah kota', 'AI Fantasy Zoo, Aurora 1 (Senin)'])->assertActionHidden('berhenti')->callAction('aktifkan');
        $this->assertSame(LeadStatus::WaitingClass, $this->rani->lead->refresh()->status);
        $page()->assertActionHidden('aktifkan');
    }

    public function test_director_views_and_corrects_only(): void
    {
        $this->actAs(UserRole::Director);

        Livewire::test(ViewStudent::class, ['record' => $this->rani->id])
            ->assertActionVisible('ubah')->assertActionHidden('berhenti');
    }

    public function test_instructor_sees_own_students_without_contacts(): void
    {
        $this->actingAs($this->zoo->instructor);

        Livewire::test(ListStudents::class)->assertCanSeeTableRecords([$this->rani])->assertCanNotSeeTableRecords([$this->bima]);
        $this->get("/panel/siswa/{$this->rani->id}")->assertOk()
            ->assertSee(['Rani Contoh', 'SD Contoh Satu', 'KIRA-2027-0001'])
            ->assertDontSee('Wali Rani Contoh')->assertDontSee('6281299990000')->assertDontSee($this->rani->lead->parent_email)->assertDontSee($this->rani->lead->child_email);
        $this->get("/panel/siswa/{$this->bima->id}")->assertNotFound();
        Livewire::test(ViewStudent::class, ['record' => $this->rani->id])
            ->assertActionHidden('ubah')->assertActionHidden('berhenti')->assertActionHidden('whatsapp');
        $this->assertFalse($this->zoo->instructor->can('view', $this->bima));
    }

    public function test_branch_head_has_no_student_menu(): void
    {
        $this->actAs(UserRole::BranchHead);

        $this->get('/panel/siswa')->assertForbidden();
        $this->get("/panel/siswa/{$this->rani->id}")->assertForbidden();
    }

    public function test_students_are_not_created_or_deleted_by_hand(): void
    {
        $this->assertFalse($this->manager->can('create', Student::class));
        $this->assertFalse($this->manager->can('delete', $this->rani));
    }
}
