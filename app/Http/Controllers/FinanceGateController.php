<?php

namespace App\Http\Controllers;

use App\Models\FinSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class FinanceGateController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 600;

    public function showLock(Request $request): View
    {
        $user = $request->user();
        $setting = FinSetting::query()->where('user_id', $user->id)->first();
        $hasPin = $setting !== null && $setting->hasPin();

        $key = $this->throttleKey($request);
        $lockedSecondsRemaining = RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)
            ? max(1, RateLimiter::availableIn($key))
            : 0;

        return view('finance.lock', [
            'hasPin' => $hasPin,
            'lockedSecondsRemaining' => $lockedSecondsRemaining,
        ]);
    }

    public function setupPin(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $setting = FinSetting::query()->firstOrNew(['user_id' => $user->id]);

        if ($setting->exists && $setting->hasPin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN keamanan Private F&P udah pernah dibuat sebelumnya.',
                ], 403);
            }

            abort(403, 'PIN keamanan Private F&P sudah dibuat sebelumnya.');
        }

        $validated = $request->validate([
            'pin' => ['required', 'string', 'digits:6', 'confirmed'],
        ], [
            'pin.required' => 'PIN 6 digit wajib diisi ya.',
            'pin.digits' => 'PIN harus terdiri dari tepat 6 digit angka.',
            'pin.confirmed' => 'Konfirmasi PIN belum sama nih, cek lagi ya.',
        ]);

        $alreadyExists = false;

        DB::transaction(function () use ($user, $validated, &$alreadyExists): void {
            $lockedSetting = FinSetting::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($lockedSetting && $lockedSetting->hasPin()) {
                $alreadyExists = true;

                return;
            }

            $record = $lockedSetting ?? new FinSetting();
            $record->user_id = $user->id;
            $record->pin_hash = Hash::make($validated['pin']);
            if (! $record->exists) {
                $record->base_currency = 'IDR';
                $record->monthly_budget_target = 0;
            }
            $record->save();
        });

        if ($alreadyExists) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN keamanan Private F&P udah pernah dibuat sebelumnya.',
                ], 403);
            }

            abort(403, 'PIN keamanan Private F&P sudah dibuat sebelumnya.');
        }

        $request->session()->regenerate();
        $request->session()->put('fin_pin_verified_user_id', $user->id);
        $request->session()->put('fin_pin_last_activity', now()->timestamp);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('finance.index'),
            ]);
        }

        return redirect()
            ->route('finance.index')
            ->with('success', 'Sip, PIN Private F&P berhasil dibuat! Brankas udah kebuka nih.');
    }

    public function verifyPin(Request $request): JsonResponse|RedirectResponse|Response
    {
        $user = $request->user();
        $setting = FinSetting::query()->where('user_id', $user->id)->first();

        if (! $setting || ! $setting->hasPin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'PIN belum dibuat.',
                    'redirect' => route('finance.lock'),
                ], 422);
            }

            return redirect()->route('finance.lock');
        }

        $key = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return $this->rateLimitedResponse($request, RateLimiter::availableIn($key));
        }

        $validated = $request->validate([
            'pin' => ['required', 'string', 'digits:6'],
        ], [
            'pin.required' => 'Masukin 6 digit PIN dulu ya.',
            'pin.digits' => 'PIN harus tepat 6 digit angka.',
        ]);

        if (! Hash::check($validated['pin'], (string) $setting->pin_hash)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            $remaining = RateLimiter::remaining($key, self::MAX_ATTEMPTS);

            if ($remaining <= 0) {
                return $this->rateLimitedResponse($request, RateLimiter::availableIn($key));
            }

            $message = "PIN belum pas nih, coba lagi ya (sisa {$remaining} percobaan).";

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'errors' => ['pin' => [$message]],
                    'attempts_remaining' => $remaining,
                ], 422);
            }

            return redirect()
                ->route('finance.lock')
                ->withErrors(['pin' => $message]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put('fin_pin_verified_user_id', $user->id);
        $request->session()->put('fin_pin_last_activity', now()->timestamp);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('finance.index'),
            ]);
        }

        return redirect()
            ->route('finance.index')
            ->with('success', 'Brankas Private F&P udah kebuka nih!');
    }

    public function lockNow(Request $request): JsonResponse|RedirectResponse
    {
        $request->session()->forget(['fin_pin_verified_user_id', 'fin_pin_last_activity']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('finance.lock'),
            ]);
        }

        return redirect()
            ->route('finance.lock')
            ->with('status', 'Brankas Private F&P udah dikunci lagi ya.');
    }

    private function throttleKey(Request $request): string
    {
        return 'finance-pin:'.$request->user()->id.'|'.$request->ip();
    }

    private function rateLimitedResponse(Request $request, int $availableIn): JsonResponse|Response
    {
        $seconds = max(1, $availableIn);
        $minutes = (int) ceil($seconds / 60);
        $message = "Terlalu banyak percobaan PIN salah. Tunggu {$seconds} detik (~{$minutes} menit) dulu sebelum coba lagi ya.";

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'retry_after' => $seconds,
            ], 429);
        }

        return response()->view('finance.lock', [
            'hasPin' => true,
            'lockedSecondsRemaining' => $seconds,
            'rateLimitError' => $message,
        ], 429);
    }
}
