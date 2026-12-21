<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Ganti kata sandi sendiri (siswa dan orang tua; staf memakai halaman yang sama di panel). */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('account.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(
            [
                'current_password' => ['required', 'current_password'],
                'password' => ['required', 'confirmed', Password::min(8)],
            ],
            [
                'current_password.required' => 'Kata sandi sekarang wajib diisi.',
                'current_password.current_password' => 'Kata sandi sekarang tidak cocok.',
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.confirmed' => 'Ulangi kata sandi baru dengan isi yang sama.',
                'password.min' => 'Kata sandi baru minimal 8 karakter.',
            ],
        );

        $request->user()->update(['password' => $request->input('password')]);
        $request->session()->regenerate();

        return back()->with('status', 'Kata sandi berhasil diganti.');
    }
}
