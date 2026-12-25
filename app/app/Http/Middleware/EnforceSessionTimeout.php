<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionTimeout
{
    /**
     * Enforce an idle session timeout based on the configured session lifetime.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutSeconds = max(60, (int) config('session.lifetime', 60) * 60);
        $lastActivity = $request->session()->get('opstik_last_activity');

        if (
            Auth::viaRemember()
            || ($lastActivity !== null && (now()->timestamp - (int) $lastActivity) >= $timeoutSeconds)
        ) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Cookie::queue(Cookie::forget(Auth::getRecallerName()));

            $message = 'Sesi kamu udah habis nih (lebih dari 1 jam). Login ulang dulu ya!';

            if ($request->expectsJson() || $request->routeIs('auth.session-check')) {
                return response()->json([
                    'authenticated' => false,
                    'expired' => true,
                    'message' => $message,
                ], 401);
            }

            return redirect()->route('auth.login')->with('status', $message);
        }

        // Background 60s ping must not extend idle session lifetime once initialized.
        if ($lastActivity === null || ! $request->routeIs('auth.session-check')) {
            $request->session()->put('opstik_last_activity', now()->timestamp);
        }

        return $next($request);
    }
}
