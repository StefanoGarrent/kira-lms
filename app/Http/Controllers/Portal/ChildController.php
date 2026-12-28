<?php

namespace App\Http\Controllers\Portal;

use App\Actions\WeeklyPlan;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ServesFamily;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\ModuleWeek;
use App\Models\Holiday;
use App\Models\User;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Halaman satu anak untuk orang tua dan siswa: profil, kelas, dan jadwal semester (PB-14). Hanya untuk dilihat. */
class ChildController extends Controller
{
    use ServesFamily;

    public function __construct(private WeeklyPlan $plan) {}

    /** Menu Jadwal: langsung ke anak yang sudah punya kelas, atau anak pertama. */
    public function index(Request $request): RedirectResponse
    {
        $children = $this->children($request->user());
        $lead = $children->first(fn (Lead $lead) => $lead->confirmedClass() !== null) ?? $children->first();

        return $lead ? redirect()->route('child.show', $lead) : redirect()->route($this->homeRoute($request->user()));
    }

    public function show(Request $request, Lead $lead): View
    {
        $this->authorizeFamily($request->user(), $lead);
        $lead->load(['student', 'trial', 'classChoice.classGroup' => ['module.topics', 'timeSlot', 'room', 'instructor', 'semester']]);
        $class = $lead->confirmedClass();

        return view('portal.child', [
            'lead' => $lead,
            'class' => $class,
            'rows' => $class ? $this->schedule($class) : [],
            'siblings' => $this->children($request->user()),
            'back' => $this->homeRoute($request->user()),
        ]);
    }

    /** @return Collection<int, Lead> Anak yang terhubung ke akun ini. */
    private function children(User $user): Collection
    {
        return Lead::with('classChoice.classGroup')
            ->where($user->hasRole(UserRole::Parent) ? 'parent_user_id' : 'student_user_id', $user->id)
            ->orderBy('child_name')->get();
    }

    /** Pertemuan dan hari libur menurut tanggal. @return list<array<string, mixed>> */
    private function schedule(ClassGroup $class): array
    {
        $semester = $class->semester;
        $dates = $class->meetingDates();
        $next = $class->meetingAfter(now());

        return $this->plan->for($semester, $class->module)
            ->map(fn (ModuleWeek $week) => [
                'meeting' => $week->meeting,
                'at' => $at = $dates[$week->meeting - 1]->locale('id'),
                'title' => $week->heading(),
                'detail' => $week->topics->pluck('summary')->filter()->join('. '),
                'state' => match (true) {
                    now()->gte($at->setTimeFromTimeString($class->timeSlot->ends_at)) => 'Selesai',
                    now()->gte($at) => 'Berlangsung',
                    $next !== null && $at->equalTo($next) => 'Berikutnya',
                    default => null,
                },
            ])
            ->concat(collect(Holiday::named())
                ->map(fn (string $name, string $date) => ['holiday' => $name, 'at' => CarbonImmutable::parse($date)->locale('id')])
                // Hanya libur yang mengenai hari kelas anak ini.
                ->filter(fn (array $row) => $row['at']->dayOfWeekIso === $class->weekday && $row['at']->between($dates->first()->startOfDay(), $dates->last()))
                ->values())
            ->sortBy(fn (array $row) => $row['at']->getTimestamp())->values()->all();
    }
}
