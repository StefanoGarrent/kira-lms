<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Actions\Students;
use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Siswa resmi dan nomor induk (PB-13): dibuat otomatis saat jadwal dikonfirmasi. */
class StudentTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 09:00');
        $this->staff = User::factory()->create(['role' => UserRole::OperationsManager]);
    }

    private function choice(?ClassGroup $group = null, ?Lead $lead = null): ClassChoice
    {
        $lead ??= Lead::factory()->create(['status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo]);

        return app(ClassChoices::class)->choose($lead, $group ?? ClassGroup::first() ?? ClassGroup::factory()->create(), $this->staff);
    }

    private function enrol(?ClassGroup $group = null): Student
    {
        $choice = $this->choice($group);
        app(ClassChoices::class)->confirm($choice, $this->staff);

        return $choice->lead->refresh()->student;
    }

    private function assertRefused(callable $callback, string $key): void
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());

            return;
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_confirming_a_schedule_makes_an_official_student(): void
    {
        $student = $this->enrol();

        // Dikonfirmasi tahun 2026 untuk semester 2027: nomor mengikuti tahun semester.
        $this->assertSame(['KIRA-2027-0001', StudentStatus::Active], [$student->number, $student->status]);
        $this->assertTrue($student->joined_at->isSameDay('2026-12-29'));
        $this->assertSame('KIRA-2027-0002', $this->enrol()->number);
    }

    public function test_moving_to_another_class_keeps_the_number(): void
    {
        $student = $this->enrol();
        app(ClassChoices::class)->move($student->lead->classChoice, ClassGroup::factory()->at(4, 1)->create(), $this->staff);

        $this->assertSame(['KIRA-2027-0001', 1], [$student->refresh()->number, Student::count()]);
    }

    public function test_placing_from_the_waitlist_also_gives_a_number(): void
    {
        $full = ClassGroup::factory()->create(['capacity' => 1]);
        $this->choice($full);
        $lead = Lead::factory()->create(['status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo]);
        $waiting = app(ClassChoices::class)->joinWaitlist($lead, $this->staff);
        $this->assertNull($lead->student);

        app(ClassChoices::class)->move($waiting, ClassGroup::factory()->at(4, 1)->create(), $this->staff);
        $this->assertSame('KIRA-2027-0001', $lead->refresh()->student->number);
    }

    public function test_a_failed_confirmation_uses_no_number(): void
    {
        $choice = $this->choice();
        app(ClassChoices::class)->reject($choice, 'Bentrok', $this->staff);
        $this->assertRefused(fn () => app(ClassChoices::class)->confirm($choice, $this->staff), 'choice');

        $this->assertSame(0, Student::count());
    }

    public function test_leaving_frees_the_seat_and_keeps_the_history(): void
    {
        $student = $this->enrol();
        $group = $student->lead->classChoice->classGroup;
        $this->assertSame(9, $group->seatsLeft());

        $this->assertRefused(fn () => app(Students::class)->leave($student, '  ', $this->staff), 'reason');
        app(Students::class)->leave($student, ' Pindah kota ', $this->staff);

        $student->refresh();
        $this->assertSame([StudentStatus::Left, 'Pindah kota', 'KIRA-2027-0001', 'AI Fantasy Zoo, Aurora 1 (Senin)'],
            [$student->status, $student->left_reason, $student->number, $student->last_class]);
        $this->assertNotNull($student->left_at);
        $this->assertSame([10, LeadStatus::Dropped], [$group->seatsLeft(), $student->lead->status]);
        $this->assertRefused(fn () => app(Students::class)->leave($student, 'Lagi', $this->staff), 'student');
    }

    public function test_returning_student_uses_the_old_number(): void
    {
        $student = $this->enrol();
        app(Students::class)->leave($student, 'Cuti', $this->staff);
        $other = $this->enrol();

        app(Students::class)->reopen($student->refresh(), $this->staff);
        $this->assertSame([StudentStatus::Left, LeadStatus::WaitingClass], [$student->refresh()->status, $student->lead->status]);

        $choice = $this->choice(null, $student->lead);
        app(ClassChoices::class)->confirm($choice, $this->staff);
        $student->refresh();
        $this->assertSame([StudentStatus::Active, 'KIRA-2027-0001', null, null], [$student->status, $student->number, $student->left_at, $student->left_reason]);
        $this->assertSame('KIRA-2027-0002', $other->refresh()->number);
    }

    public function test_only_managers_mark_a_student_as_left(): void
    {
        $student = $this->enrol();

        foreach ([UserRole::Director, UserRole::BranchHead, UserRole::Instructor, UserRole::Parent] as $role) {
            try {
                app(Students::class)->leave($student, 'Coba', User::factory()->create(['role' => $role]));
                $this->fail($role->value);
            } catch (AuthorizationException) {
                $this->assertSame(StudentStatus::Active, $student->refresh()->status);
            }
        }
    }

    public function test_official_student_cannot_be_deleted_from_applicants(): void
    {
        $student = $this->enrol();

        $this->assertFalse($this->staff->can('delete', $student->lead));
        $this->assertTrue($this->staff->can('delete', Lead::factory()->create()));
    }

    public function test_registered_status_only_comes_from_a_confirmed_schedule(): void
    {
        $this->actingAs($this->staff);
        $lead = Lead::factory()->create(['status' => LeadStatus::Approved]);

        Livewire::test(EditLead::class, ['record' => $lead->id])
            ->fillForm(['status' => LeadStatus::Enrolled->value])->call('save')->assertHasFormErrors(['status']);
        $this->assertSame(LeadStatus::Approved, $lead->refresh()->status);

        // Status siswa resmi diatur dari menu Siswa, data lainnya tetap bisa diperbaiki.
        $student = $this->enrol();
        Livewire::test(EditLead::class, ['record' => $student->lead_id])
            ->assertFormFieldDisabled('status')
            ->fillForm(['child_school' => 'SD Baru'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['SD Baru', LeadStatus::Enrolled], [$student->lead->refresh()->child_school, $student->lead->status]);
    }

    /** Data lama: jadwal sudah dikonfirmasi sebelum nomor induk ada. */
    private function forgetStudents(): void
    {
        DB::table('students')->delete();
    }

    public function test_migration_numbers_earlier_students_in_order_of_confirmation(): void
    {
        $first = $this->enrol()->lead;
        $this->travel(1)->days();
        $second = $this->enrol()->lead;
        $this->travel(1)->days();
        $deleted = $this->enrol()->lead;
        $deleted->delete();
        $pending = $this->choice()->lead;
        $this->forgetStudents();

        $fill = require database_path('migrations/2026_12_28_200002_number_confirmed_students.php');
        $fill->up();
        $fill->up();

        $this->assertSame(['KIRA-2027-0001', 'KIRA-2027-0002'], [$first->refresh()->student->number, $second->refresh()->student->number]);
        $this->assertTrue($first->student->joined_at->isSameDay('2026-12-29'));
        $this->assertNull($pending->refresh()->student);
        $this->assertSame(2, Student::count());

        // Dipulihkan sesudahnya: tetap mendapat nomor.
        $deleted->restore();
        $this->assertSame('KIRA-2027-0003', $deleted->refresh()->student->number);
    }

    public function test_numbers_pass_9999(): void
    {
        $student = $this->enrol();
        $student->update(['number' => 'KIRA-2027-9999', 'sequence' => 9999]);

        $this->assertSame('KIRA-2027-10000', $this->enrol()->number);
        $this->assertSame('KIRA-2027-10001', $this->enrol()->number);
    }

    public function test_numbers_restart_each_year(): void
    {
        $this->enrol();
        Semester::current()->update(['starts_on' => '2028-01-10']);

        $this->assertSame('KIRA-2028-0001', $this->enrol()->number);
    }
}
