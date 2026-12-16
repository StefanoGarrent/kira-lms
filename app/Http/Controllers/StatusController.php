<?php

namespace App\Http\Controllers;

use App\Support\RegistrationLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman Cek Status: orang tua/siswa melihat hasil pendaftaran dengan email dari formulir. */
class StatusController extends Controller
{
    public const SESSION_KEY = 'status_email';

    public function show(Request $request): View
    {
        $email = $request->session()->get(self::SESSION_KEY);

        return view('status.show', [
            'lookup' => $email ? RegistrationLookup::for($email) : null,
            'whatsappUrl' => 'https://wa.me/'.config('kira.whatsapp_admin'),
        ]);
    }

    /** Email disimpan di sesi, tidak di alamat halaman. */
    public function check(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:150']],
            ['email.required' => 'Masukkan email yang diisi di formulir.', 'email.email' => 'Alamat email tidak valid.'],
        );

        $request->session()->put(self::SESSION_KEY, mb_strtolower(trim($validated['email'])));

        return redirect()->route('status.show');
    }
}
