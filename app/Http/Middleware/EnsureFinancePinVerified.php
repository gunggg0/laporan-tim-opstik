<?php

namespace App\Http\Middleware;

use App\Models\FinSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFinancePinVerified
{
    public const PIN_TIMEOUT_SECONDS = 900;

    /**
     * Require a valid, non-expired 6-digit Private F&P PIN session for the authenticated user.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('auth.login');
        }

        $setting = FinSetting::query()->where('user_id', $user->id)->first();

        if (! $setting || ! $setting->hasPin()) {
            $request->session()->forget(['fin_pin_verified_user_id', 'fin_pin_last_activity']);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'PIN keamanan Private F&P belum dibuat.',
                    'locked' => true,
                    'has_pin' => false,
                    'redirect' => route('finance.lock'),
                ], 423);
            }

            return redirect()->route('finance.lock');
        }

        $verifiedUserId = $request->session()->get('fin_pin_verified_user_id');
        $lastActivity = $request->session()->get('fin_pin_last_activity');

        $isExpired = $verifiedUserId === null
            || (int) $verifiedUserId !== (int) $user->id
            || $lastActivity === null
            || (now()->timestamp - (int) $lastActivity) >= self::PIN_TIMEOUT_SECONDS;

        if ($isExpired) {
            $request->session()->forget(['fin_pin_verified_user_id', 'fin_pin_last_activity']);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi PIN Private F&P udah kekunci lagi nih (idle 15 menit). Masukin PIN lagi ya.',
                    'locked' => true,
                    'has_pin' => true,
                    'redirect' => route('finance.lock'),
                ], 423);
            }

            return redirect()->route('finance.lock');
        }

        $request->session()->put('fin_pin_last_activity', now()->timestamp);

        return $next($request);
    }
}
