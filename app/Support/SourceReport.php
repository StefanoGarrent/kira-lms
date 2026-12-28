<?php

namespace App\Support;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Enums\TrialStatus;
use App\Models\Lead;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Calon siswa per kanal menurut tanggal pendaftaran (PB-15). Data yang dihapus tidak dihitung. */
class SourceReport
{
    /**
     * @param list<array{source: LeadSource, label: string, total: int, approved: int, trial: int, students: int, rate: ?int}> $rows
     * @param array{total: int, approved: int, trial: int, students: int, rate: ?int} $totals
     * @param list<array{name: string, total: int, students: int}> $schools
     */
    private function __construct(public array $rows, public array $totals, public array $schools) {}

    public static function between(?CarbonImmutable $from, ?CarbonImmutable $until): self
    {
        $leads = Lead::query()->with(['trial:id,lead_id,status', 'student:id,lead_id'])
            ->when($from, fn (Builder $q) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($until, fn (Builder $q) => $q->where('created_at', '<', $until->startOfDay()->addDay()))
            ->oldest('id')->get(['id', 'source', 'source_note', 'status', 'decided_at', 'rejection_reason']);

        $rows = collect(LeadSource::cases())
            ->map(fn (LeadSource $source) => ['source' => $source, 'label' => $source->label(), ...self::count($leads->where('source', $source))])
            ->sortByDesc('total')->values()->all();

        // Nama sekolah diketik keluarga, jadi huruf besar dan spasi tidak dibedakan.
        $schools = $leads->where('source', LeadSource::SchoolPartnership)
            ->groupBy(fn (Lead $lead) => Str::lower(Str::squish((string) $lead->source_note)))
            ->map(fn (Collection $group) => [
                'name' => Str::squish((string) $group->first()->source_note) ?: 'Nama sekolah belum diisi',
                'total' => $group->count(),
                'students' => $group->whereNotNull('student')->count(),
            ])->sortByDesc('total')->values()->all();

        return new self($rows, self::count($leads), $schools);
    }

    /** @return array{total: int, approved: int, trial: int, students: int, rate: ?int} */
    private static function count(Collection $leads): array
    {
        $students = $leads->whereNotNull('student')->count();

        return [
            'total' => $leads->count(),
            'approved' => $leads->filter(fn (Lead $lead) => self::wasApproved($lead))->count(),
            'trial' => $leads->filter(fn (Lead $lead) => in_array($lead->trial?->status, [TrialStatus::Assessed, TrialStatus::Done], true))->count(),
            'students' => $students,
            'rate' => $leads->isEmpty() ? null : (int) round($students / $leads->count() * 100),
        ];
    }

    /** Termasuk yang berhenti setelah disetujui. */
    private static function wasApproved(Lead $lead): bool
    {
        return $lead->status->allowsAccount()
            || ($lead->status === LeadStatus::Dropped && $lead->decided_at !== null && $lead->rejection_reason === null);
    }
}
