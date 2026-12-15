<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga API karyawan: hanya akun role employee yang aktif dan terhubung ke satu mekanik.
 * Akun SOH/manajer tidak boleh memakai API ini.
 */
class EnsureEmployeeAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isEmployee() || ! $user->is_active || $user->mechanic_id === null) {
            abort(Response::HTTP_FORBIDDEN, 'Akun ini tidak dapat memakai API karyawan.');
        }

        return $next($request);
    }
}
