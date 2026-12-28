<?php

namespace App\Http\Controllers\Portal;

use App\Actions\WeeklyPlan;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ServesFamily;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\ModuleWeek;
use App\Models\SemesterHoliday;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman satu anak untuk orang tua dan siswa: profil, kelas, dan jadwal semester (PB-14). Hanya untuk dilihat. */
class ChildController extends Controller
{
    use ServesFamily;

    public function __construct(private WeeklyPlan $plan) {}

    public function show(Request $request, Lead $lead): View
    {
        $this->authorizeFamily($request->user(), $lead);
        $lead->load(['student', 'trial', 'classChoice.classGroup' => ['module.topics', 'timeSlot', 'room', 'instructor', 'semester.holidays']]);
        $class = $lead->confirmedClass();

        return view('portal.child', [
            'lead' => $lead,
            'class' => $class,
            'rows' => $class ? $this->schedule($class) : [],
            'back' => $this->homeRoute($request->user()),
        ]);
    }

    /** Pertemuan dan minggu libur menurut tanggal. @return list<array<string, mixed>> */
    private function schedule(ClassGroup $class): array
    {
        $semester = $class->semester;
        $next = $class->meetingAfter(now());

        return $this->plan->for($semester, $class->module)
            ->map(fn (ModuleWeek $week) => [
                'meeting' => $week->meeting,
                'at' => $at = $class->meetingAt($week->meeting)->locale('id'),
                'title' => $week->heading(),
                'detail' => $week->topics->pluck('summary')->filter()->join('. '),
                'state' => match (true) {
                    now()->gte($at->setTimeFromTimeString($class->timeSlot->ends_at)) => 'Selesai',
                    now()->gte($at) => 'Berlangsung',
                    $next !== null && $at->equalTo($next) => 'Berikutnya',
                    default => null,
                },
            ])
            ->concat($semester->holidays
                ->filter(fn (SemesterHoliday $holiday) => $holiday->week_start->between($semester->starts_on, $semester->weekStart($semester->meetings)))
                ->map(fn (SemesterHoliday $holiday) => ['holiday' => $holiday->note ?: 'Minggu libur', 'at' => $holiday->week_start->locale('id')]))
            ->sortBy(fn (array $row) => $row['at']->getTimestamp())->values()->all();
    }
}
