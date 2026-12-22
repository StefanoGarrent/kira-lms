<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya peran tertentu yang aktif yang boleh membuka halaman portal. Pemakaian: `role:siswa`. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active && $user->role === UserRole::from($role), 403);

        return $next($request);
    }
}
