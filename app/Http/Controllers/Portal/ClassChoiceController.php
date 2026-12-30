<?php

namespace App\Http\Controllers\Portal;

use App\Actions\ClassChoices;
use App\Actions\Trials;
use App\Enums\ChoiceStatus;
use App\Enums\TrialStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ServesFamily;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\Module;
use App\Models\Semester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Orang tua atau siswa memilih jadwal kelas. Akun orang tua dan siswa mengubah pilihan yang sama. */
class ClassChoiceController extends Controller
{
    use ServesFamily;

    public function __construct(private ClassChoices $choices) {}

    public function show(Request $request, Lead $lead): View|RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);

        if ($lead->trial?->status === TrialStatus::Requested) {
            return redirect()->route('trial.show', $lead);
        }
        if ($lead->confirmedClass()) {
            return redirect()->route('child.show', $lead);
        }
        if (! $lead->hasClassStep()) {
            return redirect()->route($this->homeRoute($request->user()));
        }

        $lead->load(['classChoice.classGroup' => fn ($q) => $q->with(['timeSlot', 'room', 'instructor', 'semester'])]);

        return view('portal.choose-class', [
            'lead' => $lead,
            'choice' => $lead->classChoice,
            'module' => $lead->classChoice?->module ?? Module::forClass($lead->placement()),
            'closed' => $lead->closedModule(),
            'groups' => $this->availableGroups($lead),
            'back' => $this->homeRoute($request->user()),
        ]);
    }

    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $data = $request->validate(
            ['class_group_id' => ['required', 'integer', 'exists:class_groups,id']],
            ['class_group_id.*' => 'Pilih salah satu jadwal yang tersedia.'],
        );
        $this->choices->choose($lead, ClassGroup::findOrFail($data['class_group_id']), $request->user());

        return redirect()->route('class-choice.show', $lead)->with('status', 'Kursi sudah dipesan. Admin akan mengonfirmasi jadwalnya.');
    }

    public function waitlist(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $this->choices->joinWaitlist($lead, $request->user());

        return redirect()->route('class-choice.show', $lead)->with('status', 'Anak sudah masuk daftar tunggu. Admin akan menghubungi Anda.');
    }

    public function skipTrial(Request $request, Lead $lead, Trials $trials): RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $trials->skip($lead, $request->user());

        return redirect()->route('class-choice.show', $lead);
    }

    /** Kelas terbuka untuk modul anak, ditambah kelas yang sedang dipilihnya. */
    private function availableGroups(Lead $lead): Collection
    {
        $module = Module::forClass($lead->placement());

        if (! $module?->is_open || ! $lead->canChooseClass() || $lead->classChoice?->status === ChoiceStatus::Confirmed) {
            return collect();
        }

        return ClassGroup::with(['timeSlot', 'room', 'instructor', 'semester'])->withCount('seatedChoices')
            ->where('semester_id', Semester::current()?->id)->where('module_id', $module->id)
            ->where(fn ($q) => $q->where('is_open', true)->orWhere('id', $lead->classChoice?->class_group_id))
            ->orderBy('weekday')->orderBy('room_id')->orderBy('time_slot_id')->get();
    }
}
