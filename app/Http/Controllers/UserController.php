<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = trim((string) $request->input('role', ''));

        $query = User::query()->withCount('laporans');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('username', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== '') {
            if ($roleFilter === 'pimpinan') {
                $query->whereIn('role', ['pimpinan', 'guest']);
            } elseif ($roleFilter === 'anggota') {
                $query->whereIn('role', ['anggota', 'member']);
            } else {
                $query->where('role', $roleFilter);
            }
        }

        $users = $query->orderBy('role')->orderBy('username')->paginate(15)->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
            ],
            'roleOptions' => config('opstik.role_labels', [
                'admin' => 'Administrator',
                'pimpinan' => 'Pimpinan',
                'anggota' => 'Member',
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:100', 'alpha_dash', 'unique:users,username'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'pimpinan', 'anggota'])],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $newUser = User::create([
            'username' => $validated['username'],
            'name' => $validated['full_name'],
            'full_name' => $validated['full_name'],
            'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        ActivityLog::record(
            $request->user(),
            "Menambahkan akun pengguna baru: {$newUser->username} ({$newUser->role})"
        );

        return redirect()
            ->route('users.index')
            ->with('success', "Sip, akun {$newUser->username} udah berhasil ditambahin nih!");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:100', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'pimpinan', 'anggota'])],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $actingUser = $request->user();
        if ((int) $user->id === (int) $actingUser->id && $validated['role'] !== 'admin') {
            return back()
                ->withErrors(['role' => 'Waduh, nggak bisa nurunin role akun sendiri pas lagi login ya.'])
                ->withInput();
        }

        $oldRole = $user->role;

        $updateData = [
            'username' => $validated['username'],
            'name' => $validated['full_name'],
            'full_name' => $validated['full_name'],
            'email' => ($validated['email'] ?? '') !== '' ? $validated['email'] : null,
            'role' => $validated['role'],
        ];

        if (($validated['password'] ?? '') !== '') {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        $roleNote = $oldRole !== $validated['role'] ? " (role {$oldRole} -> {$validated['role']})" : '';
        ActivityLog::record(
            $actingUser,
            "Memperbarui akun pengguna: {$user->username}{$roleNote}"
        );

        return redirect()
            ->route('users.index')
            ->with('success', "Sip, data {$user->username} udah ke-update nih!");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $user->id === (int) $request->user()->id) {
            return back()->with('error', 'Nggak bisa hapus akun sendiri ya.');
        }

        $username = $user->username;
        $user->delete();

        ActivityLog::record(
            $request->user(),
            "Menghapus akun pengguna: {$username}"
        );

        return redirect()
            ->route('users.index')
            ->with('success', "Oke, akun {$username} udah dihapus ya.");
    }
}
