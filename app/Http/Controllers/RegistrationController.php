<?php

namespace App\Http\Controllers;

use App\Actions\RegisterLead;
use App\Enums\EntryClass;
use App\Enums\LeadSource;
use App\Http\Requests\StoreRegistrationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('registration.create', [
            'grades' => StoreRegistrationRequest::GRADES,
            'entryClasses' => EntryClass::options(),
            'sources' => LeadSource::options(),
        ]);
    }

    public function store(StoreRegistrationRequest $request, RegisterLead $registerLead): RedirectResponse
    {
        if (! $request->isSpam()) {
            $registerLead->handleOrSkip($request->validated());
        }

        return redirect()->route('registration.thanks');
    }

    public function thanks(): View
    {
        return view('registration.thanks', [
            'whatsappUrl' => 'https://wa.me/'.config('kira.whatsapp_admin'),
            'landingUrl' => config('kira.landing_url'),
        ]);
    }
}
