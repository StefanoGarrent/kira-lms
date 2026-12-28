<?php

namespace App\Http\Controllers\Portal;

use App\Actions\Trials;
use App\Enums\TrialStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ServesFamily;
use App\Models\ClassGroup;
use App\Models\Lead;
use App\Models\TrialSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Pengajuan trial oleh orang tua atau siswa, dan statusnya sampai rapor terbit. */
class TrialController extends Controller
{
    use ServesFamily;

    public function __construct(private Trials $trials) {}

    public function show(Request $request, Lead $lead): View|RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $lead->load(['classChoice', 'trial.slot' => ['timeSlot', 'room', 'instructor'], 'trial.placedModule']);

        if (! $lead->trial && ! $lead->canRequestTrial()) {
            return redirect()->route($this->homeRoute($request->user()));
        }

        return view('portal.trial', [
            'lead' => $lead,
            'trial' => $lead->trial,
            'slots' => $lead->canRequestTrial() ? $this->openSlots($lead) : collect(),
            'back' => $this->homeRoute($request->user()),
        ]);
    }

    public function store(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $data = $request->validate(
            ['trial_slot_id' => ['required', 'integer', 'exists:trial_slots,id']],
            ['trial_slot_id.*' => 'Pilih salah satu jadwal yang tersedia.'],
        );
        $this->trials->request($lead, TrialSlot::findOrFail($data['trial_slot_id']), $request->user());

        return redirect()->route('trial.show', $lead)->with('status', 'Trial sudah diajukan. Admin akan menyetujuinya.');
    }

    public function otherDays(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $data = $request->validate([
            'preferred_days' => ['required', 'array'],
            'preferred_days.*' => ['integer', 'in:'.implode(',', array_keys(ClassGroup::DAYS))],
            'note' => ['nullable', 'string', 'max:300'],
        ], [
            'preferred_days.*' => 'Pilih paling sedikit satu hari.',
            'note.max' => 'Catatan paling banyak 300 huruf.',
        ]);
        $this->trials->requestOtherDays($lead, $data['preferred_days'], $data['note'] ?? null, $request->user());

        return redirect()->route('trial.show', $lead)->with('status', 'Pengajuan terkirim. Admin akan mencarikan jadwal.');
    }

    public function cancel(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeFamily($request->user(), $lead);
        $this->trials->cancel($lead, $request->user());

        return redirect()->route('trial.show', $lead)->with('status', 'Pengajuan trial dibatalkan.');
    }

    /** Jadwal terbuka yang belum dimulai, ditambah jadwal yang sedang diajukan anak itu. */
    private function openSlots(Lead $lead): Collection
    {
        $current = $lead->trial?->status === TrialStatus::Requested ? $lead->trial->trial_slot_id : null;

        return TrialSlot::with(['timeSlot', 'instructor'])->withCount('seatedTrials')
            ->whereDate('date', '>=', today())
            ->where(fn ($q) => $q->where('is_open', true)->orWhere('id', $current))
            ->orderBy('date')->orderBy('time_slot_id')->get()
            ->filter(fn (TrialSlot $slot) => $slot->startsAt()->isFuture())->values();
    }
}
