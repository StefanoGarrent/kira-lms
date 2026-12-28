<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Enums\ChoiceStatus;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Models\ClassChoice;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClassChoiceTest extends TestCase
{
    use RefreshDatabase;

    private ClassChoices $choices;

    private User $staff;

    private User $family;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 09:00');
        $this->choices = app(ClassChoices::class);
        $this->staff = User::factory()->create(['role' => UserRole::BranchHead]);
        $this->family = User::factory()->create(['role' => UserRole::Parent]);
    }

    private function lead(array $state = []): Lead
    {
        return Lead::factory()->create([
            'status' => LeadStatus::TrialDone, 'entry_class' => EntryClass::FantasyZoo, ...$state,
        ]);
    }

    private function choose(ClassGroup $group, ?Lead $lead = null): ClassChoice
    {
        return $this->choices->choose($lead ?? $this->lead(), $group, $this->family);
    }

    /** @return array<string, list<string>> */
    private function errorsFrom(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_choosing_reserves_a_seat(): void
    {
        $group = ClassGroup::factory()->create();
        $choice = $this->choose($group);

        $this->assertSame(ChoiceStatus::Pending, $choice->status);
        $this->assertSame(9, $group->seatsLeft());
        $this->assertSame($this->family->id, $choice->chosen_by);
    }

    public function test_last_seat_goes_to_one_family(): void
    {
        $group = ClassGroup::factory()->create(['capacity' => 1]);
        $this->choose($group);

        $this->assertSame(
            ['class_group_id' => ['Jadwal ini baru saja penuh. Silakan pilih jadwal lain.']],
            $this->errorsFrom(fn () => $this->choose($group)),
        );
    }

    /** Pemesanan mengunci baris kelas, sehingga dua keluarga diproses satu per satu. */
    public function test_reserving_locks_the_class_row(): void
    {
        $group = ClassGroup::factory()->create();
        DB::enableQueryLog();
        $this->choose($group);

        $queries = collect(DB::getQueryLog())->pluck('query');
        $lock = $queries->search(fn ($q) => str_contains($q, 'from `class_groups`') && str_contains($q, 'for update'));
        $count = $queries->search(fn ($q) => str_contains($q, 'count(*)') && str_contains($q, 'class_choices'));
        $this->assertNotFalse($lock);
        $this->assertGreaterThan($lock, $count, 'Kursi dihitung setelah baris kelas terkunci');
        // Tanpa "for share", MySQL menghitung dari potret lama dan kursi terakhir bisa terpesan dua kali.
        $this->assertMatchesRegularExpression('/for share|lock in share mode/', $queries[$count]);
    }

    public function test_choice_can_change_until_confirmed(): void
    {
        $monday = ClassGroup::factory()->create();
        $thursday = ClassGroup::factory()->at(4, 1)->create();
        $lead = $this->lead();

        $this->choose($monday, $lead);
        $choice = $this->choose($thursday, $lead);
        $this->assertSame([10, 9, 1], [$monday->seatsLeft(), $thursday->seatsLeft(), ClassChoice::count()]);

        $this->choices->confirm($choice, $this->staff);
        $this->assertArrayHasKey('class_group_id', $this->errorsFrom(fn () => $this->choose($monday, $lead->refresh())));
    }

    /** Memilih ulang jadwal yang sama tidak menambah kursi, juga saat kelas penuh. */
    public function test_choosing_the_same_class_again_keeps_one_seat(): void
    {
        $group = ClassGroup::factory()->create(['capacity' => 1]);
        $lead = $this->lead();
        $this->choose($group, $lead);
        $this->choose($group, $lead);

        $this->assertSame(1, $group->seatsTaken());
    }

    public function test_family_needs_approval_and_a_trial_decision(): void
    {
        $group = ClassGroup::factory()->create();

        foreach ([LeadStatus::New, LeadStatus::Rejected, LeadStatus::Dropped, LeadStatus::Approved, LeadStatus::TrialScheduled] as $status) {
            $this->assertFalse($this->lead(['status' => $status])->canChooseClass(), $status->value);
        }
        $this->errorsFrom(fn () => $this->choose($group, $this->lead(['status' => LeadStatus::Approved])));

        $skipped = $this->lead(['status' => LeadStatus::Approved]);
        $skipped->skipTrial();
        $this->assertTrue($skipped->canChooseClass());
        $this->assertSame(ChoiceStatus::Pending, $this->choose($group, $skipped)->status);
    }

    public function test_only_an_approved_lead_can_skip_trial(): void
    {
        $lead = $this->lead(['status' => LeadStatus::New]);
        $lead->skipTrial();
        $this->assertNull($lead->refresh()->trial_skipped_at);
    }

    public function test_class_must_match_module_and_be_open(): void
    {
        $other = ClassGroup::factory()->module(EntryClass::MagicWorld)->create();
        $closed = ClassGroup::factory()->at(2, 1)->create(['is_open' => false]);

        $this->assertArrayHasKey('class_group_id', $this->errorsFrom(fn () => $this->choose($other)));
        $this->assertArrayHasKey('class_group_id', $this->errorsFrom(fn () => $this->choose($closed)));
    }

    public function test_pending_choice_can_be_confirmed_after_the_class_closes(): void
    {
        $group = ClassGroup::factory()->create();
        $choice = $this->choose($group);
        $group->update(['is_open' => false]);

        $this->choices->confirm($choice, $this->staff);
        $this->assertSame(ChoiceStatus::Confirmed, $choice->refresh()->status);
    }

    public function test_undecided_needs_a_module_from_staff(): void
    {
        $group = ClassGroup::factory()->create();
        $lead = $this->lead(['entry_class' => EntryClass::Undecided]);
        $this->assertNull($lead->placement());
        $this->errorsFrom(fn () => $this->choose($group, $lead));

        $this->choices->setPlacement($lead, EntryClass::FantasyZoo, $this->staff);
        $this->assertSame(EntryClass::FantasyZoo, $lead->refresh()->placement());
        $this->choose($group, $lead);
        $this->assertSame(9, $group->seatsLeft());
    }

    public function test_placement_is_fixed_while_a_choice_is_active(): void
    {
        $lead = $this->lead();
        $this->choose(ClassGroup::factory()->create(), $lead);

        $this->errorsFrom(fn () => $this->choices->setPlacement($lead, EntryClass::SmartLife, $this->staff));
    }

    public function test_waitlist_only_when_every_open_class_is_full(): void
    {
        $group = ClassGroup::factory()->create(['capacity' => 1]);
        $lead = $this->lead();
        $this->errorsFrom(fn () => $this->choices->joinWaitlist($lead, $this->family));

        $first = $this->choose($group);
        $waiting = $this->choices->joinWaitlist($lead, $this->family);
        $this->assertSame(ChoiceStatus::Waitlisted, $waiting->status);
        $this->assertSame(LeadStatus::WaitingClass, $lead->refresh()->status);

        // Kursi terbuka lagi: keluarga di daftar tunggu bisa memilih.
        $this->choices->reject($first, 'Pindah kota', $this->staff);
        $this->assertSame(ChoiceStatus::Pending, $this->choose($group, $lead)->status);
    }

    public function test_confirm_enrols_the_student(): void
    {
        $lead = $this->lead();
        $choice = $this->choose(ClassGroup::factory()->create(), $lead);
        $this->choices->confirm($choice, $this->staff);

        $this->assertSame(LeadStatus::Enrolled, $lead->refresh()->status);
        $this->assertSame(EntryClass::FantasyZoo, $lead->placement_class);
        $this->assertSame($this->staff->id, $choice->refresh()->decided_by);
        $this->assertNotNull($choice->decided_at);
        $this->errorsFrom(fn () => $this->choices->confirm($choice, $this->staff));
    }

    public function test_reject_releases_the_seat_and_keeps_the_reason(): void
    {
        $group = ClassGroup::factory()->create();
        $lead = $this->lead();
        $choice = $this->choose($group, $lead);
        $this->choices->reject($choice, ' Bentrok jadwal ', $this->staff);

        $this->assertSame([ChoiceStatus::Rejected, 'Bentrok jadwal', 10], [$choice->refresh()->status, $choice->reason, $group->seatsLeft()]);
        $this->assertNull($this->choose($group, $lead)->reason);
        $this->errorsFrom(fn () => $this->choices->reject($lead->classChoice, '  ', $this->staff));
    }

    public function test_move_confirms_in_the_new_class(): void
    {
        $monday = ClassGroup::factory()->create();
        $thursday = ClassGroup::factory()->at(4, 1)->create(['capacity' => 1]);
        $choice = $this->choose($monday);
        $this->choices->move($choice, $thursday, $this->staff);

        $this->assertSame([ChoiceStatus::Confirmed, $thursday->id], [$choice->refresh()->status, $choice->class_group_id]);
        $this->assertSame([10, 0], [$monday->seatsLeft(), $thursday->seatsLeft()]);

        $second = $this->choose($monday);
        $this->errorsFrom(fn () => $this->choices->move($second, $thursday, $this->staff));
        $this->assertSame($monday->id, $second->refresh()->class_group_id);

        $magic = ClassGroup::factory()->module(EntryClass::MagicWorld)->at(5, 1)->create();
        $this->errorsFrom(fn () => $this->choices->move($second, $magic, $this->staff));
    }

    public function test_confirmed_schedule_is_locked_after_semester_starts(): void
    {
        $monday = ClassGroup::factory()->create();
        $thursday = ClassGroup::factory()->at(4, 1)->create();
        $choice = $this->choose($monday);
        $this->choices->confirm($choice, $this->staff);

        $this->travelTo('2027-02-01 09:00');
        $this->errorsFrom(fn () => $this->choices->move($choice->refresh(), $thursday, $this->staff));

        $newcomer = $this->choose($monday);
        $this->choices->confirm($newcomer, $this->staff);
        $this->assertSame(ChoiceStatus::Confirmed, $newcomer->refresh()->status);
    }

    public function test_deleted_or_dropped_lead_frees_the_seat(): void
    {
        $group = ClassGroup::factory()->create();
        $deleted = $this->lead();
        $dropped = $this->lead();
        $this->choose($group, $deleted);
        $this->choose($group, $dropped);
        $this->assertSame(8, $group->seatsLeft());

        $deleted->delete();
        $dropped->refresh()->update(['status' => LeadStatus::Dropped]);
        $this->assertSame(10, $group->seatsLeft());

        $this->assertNull($dropped->refresh()->classChoice);
    }

    public function test_restored_lead_gives_up_a_seat_that_was_taken(): void
    {
        $group = ClassGroup::factory()->create(['capacity' => 1]);
        $lead = $this->lead();
        $this->choices->confirm($this->choose($group, $lead), $this->staff);
        $lead->refresh()->delete();
        $this->choose($group);

        $lead->restore();
        $this->assertSame(1, $group->seatsTaken());
        $this->assertNull($lead->refresh()->classChoice);
        $this->assertSame(LeadStatus::WaitingClass, $lead->status);
    }

    public function test_restored_lead_keeps_a_free_seat(): void
    {
        $group = ClassGroup::factory()->create();
        $lead = $this->lead();
        $this->choose($group, $lead);
        $lead->refresh()->delete();
        $lead->restore();

        $this->assertSame(1, $group->seatsTaken());
    }

    public function test_decisions_are_limited_to_registration_staff(): void
    {
        foreach (UserRole::cases() as $role) {
            $this->assertSame(
                in_array($role, [UserRole::Admin, UserRole::OperationsManager, UserRole::BranchHead], true),
                ClassChoices::canDecide(User::factory()->create(['role' => $role])),
                $role->value,
            );
        }

        $this->expectException(AuthorizationException::class);
        $this->choices->confirm($this->choose(ClassGroup::factory()->create()), $this->family);
    }
}
