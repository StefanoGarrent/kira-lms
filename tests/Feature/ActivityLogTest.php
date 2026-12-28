<?php

namespace Tests\Feature;

use App\Actions\ClassChoices;
use App\Actions\SaveClassGroup;
use App\Actions\Students;
use App\Actions\Trials;
use App\Enums\EntryClass;
use App\Enums\LeadStatus;
use App\Enums\UserRole;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Holiday;
use App\Models\TrialSlot;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/** Log aktivitas (PB-07): siapa mengubah apa, sebelum dan sesudahnya. */
class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 09:00');
        $this->manager = User::factory()->create(['role' => UserRole::OperationsManager, 'name' => 'Manajer Contoh']);
        $this->actingAs($this->manager);
    }

    private function last(): ActivityLog
    {
        return ActivityLog::latest('id')->first();
    }

    /** @return list<string> */
    private function descriptions(): array
    {
        return ActivityLog::orderBy('id')->pluck('description')->all();
    }

    public function test_an_edit_keeps_the_values_before_and_after(): void
    {
        $lead = Lead::factory()->create(['child_name' => 'Rani Contoh', 'child_school' => 'SD Lama', 'entry_class' => EntryClass::FantasyZoo]);
        $lead->update(['child_school' => 'SD Baru', 'entry_class' => EntryClass::SmartLife]);

        $log = $this->last();
        $this->assertSame(['Mengubah calon siswa Rani Contoh', 'Manajer Contoh', UserRole::OperationsManager], [$log->description, $log->actor_name, $log->actor_role]);
        // MySQL menyusun ulang kunci JSON, jadi urutan kuncinya tidak dibandingkan.
        $this->assertEquals([
            ['label' => 'Sekolah', 'from' => 'SD Lama', 'to' => 'SD Baru'],
            ['label' => 'Kelas yang diminati', 'from' => 'AI Fantasy Zoo (SD 1–3)', 'to' => 'AI Smart Life (SD 4–6)'],
        ], $log->details);
    }

    public function test_saving_without_a_change_is_not_logged(): void
    {
        $lead = Lead::factory()->create();
        $count = ActivityLog::count();
        $lead->update(['child_birth_date' => $lead->child_birth_date->toDateString()]);
        $lead->touch();

        $this->assertSame($count, ActivityLog::count());
    }

    public function test_decisions_read_as_sentences(): void
    {
        $lead = Lead::factory()->create(['child_name' => 'Rani Contoh', 'entry_class' => EntryClass::FantasyZoo]);
        $group = ClassGroup::factory()->create();
        ActivityLog::query()->toBase()->delete();

        $lead->approve($this->manager);
        app(Trials::class)->skip($lead, $this->manager);
        $choice = app(ClassChoices::class)->choose($lead, $group, $this->manager);
        app(ClassChoices::class)->confirm($choice, $this->manager);
        app(Students::class)->leave($lead->refresh()->student, 'Pindah kota', $this->manager);

        $all = $this->descriptions();
        foreach (['Menyetujui pendaftaran Rani Contoh', 'Memilih jadwal kelas untuk Rani Contoh', 'Mengonfirmasi jadwal kelas Rani Contoh', 'Rani Contoh menjadi siswa resmi KIRA-2027-0001', 'Menandai Rani Contoh berhenti'] as $sentence) {
            $this->assertContains($sentence, $all);
        }
        $confirmed = ActivityLog::firstWhere('description', 'Mengonfirmasi jadwal kelas Rani Contoh');
        $this->assertContainsEquals(['label' => 'Status', 'from' => 'Menunggu konfirmasi', 'to' => 'Dikonfirmasi'], $confirmed->details);
    }

    public function test_trial_class_and_semester_changes_are_logged(): void
    {
        $lead = Lead::factory()->create(['child_name' => 'Rani Contoh', 'status' => LeadStatus::Approved, 'entry_class' => EntryClass::FantasyZoo]);
        $trial = app(Trials::class)->request($lead, TrialSlot::factory()->create(), $this->manager);
        app(Trials::class)->approve($trial, $this->manager);
        $group = ClassGroup::factory()->create();
        app(SaveClassGroup::class)->handle(['capacity' => 8], $group);
        $this->assertEquals([['label' => 'Kapasitas', 'from' => '10', 'to' => '8']], $this->last()->details);
        app(SaveClassGroup::class)->delete($group);
        Holiday::add(CarbonImmutable::parse('2027-04-08'), null, 'Pelatihan');

        $all = $this->descriptions();
        foreach (['Mengajukan trial untuk Rani Contoh', 'Menjadwalkan trial Rani Contoh', 'Menambah kelas Aurora 1 (Senin), AI Fantasy Zoo', 'Mengubah kelas Aurora 1 (Senin), AI Fantasy Zoo', 'Menghapus kelas Aurora 1 (Senin), AI Fantasy Zoo', 'Menambah libur Pelatihan, Kamis, 8 April 2027'] as $sentence) {
            $this->assertContains($sentence, $all);
        }
    }

    public function test_deleting_and_restoring_an_applicant(): void
    {
        $lead = Lead::factory()->create(['child_name' => 'Rani Contoh']);
        $lead->delete();
        $this->assertSame('Menghapus calon siswa Rani Contoh', $this->last()->description);
        $lead->restore();
        $this->assertSame('Memulihkan calon siswa Rani Contoh', $this->last()->description);
    }

    public function test_passwords_never_reach_the_log(): void
    {
        $user = User::factory()->create(['name' => 'Instruktur Contoh', 'role' => UserRole::Instructor]);
        $user->update(['password' => 'rahasia-sekali-123']);

        $log = $this->last();
        $this->assertSame(['Mengganti kata sandi akun Instruktur Contoh', null], [$log->description, $log->details]);

        $user->update(['password' => 'rahasia-lain-456', 'name' => 'Instruktur Baru']);
        $this->assertEquals([['label' => 'Nama', 'from' => 'Instruktur Contoh', 'to' => 'Instruktur Baru'], ['label' => 'Kata sandi', 'from' => null, 'to' => 'Diganti']], $this->last()->details);

        $all = ActivityLog::all()->toJson();
        foreach (['rahasia', $user->password, $user->remember_token] as $secret) {
            $this->assertStringNotContainsString($secret, stripslashes($all));
        }
        $count = ActivityLog::count();
        $user->setRememberToken('token-baru');
        $user->save();
        $this->assertSame($count, ActivityLog::count());
    }

    public function test_public_registration_is_logged_without_an_account(): void
    {
        auth()->logout();
        Lead::factory()->create(['child_name' => 'Rani Contoh']);

        $log = $this->last();
        $this->assertSame(['Pendaftaran baru: Rani Contoh', null, 'Halaman publik'], [$log->description, $log->user_id, $log->actor_name]);
    }

    public function test_log_entries_cannot_be_changed_or_deleted(): void
    {
        Lead::factory()->create();
        $log = $this->last();

        foreach ([fn () => $log->update(['description' => 'Diubah']), fn () => $log->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('Log seharusnya tetap.');
            } catch (LogicException) {
                $this->assertNotSame('Diubah', $log->fresh()->description);
            }
        }
    }

    public function test_a_rolled_back_change_leaves_no_entry(): void
    {
        $count = ActivityLog::count();
        try {
            DB::transaction(function () {
                Lead::factory()->create();
                throw new LogicException('batal');
            });
        } catch (LogicException) {
        }

        $this->assertSame($count, ActivityLog::count(), 'Perubahan yang batal tidak meninggalkan catatan');
    }

    public function test_page_is_for_managers_and_director(): void
    {
        foreach ([[UserRole::Admin, 200], [UserRole::OperationsManager, 200], [UserRole::Director, 200], [UserRole::BranchHead, 403], [UserRole::Instructor, 403]] as [$role, $status]) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/panel/log-aktivitas')->assertStatus($status);
        }
    }

    public function test_page_shows_searches_and_filters(): void
    {
        $lead = Lead::factory()->create(['child_name' => 'Rani Contoh', 'child_school' => 'SD Lama']);
        $this->travel(-10)->days();
        Lead::factory()->create(['child_name' => 'Bima Contoh']);
        $this->travelBack();
        $this->travelTo('2026-12-29 10:00');
        $this->actingAs(User::factory()->create(['role' => UserRole::Director, 'name' => 'Direktur Contoh']));
        $lead->update(['child_school' => 'SD Baru']);
        [$correction, $old] = [$this->last(), ActivityLog::firstWhere('description', 'Menambah calon siswa Bima Contoh')];

        Livewire::test(ListActivityLogs::class)
            ->assertSee(['Mengubah calon siswa Rani Contoh', 'SD Lama', 'SD Baru', 'Koreksi', 'Direktur Contoh'])
            ->searchTable('Bima')->assertCanSeeTableRecords([$old])->assertCanNotSeeTableRecords([$correction])
            ->searchTable('')
            ->filterTable('actor_role', UserRole::Director->value)->assertCanSeeTableRecords([$correction])->assertCanNotSeeTableRecords([$old])
            ->resetTableFilters()
            ->filterTable('period', '7')->assertCanSeeTableRecords([$correction])->assertCanNotSeeTableRecords([$old]);
    }
}
