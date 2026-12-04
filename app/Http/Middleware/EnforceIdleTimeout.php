<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memaksa login ulang bila sesi idle melewati SESSION_LIFETIME (AC-01-4).
 * Driver database tidak memutus sesi idle secara pasti (GC acak), jadi dicek di setiap request.
 */
class EnforceIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        $sesi = $request->session();
        $terakhir = $sesi->get('last_activity_at');
        $batas = now()->subMinutes((int) config('session.lifetime'))->timestamp;

        if ($terakhir !== null && $terakhir < $batas) {
            Filament::auth()->logout();
            $sesi->invalidate();
            $sesi->regenerateToken();

            return redirect()->guest(Filament::getLoginUrl());
        }

        $sesi->put('last_activity_at', now()->timestamp);

        return $next($request);
    }
}
