<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ExpireInactiveSession
{
    private const IDLE_TIMEOUT_SECONDS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $lastActivity = (int) $request->session()->get('_last_activity_at', 0);
            if ($lastActivity > 0 && time() - $lastActivity >= self::IDLE_TIMEOUT_SECONDS) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('warning', 'Tu sesión terminó después de 10 minutos de inactividad. Inicia sesión nuevamente.');
            }

            $request->session()->put('_last_activity_at', time());
        }

        return $next($request);
    }
}
