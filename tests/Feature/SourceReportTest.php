<?php

namespace Tests\Feature;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Laporan;
use App\Models\Lead;
use App\Models\Student;
use App\Models\Trial;
use App\Models\User;
use App\Support\SourceReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Laporan calon siswa per kanal (PB-15). */
class SourceReportTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 09:00');
    }

    private function lead(string $date, LeadSource $source, array $state = [], ?TrialStatus $trial = null, bool $student = false): Lead
    {
        $lead = Lead::factory()->create(['source' => $source, ...$state]);
        $lead->forceFill(['created_at' => $date, 'decided_at' => $state['decided_at'] ?? null])->saveQuietly();
        if ($trial) {
            Trial::create(['lead_id' => $lead->id, 'status' => $trial]);
        }
        if ($student) {
            $n = ++$this->sequence;
            Student::create(['lead_id' => $lead->id, 'number' => "KIRA-2027-000$n", 'year' => 2027, 'sequence' => $n, 'status' => 'aktif', 'joined_at' => now()]);
        }

        return $lead;
    }

    /** @return array<string, mixed> */
    private function row(LeadSource $source, ?string $from = null, ?string $until = null): array
    {
        $report = SourceReport::between($from ? CarbonImmutable::parse($from) : null, $until ? CarbonImmutable::parse($until) : null);

        return collect($report->rows)->firstWhere('source', $source);
    }

    public function test_each_step_is_counted_once_per_child(): void
    {
        $flyer = LeadSource::Flyer;
        $this->lead('2026-12-10', $flyer);
        $this->lead('2026-12-11', $flyer, ['status' => LeadStatus::Rejected, 'rejection_reason' => 'Di luar usia', 'decided_at' => now()]);
        $this->lead('2026-12-12', $flyer, ['status' => LeadStatus::Approved], TrialStatus::Requested);
        $this->lead('2026-12-13', $flyer, ['status' => LeadStatus::TrialDone], TrialStatus::Done);
        $this->lead('2026-12-14', $flyer, ['status' => LeadStatus::Enrolled], TrialStatus::Assessed, student: true);
        // Pernah menjadi siswa lalu berhenti: tetap terhitung di kanalnya.
        $this->lead('2026-12-15', $flyer, ['status' => LeadStatus::Dropped, 'decided_at' => now()], null, student: true);
        // Mundur sebelum diputuskan: tidak pernah disetujui.
        $this->lead('2026-12-16', $flyer, ['status' => LeadStatus::Dropped]);

        $this->assertSame(
            ['total' => 7, 'approved' => 4, 'trial' => 2, 'students' => 2, 'rate' => 29],
            collect($this->row($flyer))->only(['total', 'approved', 'trial', 'students', 'rate'])->all(),
        );
        $this->assertSame([0, null], [$this->row(LeadSource::Canvassing)['total'], $this->row(LeadSource::Canvassing)['rate']]);
    }

    public function test_period_includes_both_end_dates(): void
    {
        foreach (['2026-11-30 23:59', '2026-12-01 00:00', '2026-12-31 23:59', '2027-01-01 00:00'] as $date) {
            $this->lead($date, LeadSource::Flyer);
        }

        $this->assertSame(2, $this->row(LeadSource::Flyer, '2026-12-01', '2026-12-31')['total']);
        $this->assertSame(3, $this->row(LeadSource::Flyer, '2026-12-01')['total']);
        $this->assertSame(4, $this->row(LeadSource::Flyer)['total']);
    }

    public function test_deleted_applicants_are_left_out(): void
    {
        $this->lead('2026-12-10', LeadSource::Flyer)->delete();

        $this->assertSame(0, $this->row(LeadSource::Flyer)['total']);
    }

    public function test_partner_schools_are_grouped_by_name(): void
    {
        foreach (['SD Contoh 1', ' sd  contoh 1 ', 'SMP Contoh 3'] as $i => $school) {
            $this->lead('2026-12-10', LeadSource::SchoolPartnership, ['source_note' => $school], null, $i === 0);
        }

        $this->assertSame([
            ['name' => 'SD Contoh 1', 'total' => 2, 'students' => 1],
            ['name' => 'SMP Contoh 3', 'total' => 1, 'students' => 0],
        ], SourceReport::between(null, null)->schools);
    }

    public function test_page_switches_period(): void
    {
        $this->lead('2026-12-10', LeadSource::Flyer);
        $this->lead('2026-11-10', LeadSource::Canvassing);
        $this->lead('2026-11-12', LeadSource::Canvassing);
        $this->actingAs(User::factory()->create(['role' => UserRole::Director]));

        $page = Livewire::test(Laporan::class)->assertSee('1 Desember 2026 sampai 31 Desember 2026')
            ->assertSet('period', 'bulan-ini');
        $this->assertSame(1, $page->instance()->report()->totals['total']);

        $page->set('period', 'bulan-lalu')->assertSee('1 November 2026 sampai 30 November 2026');
        $this->assertSame(2, $page->instance()->report()->totals['total']);
        $page->set('period', 'semua');
        $this->assertSame(3, $page->instance()->report()->totals['total']);
        $page->set('period', 'tanggal')->set('from', '2026-11-11')->set('until', '2026-12-10');
        $this->assertSame(2, $page->instance()->report()->totals['total']);
    }

    public function test_page_handles_odd_dates(): void
    {
        $this->lead('2026-12-10', LeadSource::Flyer);
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        $page = Livewire::test(Laporan::class)->set('period', 'tanggal')->set('from', 'bukan-tanggal')->set('until', '')->assertOk();
        $this->assertSame(1, $page->instance()->report()->totals['total']);
        $page->set('from', '2026-12-20')->set('until', '2026-12-01')->assertSee('Tanggal akhir lebih awal dari tanggal mulai');
        $page->set('period', 'ngawur')->assertSet('period', 'bulan-ini');
    }

    public function test_report_is_for_managers_and_director(): void
    {
        foreach ([[UserRole::Admin, 200], [UserRole::OperationsManager, 200], [UserRole::Director, 200], [UserRole::BranchHead, 403], [UserRole::Instructor, 403]] as [$role, $status]) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/panel/laporan')->assertStatus($status);
        }
    }
}
