<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\RegistrationLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Buat akun LMS setelah pendaftaran disetujui (email dari formulir + kata sandi). */
class AccountController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $lookup = $this->eligibleLookup($request);
        if (! $lookup) {
            return $this->backToStatus();
        }

        return view('account.create', ['lookup' => $lookup]);
    }

    public function store(Request $request): RedirectResponse
    {
        $lookup = $this->eligibleLookup($request);
        if (! $lookup) {
            return $this->backToStatus();
        }

        $request->validate(
            ['password' => ['required', 'confirmed', Password::min(8)]],
            [
                'password.required' => 'Kata sandi wajib diisi.',
                'password.confirmed' => 'Ulangi kata sandi dengan isi yang sama.',
                'password.min' => 'Kata sandi minimal 8 karakter.',
            ],
        );

        $user = DB::transaction(function () use ($lookup, $request) {
            $user = User::create([
                'name' => $lookup->accountName(),
                'email' => $lookup->email,
                'password' => $request->input('password'),
                'role' => $lookup->role,
                'is_active' => true,
            ]);
            $lookup->linkTo($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(StatusController::SESSION_KEY);

        return redirect()->route($user->role === UserRole::Student ? 'student.dashboard' : 'parent.dashboard');
    }

    private function eligibleLookup(Request $request): ?RegistrationLookup
    {
        $email = $request->session()->get(StatusController::SESSION_KEY);
        $lookup = $email ? RegistrationLookup::for($email) : null;

        return $lookup?->canCreateAccount() ? $lookup : null;
    }

    private function backToStatus(): RedirectResponse
    {
        return redirect()->route('status.show')
            ->with('notice', 'Akun hanya bisa dibuat setelah pendaftaran disetujui, satu akun untuk satu email.');
    }
}
