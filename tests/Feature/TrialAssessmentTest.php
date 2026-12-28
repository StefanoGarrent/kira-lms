<?php

namespace Tests\Feature;

use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Trial;
use App\Models\TrialSlot;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TrialAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private Trials $trials;

    private User $teacher;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 09:00');
        $this->trials = app(Trials::class);
        $this->teacher = User::factory()->create(['role' => UserRole::Instructor]);
        $this->staff = User::factory()->create(['role' => UserRole::OperationsManager]);
    }

    /** Trial terjadwal 30 Desember sesi 1; waktu dipindah ke sesudah mulai. */
    private function trial(): Trial
    {
        $slot = TrialSlot::where('instructor_id', $this->teacher->id)->first()
            ?? TrialSlot::factory()->on('2026-12-30')->create(['instructor_id' => $this->teacher->id]);
        $this->travelTo('2026-12-28 09:00');
        $lead = Lead::factory()->create(['status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo]);
        $trial = $this->trials->request($lead, $slot, $this->staff);
        $this->trials->approve($trial, $this->staff);
        $this->travelTo('2026-12-30 14:00');

        return $trial->refresh();
    }

    private function scores(array $changes = []): array
    {
        return ['score_understanding' => 3, 'score_practice' => 3, 'score_creativity' => 4, 'score_project' => 2, 'score_attitude' => 4,
            'progress_note' => ' Cepat paham ', 'practice_note' => null,
            'recommended_module_id' => Module::forClass(EntryClass::SmartLife)->id, ...$changes];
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

    public function test_assessment_is_submitted(): void
    {
        $trial = $this->trial();
        $this->trials->submit($trial, $this->scores(), $this->teacher);

        $trial->refresh();
        $this->assertSame([TrialStatus::Assessed, 'Cepat paham', $this->teacher->id], [$trial->status, $trial->progress_note, $trial->assessed_by]);
        $this->assertSame(['label' => 'Penyelesaian proyek', 'score' => 2, 'grade' => 'Berkembang'], $trial->results()[3]);
        $this->errorsFrom(fn () => $this->trials->submit($trial, $this->scores(['score_project' => 4]), $this->teacher));
        $this->errorsFrom(fn () => $this->trials->saveDraft($trial, $this->scores(['score_project' => 4]), $this->teacher));
        $this->assertSame(2, $trial->refresh()->score_project);
    }

    public function test_every_score_and_module_is_required_to_submit(): void
    {
        $trial = $this->trial();
        foreach (['score_understanding', 'score_practice', 'score_creativity', 'score_project', 'score_attitude', 'recommended_module_id'] as $field) {
            $this->assertSame([$field], array_keys($this->errorsFrom(fn () => $this->trials->submit($trial, $this->scores([$field => null]), $this->teacher))));
        }
        foreach ([0, 5, '2.5', 'x'] as $bad) {
            $this->assertArrayHasKey('score_project', $this->errorsFrom(fn () => $this->trials->submit($trial, $this->scores(['score_project' => $bad]), $this->teacher)));
        }
    }

    public function test_draft_may_be_incomplete(): void
    {
        $trial = $this->trial();
        $this->trials->saveDraft($trial, ['score_understanding' => 3], $this->teacher);
        $this->assertSame([TrialStatus::Scheduled, 3, null], [$trial->refresh()->status, $trial->score_understanding, $trial->assessed_at]);
        $this->errorsFrom(fn () => $this->trials->saveDraft($trial, ['score_understanding' => 9], $this->teacher));
    }

    public function test_assessment_opens_when_the_trial_starts(): void
    {
        $trial = $this->trial();
        $this->travelTo('2026-12-30 13:29');
        $this->errorsFrom(fn () => $this->trials->submit($trial, $this->scores(), $this->teacher));
        $this->errorsFrom(fn () => $this->trials->markAbsent($trial, $this->teacher));
    }

    public function test_only_the_slot_instructor_or_managers_assess(): void
    {
        $trial = $this->trial();
        foreach (UserRole::cases() as $role) {
            $this->assertSame(in_array($role, [UserRole::Admin, UserRole::OperationsManager], true), Trials::canAssess(User::factory()->create(['role' => $role]), $trial), $role->value);
        }
        $this->assertTrue(Trials::canAssess($this->teacher, $trial));

        $this->expectException(AuthorizationException::class);
        $this->trials->submit($trial, $this->scores(), User::factory()->create(['role' => UserRole::Instructor]));
    }

    public function test_absent_child_can_choose_again_or_skip(): void
    {
        $trial = $this->trial();
        $this->trials->markAbsent($trial, $this->teacher);
        $lead = $trial->lead->refresh();
        $this->assertSame([TrialStatus::Absent, LeadStatus::Approved, 10], [$trial->refresh()->status, $lead->status, $trial->slot->seatsLeft()]);
        $this->assertFalse($lead->canChooseClass());

        $next = TrialSlot::factory()->on('2027-01-02')->create();
        $this->assertSame(TrialStatus::Requested, $this->trials->request($lead, $next, $this->staff)->status);
        $this->trials->skip($lead->refresh(), $this->staff);
        $this->assertTrue($lead->refresh()->canChooseClass());
    }

    public function test_placement_opens_class_choice_and_numbers_the_report(): void
    {
        $first = $this->trial();
        $this->errorsFrom(fn () => $this->trials->place($first, EntryClass::FantasyZoo, $this->staff));
        $this->trials->submit($first, $this->scores(), $this->teacher);
        $this->errorsFrom(fn () => $this->trials->place($first, EntryClass::Undecided, $this->staff));
        $this->trials->place($first, EntryClass::FantasyZoo, $this->staff);

        $first->refresh();
        $lead = $first->lead->refresh();
        $this->assertSame([TrialStatus::Done, 'TRIAL-2026-0001', 'AI Fantasy Zoo', 'AI Smart Life'], [$first->status, $first->report_number, $first->placedModule->name, $first->recommendedModule->name]);
        $this->assertSame([LeadStatus::TrialDone, EntryClass::FantasyZoo, true], [$lead->status, $lead->placement(), $lead->canChooseClass()]);

        $second = $this->trial();
        $this->trials->submit($second, $this->scores(), $this->teacher);
        $this->travelTo('2027-01-02 09:00');
        $this->trials->place($second, EntryClass::SmartLife, $this->staff);
        $this->assertSame('TRIAL-2027-0001', $second->refresh()->report_number);

        $third = $this->trial();
        $this->trials->submit($third, $this->scores(), $this->teacher);
        $this->trials->place($third, EntryClass::SmartLife, $this->staff);
        $this->assertSame('TRIAL-2026-0002', $third->refresh()->report_number);
    }

    public function test_instructor_cannot_place(): void
    {
        $trial = $this->trial();
        $this->trials->submit($trial, $this->scores(), $this->teacher);
        $this->expectException(AuthorizationException::class);
        $this->trials->place($trial, EntryClass::FantasyZoo, $this->teacher);
    }
}
