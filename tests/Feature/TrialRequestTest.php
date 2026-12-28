<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TrialRequestTest extends TestCase
{
    use RefreshDatabase;

    private Trials $trials;

    private User $staff;

    private User $family;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00');
        $this->trials = app(Trials::class);
        $this->staff = User::factory()->create(['role' => UserRole::BranchHead]);
        $this->family = User::factory()->create(['role' => UserRole::Parent]);
    }

    private function lead(array $state = []): Lead
    {
        return Lead::factory()->create(['status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo, ...$state]);
    }

    private function request(TrialSlot $slot, ?Lead $lead = null): Trial
    {
        return $this->trials->request($lead ?? $this->lead(), $slot, $this->family);
    }

    private function errorsFrom(callable $callback): array
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('Seharusnya ditolak.');
    }

    public function test_requesting_reserves_a_place_and_can_change(): void
    {
        $first = TrialSlot::factory()->on('2026-12-30')->create();
        $second = TrialSlot::factory()->on('2027-01-02')->create();
        $lead = $this->lead();

        $trial = $this->request($first, $lead);
        $this->assertSame([TrialStatus::Requested, 9, $this->family->id], [$trial->status, $first->seatsLeft(), $trial->requested_by]);

        $this->request($second, $lead);
        $this->assertSame([10, 9, 1], [$first->seatsLeft(), $second->seatsLeft(), Trial::count()]);
    }

    public function test_last_place_goes_to_one_family_and_is_counted_under_lock(): void
    {
        $slot = TrialSlot::factory()->create(['capacity' => 1]);
        DB::enableQueryLog();
        $this->request($slot);
        $queries = collect(DB::getQueryLog())->pluck('query');
        $lock = $queries->search(fn ($q) => str_contains($q, 'from `trial_slots`') && str_contains($q, 'for update'));
        $count = $queries->search(fn ($q) => str_contains($q, 'count(*)') && str_contains($q, '`trials`'));
        $this->assertGreaterThan($lock, $count);
        $this->assertMatchesRegularExpression('/for share|lock in share mode/', $queries[$count]);

        $this->assertSame(['trial_slot_id' => [Trials::FULL]], $this->errorsFrom(fn () => $this->request($slot)));
    }

    public function test_closed_and_started_slots_are_refused(): void
    {
        $this->errorsFrom(fn () => $this->request(TrialSlot::factory()->create(['is_open' => false])));
        $started = TrialSlot::factory()->on('2026-12-30', 1, 2)->create();
        $this->travelTo('2026-12-30 15:30');
        $this->errorsFrom(fn () => $this->request($started));
    }

    public function test_only_approved_leads_can_request(): void
    {
        $slot = TrialSlot::factory()->create();
        foreach ([LeadStatus::New, LeadStatus::Rejected, LeadStatus::Dropped, LeadStatus::TrialDone, LeadStatus::Enrolled] as $status) {
            $this->errorsFrom(fn () => $this->request($slot, $this->lead(['status' => $status])));
        }
        $this->assertSame(10, $slot->seatsLeft());
    }

    public function test_other_days_can_be_requested(): void
    {
        $lead = $this->lead();
        $trial = $this->trials->requestOtherDays($lead, [7, 4, '1'], ' Setelah pukul 15.00 ', $this->family);

        $this->assertSame([TrialStatus::Requested, null, 'Senin, Kamis dan Minggu', 'Setelah pukul 15.00'], [$trial->status, $trial->trial_slot_id, $trial->preferredDaysLabel(), $trial->note]);
        $this->errorsFrom(fn () => $this->trials->requestOtherDays($lead, [], null, $this->family));
        $this->errorsFrom(fn () => $this->trials->requestOtherDays($lead, [8], null, $this->family));
        $this->errorsFrom(fn () => $this->trials->approve($trial, $this->staff));

        $slot = TrialSlot::factory()->create(['is_open' => false]);
        $this->trials->schedule($trial, $slot, $this->staff);
        $this->assertSame([TrialStatus::Scheduled, $slot->id], [$trial->refresh()->status, $trial->trial_slot_id]);
    }

    public function test_request_can_be_cancelled_until_approved(): void
    {
        $slot = TrialSlot::factory()->create();
        $lead = $this->lead();
        $this->request($slot, $lead);
        $this->trials->cancel($lead, $this->family);
        $this->assertSame([0, 10], [Trial::count(), $slot->seatsLeft()]);

        $this->trials->approve($this->request($slot, $lead), $this->staff);
        $this->errorsFrom(fn () => $this->trials->cancel($lead, $this->family));
        $this->errorsFrom(fn () => $this->request($slot, $lead));
    }

    public function test_approval_marks_the_lead_as_trial(): void
    {
        $lead = $this->lead();
        $trial = $this->request(TrialSlot::factory()->create(), $lead);
        $this->trials->approve($trial, $this->staff);

        $this->assertSame([TrialStatus::Scheduled, LeadStatus::TrialScheduled, $this->staff->id], [$trial->refresh()->status, $lead->refresh()->status, $trial->decided_by]);
        $this->errorsFrom(fn () => $this->trials->approve($trial, $this->staff));
    }

    public function test_scheduled_trial_can_move_but_not_into_a_full_slot(): void
    {
        $slot = TrialSlot::factory()->create();
        $full = TrialSlot::factory()->on('2027-01-02')->create(['capacity' => 1]);
        $this->request($full);
        $trial = $this->request($slot);
        $this->trials->approve($trial, $this->staff);

        $this->errorsFrom(fn () => $this->trials->schedule($trial, $full, $this->staff));
        $free = TrialSlot::factory()->on('2027-01-02', 2)->create();
        $this->trials->schedule($trial, $free, $this->staff);
        $this->assertSame([$free->id, 10], [$trial->refresh()->trial_slot_id, $slot->seatsLeft()]);
    }

    public function test_rejection_needs_a_reason_and_opens_class_choice(): void
    {
        $slot = TrialSlot::factory()->create();
        $lead = $this->lead();
        $trial = $this->request($slot, $lead);
        $this->errorsFrom(fn () => $this->trials->reject($trial, ' ', $this->staff));
        $this->assertFalse($lead->refresh()->canChooseClass());

        $this->trials->reject($trial, 'Kuota trial habis', $this->staff);
        $this->assertSame([TrialStatus::Rejected, 'Kuota trial habis', 10], [$trial->refresh()->status, $trial->reason, $slot->seatsLeft()]);
        $this->assertTrue($lead->refresh()->canChooseClass());
        $this->errorsFrom(fn () => $this->request($slot, $lead));
    }

    public function test_skipping_drops_a_waiting_request(): void
    {
        $slot = TrialSlot::factory()->create();
        $lead = $this->lead();
        $this->request($slot, $lead);
        $this->trials->skip($lead, $this->family);

        $this->assertSame([0, 10, true], [Trial::count(), $slot->seatsLeft(), $lead->refresh()->canChooseClass()]);
    }

    public function test_family_that_skipped_can_still_ask_for_a_trial_before_choosing_a_class(): void
    {
        $slot = TrialSlot::factory()->create();
        $lead = $this->lead();
        $this->trials->skip($lead, $this->family);
        $this->request($slot, $lead->refresh());
        $this->assertFalse($lead->refresh()->canChooseClass());

        $other = $this->lead();
        $this->trials->skip($other, $this->family);
        app(ClassChoices::class)->choose($other->refresh(), ClassGroup::factory()->create(), $this->family);
        $this->errorsFrom(fn () => $this->request($slot, $other));
    }

    public function test_deleted_or_dropped_lead_frees_the_place(): void
    {
        $slot = TrialSlot::factory()->create();
        $deleted = $this->lead();
        $dropped = $this->lead();
        $this->request($slot, $deleted);
        $this->request($slot, $dropped);

        $deleted->delete();
        $dropped->refresh()->update(['status' => LeadStatus::Dropped]);
        $this->assertSame([10, null], [$slot->seatsLeft(), $dropped->refresh()->trial]);
    }

    public function test_restored_lead_gives_up_a_place_that_was_taken(): void
    {
        $slot = TrialSlot::factory()->create(['capacity' => 1]);
        $lead = $this->lead();
        $this->trials->approve($this->request($slot, $lead), $this->staff);
        $lead->refresh()->delete();
        $this->request($slot);
        $lead->restore();

        $this->assertSame([1, null, LeadStatus::Approved], [$slot->seatsTaken(), $lead->refresh()->trial, $lead->status]);
    }

    public function test_decisions_are_limited_to_registration_staff(): void
    {
        $trial = $this->request(TrialSlot::factory()->create());
        foreach ([UserRole::Parent, UserRole::Instructor, UserRole::Director] as $role) {
            try {
                $this->trials->approve($trial, User::factory()->create(['role' => $role]));
                $this->fail($role->value);
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
