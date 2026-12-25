<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $credentialsInput = trim((string) $request->validated('username'));
        $password = (string) $request->validated('password');
        $remember = $request->boolean('remember');

        $authenticated = Auth::attempt([
            'username' => $credentialsInput,
            'password' => $password,
        ], $remember);

        if (! $authenticated && filter_var($credentialsInput, FILTER_VALIDATE_EMAIL)) {
            $authenticated = Auth::attempt([
                'email' => $credentialsInput,
                'password' => $password,
            ], $remember);
        }

        if (! $authenticated) {
            $message = 'Username atau password-nya belum pas nih, cek lagi yuk!';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()
                ->withErrors(['username' => $message])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->put('opstik_last_activity', now()->timestamp);
        $user = $request->user();
        $redirectUrl = session()->pull('url.intended', route('laporan.index'));

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $redirectUrl,
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'full_name' => $user->displayName(),
                    'role' => $user->role,
                ],
            ]);
        }

        return redirect()->to($redirectUrl);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('auth.login'),
            ]);
        }

        return redirect()->route('auth.login');
    }

    public function sessionCheck(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'authenticated' => $user !== null,
            'timeout_minutes' => (int) config('session.lifetime', 60),
            'user' => $user ? [
                'id' => $user->id,
                'username' => $user->username,
                'full_name' => $user->displayName(),
                'role' => $user->role,
            ] : null,
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->update([
            'full_name' => $validated['full_name'],
            'name' => $validated['full_name'],
            'email' => $validated['email'] ?? $user->email,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sip, profil kamu udah ke-update nih!',
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                    'full_name' => $user->displayName(),
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ]);
        }

        return back()->with('success', 'Sip, profil kamu udah ke-update nih!');
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make((string) $request->validated('password')),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Sip, password baru kamu udah kesimpen!',
            ]);
        }

        return back()->with('success', 'Sip, password baru kamu udah kesimpen!');
    }
}
