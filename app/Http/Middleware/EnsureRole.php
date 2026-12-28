<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya peran tertentu yang aktif yang boleh membuka halaman portal. Pemakaian: `role:siswa` atau `role:siswa,orang_tua`. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active && $user->hasRole(...array_map(UserRole::from(...), $roles)), 403);

        return $next($request);
    }
}
