<?php

namespace App\Http\Controllers;

use App\Actions\Trials;
use App\Enums\TrialStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Portal\Concerns\ServesFamily;
use App\Models\Trial;
use App\Support\TrialReport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Rapor trial (PDF) untuk keluarga anak itu dan staf yang berkepentingan. */
class TrialReportController extends Controller
{
    use ServesFamily;

    public function show(Request $request, Trial $trial, TrialReport $report): Response
    {
        $user = $request->user();

        abort_unless($this->isFamily($user, $trial->lead) || Trials::canDecide($user) || Trials::canAssess($user, $trial)
            || ($user->is_active && $user->hasRole(UserRole::Director)), 403);
        abort_unless($trial->status === TrialStatus::Done && $trial->lead, 404);

        return response($report->pdf($trial), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="rapor-trial-'.Str::slug($trial->lead->child_name).'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
