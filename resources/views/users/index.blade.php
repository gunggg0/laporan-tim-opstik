@extends('layouts.app')

@section('title', 'Kelola Anggota')
@section('page-title', 'Kelola Anggota')
@section('page-subtitle', 'Tambah akun baru, atur role akses (Administrator / Pimpinan / Member), atau update data loginnya di sini')

@section('content')
@php
    $authUser = auth()->user();
    $roles = $roleOptions ?? [
        'admin' => 'Administrator',
        'pimpinan' => 'Pimpinan',
        'anggota' => 'Member',
    ];
@endphp

<div class="space-y-5">
    <!-- Top Action & Filter Bar -->
    <div class="opstik-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <form method="GET" action="{{ route('users.index') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            <div class="sm:col-span-2 lg:col-span-1">
                <label for="userSearch" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Cari Anggota</label>
                <input id="userSearch" type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                       placeholder="Username, nama lengkap, email..." class="opstik-input">
            </div>
            <div>
                <label for="userRoleFilter" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Filter Role</label>
                <select id="userRoleFilter" name="role" class="opstik-input">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $roleKey => $roleName)
                        <option value="{{ $roleKey }}" {{ ($filters['role'] ?? '') === $roleKey ? 'selected' : '' }}>{{ $roleName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="opstik-btn-obsidian flex-1 sm:flex-initial">Terapkan</button>
                @if (($filters['search'] ?? '') !== '' || ($filters['role'] ?? '') !== '')
                    <a href="{{ route('users.index') }}" class="opstik-btn-outline">Reset</a>
                @endif
            </div>
        </form>

        <div class="flex items-center justify-end shrink-0">
            <button type="button" data-open-modal="createUserModal" class="opstik-btn-primary w-full sm:w-auto">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                Tambah User
            </button>
        </div>
    </div>

    <!-- Users Table -->
    <div class="opstik-card overflow-hidden">
        <div class="px-5 py-3.5 bg-[#F6F4F8] dark:bg-[#171C31] border-b border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs font-semibold text-[#14101A] dark:text-[#F1F3FA]">
                Udah terdaftar: <span class="font-bold tabular-nums">{{ $users->total() }}</span> anggota
            </div>
            <div class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">
                Atur hak akses Administrator, Pimpinan, dan Member OpsTIK di sini
            </div>
        </div>

        @if ($users->isEmpty())
            <div class="p-12 text-center space-y-2">
                <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Nggak ada anggota yang cocok nih</div>
                <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Coba ganti kata kunci atau filter role-nya, yuk.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#14101A] dark:bg-[#151A2E] text-white text-xs font-semibold">
                            <th class="py-3 px-3.5">Anggota</th>
                            <th class="py-3 px-2.5">Username</th>
                            <th class="py-3 px-2.5">Email</th>
                            <th class="py-3 px-2.5">Role Akses</th>
                            <th class="py-3 px-2.5 text-center whitespace-nowrap">Laporan</th>
                            <th class="py-3 px-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs">
                        @foreach ($users as $userItem)
                            @php
                                $userName = $userItem->displayName();
                                $userInitials = collect(explode(' ', trim($userName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $p) => mb_strtoupper(mb_substr($p, 0, 1)))
                                    ->implode('');
                                $normalizedRole = $userItem->role === 'guest' ? 'pimpinan' : $userItem->role;
                                $itemRoleLabel = $roles[$normalizedRole] ?? ucfirst($userItem->role);
                                $isSelf = $authUser && (int) $userItem->id === (int) $authUser->id;
                                $editUserPayload = [
                                    'id' => $userItem->id,
                                    'username' => $userItem->username,
                                    'full_name' => $userItem->full_name ?: $userItem->name,
                                    'email' => $userItem->email ?? '',
                                    'role' => $normalizedRole,
                                    'is_self' => $isSelf,
                                ];
                            @endphp
                            <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#252D4B]/70 transition-colors">
                                <td class="py-3 px-3.5 max-w-[200px]">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-xl opstik-maroon-gradient text-white text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ $userInitials ?: 'OP' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-[13px] text-[#14101A] dark:text-[#F1F3FA] flex items-center gap-1.5">
                                                <span class="truncate">{{ $userName }}</span>
                                                @if ($isSelf)
                                                    <span class="px-1.5 py-0.5 rounded-lg bg-[#F9EFF2] dark:bg-[#8C1B3A]/25 text-[#6B0F1A] dark:text-[#F8C6D3] text-[10px] font-semibold shrink-0">Kamu</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-2.5 font-medium text-[#1E1928] dark:text-[#F1F3FA] whitespace-nowrap">
                                    &#64;{{ $userItem->username }}
                                </td>
                                <td class="py-3 px-2.5 text-[#5C546A] dark:text-[#B0B8D4] max-w-[180px] truncate">
                                    {{ $userItem->email ?: '-' }}
                                </td>
                                <td class="py-3 px-2.5 whitespace-nowrap">
                                    @if ($normalizedRole === 'admin')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl opstik-maroon-gradient text-white text-[11px] font-semibold">
                                            {{ $itemRoleLabel }}
                                        </span>
                                    @elseif ($normalizedRole === 'pimpinan')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-[#14101A] dark:bg-[#283154] text-white text-[11px] font-semibold">
                                            {{ $itemRoleLabel }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-[#F6F4F8] dark:bg-[#1E243D] border border-[#E6E0EB] dark:border-[#2F385C] text-[#1E1928] dark:text-[#F1F3FA] text-[11px] font-semibold">
                                            {{ $itemRoleLabel }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-2.5 text-center font-semibold text-[#14101A] dark:text-[#F1F3FA] tabular-nums">
                                    {{ $userItem->laporans_count ?? 0 }}
                                </td>
                                <td class="py-3 px-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                                class="btn-edit-user px-2.5 py-1.5 rounded-xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] hover:border-[#8C1B3A] hover:text-[#8C1B3A] dark:hover:text-[#F08FA6] text-xs font-semibold text-[#1E1928] dark:text-[#F1F3FA] transition-colors cursor-pointer"
                                                data-user="{{ json_encode($editUserPayload) }}">
                                            Edit &amp; Role
                                        </button>

                                        @if (!$isSelf)
                                            <form method="POST" action="{{ route('users.destroy', $userItem) }}" class="inline"
                                                  onsubmit="return confirm('Serius mau hapus akun {{ $userItem->username }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2A121C] hover:bg-[#6B0F1A] text-[#6B0F1A] dark:text-[#F8B4C4] hover:text-white text-xs font-semibold transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="px-5 py-4 border-t border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/80 dark:bg-[#151A2E]">
                    {{ $users->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

<!-- Create User Modal -->
<div id="createUserModal" class="opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-lg overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <div>
                <h3 class="font-display text-sm font-bold tracking-tight">Tambah Anggota Baru</h3>
                <p class="text-[11px] text-white/75">Bikin akun baru sekaligus atur role aksesnya, yuk</p>
            </div>
            <button type="button" data-close-modal="createUserModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
        </div>
        <form method="POST" action="{{ route('users.store') }}" class="p-5 space-y-4">
            @csrf
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="create_username" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Username <span class="text-[#B91C2E]">*</span></label>
                    <input id="create_username" type="text" name="username" value="{{ old('username') }}" class="opstik-input" placeholder="contoh: mahdi" required>
                </div>
                <div>
                    <label for="create_role" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Role Akses <span class="text-[#B91C2E]">*</span></label>
                    <select id="create_role" name="role" class="opstik-input" required>
                        @foreach ($roles as $roleKey => $roleName)
                            <option value="{{ $roleKey }}" {{ old('role', 'anggota') === $roleKey ? 'selected' : '' }}>{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="create_full_name" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nama Lengkap <span class="text-[#B91C2E]">*</span></label>
                <input id="create_full_name" type="text" name="full_name" value="{{ old('full_name') }}" class="opstik-input" placeholder="Nama lengkap anggota" required>
            </div>
            <div>
                <label for="create_email" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Email <span class="text-[11px] font-normal text-[#8C83A0] dark:text-[#9AA3C2]">(Opsional)</span></label>
                <input id="create_email" type="email" name="email" value="{{ old('email') }}" class="opstik-input" placeholder="nama@domain.go.id">
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="create_password" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Password <span class="text-[#B91C2E]">*</span></label>
                    <input id="create_password" type="password" name="password" class="opstik-input" minlength="6" required>
                </div>
                <div>
                    <label for="create_password_confirmation" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Konfirmasi Password <span class="text-[#B91C2E]">*</span></label>
                    <input id="create_password_confirmation" type="password" name="password_confirmation" class="opstik-input" minlength="6" required>
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2.5">
                <button type="button" data-close-modal="createUserModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User & Role Modal -->
<div id="editUserModal" class="opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-lg overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <div>
                <h3 class="font-display text-sm font-bold tracking-tight">Edit User &amp; Role</h3>
                <p class="text-[11px] text-white/75">Update profil, role akses, atau reset password di sini</p>
            </div>
            <button type="button" data-close-modal="editUserModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
        </div>
        <form id="editUserForm" method="POST" action="#" class="p-5 space-y-4">
            @csrf
            @method('PUT')
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit_username" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Username <span class="text-[#B91C2E]">*</span></label>
                    <input id="edit_username" type="text" name="username" class="opstik-input" required>
                </div>
                <div>
                    <label for="edit_role" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Role Akses <span class="text-[#B91C2E]">*</span></label>
                    <select id="edit_role" name="role" class="opstik-input" required>
                        @foreach ($roles as $roleKey => $roleName)
                            <option value="{{ $roleKey }}">{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p id="editSelfRoleNotice" class="hidden text-xs text-[#8C1B3A] dark:text-[#F08FA6]">
                Info aja: Role akun yang lagi kamu pakai nggak bisa diturunin dari Administrator, ya.
            </p>
            <div>
                <label for="edit_full_name" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nama Lengkap <span class="text-[#B91C2E]">*</span></label>
                <input id="edit_full_name" type="text" name="full_name" class="opstik-input" required>
            </div>
            <div>
                <label for="edit_email" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Email <span class="text-[11px] font-normal text-[#8C83A0] dark:text-[#9AA3C2]">(Opsional)</span></label>
                <input id="edit_email" type="email" name="email" class="opstik-input">
            </div>
            <div class="pt-2 border-t border-[#E6E0EB] dark:border-[#2F385C] space-y-3">
                <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Reset Password <span class="font-normal">(kosongin aja kalau nggak mau ganti)</span></div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="edit_password" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Password Baru</label>
                        <input id="edit_password" type="password" name="password" class="opstik-input" minlength="6">
                    </div>
                    <div>
                        <label for="edit_password_confirmation" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Konfirmasi Password</label>
                        <input id="edit_password_confirmation" type="password" name="password_confirmation" class="opstik-input" minlength="6">
                    </div>
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2.5">
                <button type="button" data-close-modal="editUserModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const updateUrlTemplate = @json(route('users.update', ['user' => '__ID__'], false));
    const editForm = document.getElementById('editUserForm');
    const editSelfNotice = document.getElementById('editSelfRoleNotice');

    document.querySelectorAll('.btn-edit-user').forEach(btn => {
        btn.addEventListener('click', () => {
            try {
                const user = JSON.parse(btn.dataset.user || '{}');
                editForm.action = updateUrlTemplate.replace('__ID__', user.id);
                document.getElementById('edit_username').value = user.username || '';
                document.getElementById('edit_full_name').value = user.full_name || '';
                document.getElementById('edit_email').value = user.email || '';
                document.getElementById('edit_role').value = user.role || 'anggota';
                document.getElementById('edit_password').value = '';
                document.getElementById('edit_password_confirmation').value = '';
                editSelfNotice?.classList.toggle('hidden', !user.is_self);
                window.opstikModal.open('editUserModal');
            } catch (e) {}
        });
    });
});
</script>
@endpush
