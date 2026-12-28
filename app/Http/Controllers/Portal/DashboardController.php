<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kerangka dashboard Siswa dan Orang tua (Sprint 2). Menu fitur rilis berikutnya bertanda "Segera hadir". */
class DashboardController extends Controller
{
    public function student(Request $request): View
    {
        return view('portal.student', [
            'user' => $request->user(),
            'lead' => Lead::with(['classChoice.classGroup' => ['timeSlot', 'room', 'instructor', 'semester.holidays'], 'trial.slot' => ['timeSlot', 'room', 'instructor']])
                ->where('student_user_id', $request->user()->id)->latest()->first(),
        ]);
    }

    public function parent(Request $request): View
    {
        return view('portal.parent', [
            'user' => $request->user(),
            'children' => Lead::with(['classChoice.classGroup' => ['timeSlot', 'room', 'instructor', 'semester.holidays'], 'trial.slot' => ['timeSlot', 'room', 'instructor']])
                ->where('parent_user_id', $request->user()->id)->orderBy('child_name')->get(),
        ]);
    }
}
