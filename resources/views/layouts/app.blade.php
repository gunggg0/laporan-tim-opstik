<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Laporan OpsTIK') — Portal OpsTIK</title>
    <link rel="icon" type="image/png" href="{{ asset('images/opstik.png') }}">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('opstik_theme');
                var theme = (saved === 'dark' || saved === 'light')
                    ? saved
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.classList.toggle('dark', theme === 'dark');
                document.documentElement.dataset.theme = theme;
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full text-[#14101A] dark:text-[#F1F3FA] antialiased selection:bg-[#8C1B3A] selection:text-white">
@php
    $authUser = auth()->user();
    $roleLabel = config('opstik.role_labels.' . ($authUser?->role ?? 'anggota'), ucfirst($authUser?->role ?? 'Anggota'));
    $displayName = $authUser?->displayName() ?? 'Pengguna';
    $initials = collect(explode(' ', trim($displayName)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div id="appShell" class="min-h-screen flex">
    <!-- Mobile Drawer Backdrop -->
    <div id="sidebarBackdrop" class="fixed inset-0 z-40 bg-[#0A0810]/70 dark:bg-[#0B0F20]/75 backdrop-blur-xs hidden lg:hidden no-print"></div>

    <!-- Midnight Cosmos & Maroon Navigation Rail -->
    <aside id="sidebarRail"
        class="no-print fixed inset-y-0 left-0 z-50 w-64 bg-[#120E1B] dark:bg-[#13182E] text-white border-r border-[#272136] dark:border-[#2C3559] flex flex-col transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] -translate-x-full lg:translate-x-0 lg:static lg:shrink-0">
        <!-- Brand Header -->
        <div class="h-16 px-4 border-b border-[#272136] dark:border-[#2C3559] flex items-center justify-between gap-3 relative overflow-hidden">
            <div class="pointer-events-none absolute -top-10 -left-10 w-36 h-36 rounded-full bg-[#8C1B3A]/25 blur-2xl"></div>
            <a href="{{ route('laporan.index') }}" class="relative z-10 flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-full bg-white p-1.5 flex items-center justify-center shrink-0 border border-white/20 shadow-sm overflow-hidden">
                    <img src="{{ asset('images/opstik.png') }}" alt="OpsTIK" class="w-full h-full object-contain rounded-full">
                </div>
                <div class="sidebar-label min-w-0">
                    <div class="font-display text-base font-bold tracking-tight text-white truncate">Portal Ops<span class="text-[#E24B6E]">TIK</span></div>
                    <div class="text-[11px] font-medium text-[#A69FB5] dark:text-[#B0B8D4] truncate">Laporan Tim Opstik</div>
                </div>
            </a>
            <button type="button" id="closeMobileSidebar" class="relative z-10 lg:hidden p-2 text-[#A69FB5] dark:text-[#B0B8D4] hover:text-white rounded-xl hover:bg-white/10 min-h-[42px] min-w-[42px] flex items-center justify-center" aria-label="Tutup menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Primary Navigation -->
        <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto">
            <div class="sidebar-label px-3 pb-2 text-[11px] font-semibold tracking-wide text-[#8C83A0] dark:text-[#96A0C2]">
                Menu Utama
            </div>

            @php
                $navItems = [
                    [
                        'label' => 'Laporan',
                        'route' => 'laporan.index',
                        'active' => request()->routeIs('laporan.index', 'laporan.edit', 'laporan.preview'),
                        'show' => true,
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
                    ],
                    [
                        'label' => 'Tambah Laporan',
                        'route' => 'laporan.create',
                        'active' => request()->routeIs('laporan.create'),
                        'show' => $authUser && !$authUser->isPimpinan(),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>',
                    ],
                    [
                        'label' => 'Import Laporan',
                        'route' => 'laporan.import',
                        'active' => request()->routeIs('laporan.import*'),
                        'show' => $authUser && !$authUser->isPimpinan(),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>',
                    ],
                    [
                        'label' => 'History & Preview',
                        'route' => 'laporan.history',
                        'active' => request()->routeIs('laporan.history'),
                        'show' => true,
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                    ],
                    [
                        'label' => 'Kalender',
                        'route' => 'agenda.index',
                        'active' => request()->routeIs('agenda.*'),
                        'show' => true,
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                    ],
                    [
                        'label' => 'Dashboard',
                        'route' => 'dashboard.index',
                        'active' => request()->routeIs('dashboard.*'),
                        'show' => (bool) $authUser,
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13h4v8H3v-8zm7-6h4v14h-4V7zm7-4h4v18h-4V3z"/>',
                    ],
                    [
                        'label' => 'Kelola Anggota',
                        'route' => 'users.index',
                        'active' => request()->routeIs('users.*'),
                        'show' => $authUser && $authUser->isAdmin(),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                    ],
                    [
                        'label' => 'Master Data OpsTIK',
                        'route' => 'master-data.index',
                        'active' => request()->routeIs('master-data.*'),
                        'show' => $authUser && $authUser->isAdmin(),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>',
                    ],
                ];
            @endphp

            @foreach ($navItems as $item)
                @if ($item['show'])
                    <a href="{{ route($item['route']) }}"
                       title="{{ $item['label'] }}"
                       class="group relative flex items-center gap-3 px-3.5 py-2.5 min-h-[42px] rounded-xl text-sm font-medium transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] {{ $item['active'] ? 'opstik-maroon-gradient text-white shadow-md shadow-[#6B0F1A]/35' : 'text-[#B9B2C8] dark:text-[#C8CEE6] hover:text-white hover:bg-white/[0.07]' }}">
                        <svg class="w-4 h-4 shrink-0 {{ $item['active'] ? 'text-white' : 'text-[#9F97B2] dark:text-[#B0B8D4] group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            {!! $item['icon'] !!}
                        </svg>
                        <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach

            @if ($authUser)
                @php
                    $isFinanceActive = request()->routeIs('finance.*');
                @endphp
                <a id="sidebarFinanceNavItem"
                   href="{{ route('finance.index') }}"
                   title="Private F&amp;P"
                   class="{{ $isFinanceActive ? '' : 'hidden ' }}group relative flex items-center gap-3 px-3.5 py-2.5 min-h-[42px] rounded-xl text-sm font-medium transition-all duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] {{ $isFinanceActive ? 'opstik-maroon-gradient text-white shadow-md shadow-[#6B0F1A]/35' : 'text-[#B9B2C8] dark:text-[#C8CEE6] hover:text-white hover:bg-white/[0.07]' }}">
                    <svg class="w-4 h-4 shrink-0 {{ $isFinanceActive ? 'text-white' : 'text-[#9F97B2] dark:text-[#B0B8D4] group-hover:text-white' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <span class="sidebar-label truncate">Private F&amp;P</span>
                </a>
            @endif
        </nav>

        <!-- Sidebar User Card -->
        <div class="p-3.5 border-t border-[#272136] dark:border-[#2C3559] bg-[#0D0A14] dark:bg-[#151B30]">
            <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-xl bg-white/[0.04] border border-white/[0.08]">
                <div class="w-9 h-9 rounded-full opstik-maroon-gradient text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-sm">
                    {{ $initials ?: 'OP' }}
                </div>
                <div class="sidebar-label min-w-0 flex-1">
                    <div class="text-xs font-semibold text-white truncate">{{ $displayName }}</div>
                    <div class="text-[11px] font-medium text-[#D9A3B1] truncate">{{ $roleLabel }}</div>
                </div>
                @if ($authUser)
                    <button type="button"
                            id="toggleFinanceMenuBtn"
                            title="Tampilkan / Sembunyikan Menu Private F&amp;P"
                            aria-label="Toggle Menu Private F&amp;P"
                            aria-expanded="{{ request()->routeIs('finance.*') ? 'true' : 'false' }}"
                            class="sidebar-label w-7 h-7 rounded-lg text-[#7E7692] dark:text-[#7E88AD] hover:text-white hover:bg-white/10 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </button>
                @endif
            </div>
        </div>
    </aside>

    <!-- Main Content Column -->
    <div class="flex-1 min-w-0 flex flex-col">
        <!-- Translucent Sticky Top Bar -->
        <header class="no-print sticky top-0 z-30 min-h-16 py-2 bg-gradient-to-r from-white/88 via-[#FAF5F9]/85 to-[#F6F1F8]/88 dark:from-[#13182E]/90 dark:via-[#161C34]/88 dark:to-[#191E38]/90 backdrop-blur-md border-b border-[#E6E0EB] dark:border-[#2C3559] px-4 sm:px-6 flex items-center justify-between gap-3 transition-colors duration-300">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="openMobileSidebar" class="lg:hidden min-h-[42px] min-w-[42px] flex items-center justify-center rounded-full border border-[#E6E0EB] dark:border-[#36416B] text-[#14101A] dark:text-[#F1F3FA] hover:bg-[#F6F4F8] dark:hover:bg-[#283154] transition-colors cursor-pointer" aria-label="Buka menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <button type="button" id="toggleSidebarCollapse" class="hidden lg:inline-flex min-h-[42px] min-w-[42px] items-center justify-center rounded-full border border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white hover:bg-[#F6F4F8] dark:hover:bg-[#283154] transition-colors cursor-pointer" title="Lipat / Lebarin Sidebar">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h16"/></svg>
                </button>
                <div class="min-w-0">
                    <h1 class="font-display text-base sm:text-lg font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA] truncate">@yield('page-title', 'Laporan Operasional')</h1>
                    @hasSection('page-subtitle')
                        <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] truncate hidden sm:block">@yield('page-subtitle')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <!-- Sleek Sun / Moon Theme Toggle -->
                <button type="button" id="themeToggleBtn"
                        class="min-h-[42px] min-w-[42px] px-3 inline-flex items-center justify-center gap-2 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white/90 dark:bg-[#212844] text-xs font-semibold text-[#1E1928] dark:text-[#F1F3FA] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] dark:hover:bg-[#283154] transition-all duration-300 cursor-pointer"
                        title="Ganti Tema Terang / Gelap" aria-label="Ganti Tema Terang atau Gelap">
                    <!-- Sun icon (shown in dark mode) -->
                    <svg id="themeIconSun" class="w-4 h-4 text-amber-300 hidden dark:block" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <!-- Moon icon (shown in light mode) -->
                    <svg id="themeIconMoon" class="w-4 h-4 text-[#6B0F1A] block dark:hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <span class="hidden md:inline text-xs" id="themeToggleLabel">Tema</span>
                </button>

                <!-- Activity Log Trigger -->
                <button type="button" id="openLogsModalBtn"
                        class="min-h-[42px] inline-flex items-center gap-2 px-3.5 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white/90 dark:bg-[#212844] text-xs font-semibold text-[#1E1928] dark:text-[#F1F3FA] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] dark:hover:bg-[#283154] transition-all duration-300 cursor-pointer">
                    <span class="w-2 h-2 rounded-full bg-[#8C1B3A] animate-pulse"></span>
                    <span class="hidden sm:inline">Log Aktivitas</span>
                    <span class="sm:hidden">Log</span>
                </button>

                <!-- User Menu Dropdown -->
                <div class="relative" id="userMenuWrapper">
                    <button type="button" id="userMenuBtn"
                            class="min-h-[42px] inline-flex items-center gap-2.5 pl-3 pr-2.5 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white/90 dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] dark:hover:bg-[#283154] transition-all duration-300 cursor-pointer">
                        <div class="text-right hidden md:block">
                            <div class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA] leading-tight">{{ $displayName }}</div>
                            <div class="text-[11px] font-medium text-[#8C1B3A] dark:text-[#E28199]">{{ $roleLabel }}</div>
                        </div>
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-full opstik-maroon-gradient text-white text-[11px] font-bold md:hidden">{{ $initials ?: 'OP' }}</span>
                        <svg class="w-4 h-4 text-[#5C546A] dark:text-[#B0B8D4]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div id="userMenuDropdown" class="hidden absolute right-0 mt-2 w-60 bg-white dark:bg-[#1B2138] border border-[#E6E0EB] dark:border-[#2F385C] rounded-2xl shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-[#E6E0EB] dark:border-[#2F385C]">
                            <div class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA] truncate">{{ $displayName }}</div>
                            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] truncate">&#64;{{ $authUser?->username }} &middot; {{ $roleLabel }}</div>
                        </div>
                        <button type="button" data-open-modal="profileModal"
                                class="w-full text-left px-4 py-2.5 text-xs font-medium text-[#1E1928] dark:text-[#F1F3FA] hover:bg-[#F6F4F8] dark:hover:bg-[#283154] flex items-center gap-2.5 cursor-pointer transition-colors">
                            <svg class="w-4 h-4 text-[#5C546A] dark:text-[#B0B8D4]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Edit Profil
                        </button>
                        <button type="button" data-open-modal="passwordModal"
                                class="w-full text-left px-4 py-2.5 text-xs font-medium text-[#1E1928] dark:text-[#F1F3FA] hover:bg-[#F6F4F8] dark:hover:bg-[#283154] flex items-center gap-2.5 cursor-pointer transition-colors">
                            <svg class="w-4 h-4 text-[#5C546A] dark:text-[#B0B8D4]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Ganti Password
                        </button>
                        <div class="my-1.5 border-t border-[#E6E0EB] dark:border-[#2F385C]"></div>
                        <form method="POST" action="{{ route('auth.logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full text-left px-4 py-2.5 text-xs font-semibold text-[#8C1B3A] dark:text-[#F08FA6] hover:bg-[#F9EFF2] dark:hover:bg-[#8C1B3A]/20 flex items-center gap-2.5 cursor-pointer transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="flex-1 p-4 sm:p-6 lg:p-7 max-w-[1440px] w-full mx-auto">
            @if (session('success'))
                <div class="no-print mb-5 rounded-2xl border border-emerald-500/30 bg-white/95 dark:bg-[#1B2138] px-4 py-3.5 flex items-start justify-between gap-3 shadow-sm">
                    <div class="flex items-start gap-3 text-sm text-[#14101A] dark:text-[#F1F3FA]">
                        <span class="mt-0.5 inline-flex w-5 h-5 rounded-lg opstik-maroon-gradient text-white items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        <span class="font-medium">{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-sm text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white cursor-pointer">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div class="no-print mb-5 rounded-2xl border border-[#B91C2E]/50 bg-[#F9EFF2] dark:bg-[#2B1525] px-4 py-3.5 flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 text-sm text-[#6B0F1A] dark:text-[#F8B4C4]">
                        <span class="mt-0.5 inline-flex w-5 h-5 rounded-lg bg-[#6B0F1A] text-white items-center justify-center shrink-0 text-xs font-bold">!</span>
                        <span class="font-medium">{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-sm text-[#6B0F1A] dark:text-[#F8B4C4] cursor-pointer">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="no-print mb-5 rounded-2xl border border-[#B91C2E]/50 bg-[#F9EFF2] dark:bg-[#2B1525] px-4 py-3.5 text-sm text-[#6B0F1A] dark:text-[#F8B4C4]">
                    <div class="font-bold mb-1">Eh, cek lagi isian kamu ya:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Clean App Footer with Legacy Credit, Version & Info Links -->
        <footer class="no-print mt-auto border-t border-[#E6E0EB] dark:border-[#2C3559] bg-white/60 dark:bg-[#151B30]/80 backdrop-blur-sm">
            <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-7 py-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4 text-xs">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                        <span class="font-display font-bold text-sm text-[#14101A] dark:text-[#F1F3FA]">Portal OpsTIK (LTO)</span>
                        <span class="text-[#C9BFD4] dark:text-[#36416B]">&bull;</span>
                        <span class="font-medium text-[#6B0F1A] dark:text-[#E28199]">Made with 💦 by gungslinger &amp; mahd!k</span>
                    </div>
                    <div class="text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">
                        &copy; 2025 Team OpsTIK - PUSDATIN<br>
                        v 2.3.12.22
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <a href="{{ route('pages.terms') }}"
                       class="px-3 py-1.5 rounded-xl border transition-colors {{ request()->routeIs('pages.terms') ? 'border-[#8C1B3A] bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 text-[#6B0F1A] dark:text-[#F8C6D3] font-semibold' : 'border-transparent text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white hover:bg-[#EFEBF4] dark:hover:bg-[#283154]' }}">
                        Syarat &amp; Ketentuan
                    </a>
                    <a href="{{ route('pages.copyright') }}"
                       class="px-3 py-1.5 rounded-xl border transition-colors {{ request()->routeIs('pages.copyright') ? 'border-[#8C1B3A] bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 text-[#6B0F1A] dark:text-[#F8C6D3] font-semibold' : 'border-transparent text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white hover:bg-[#EFEBF4] dark:hover:bg-[#283154]' }}">
                        Hak Cipta
                    </a>
                    <a href="{{ route('pages.faq') }}"
                       class="px-3 py-1.5 rounded-xl border transition-colors {{ request()->routeIs('pages.faq') ? 'border-[#8C1B3A] bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 text-[#6B0F1A] dark:text-[#F8C6D3] font-semibold' : 'border-transparent text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white hover:bg-[#EFEBF4] dark:hover:bg-[#283154]' }}">
                        FAQ
                    </a>
                </div>
            </div>
        </footer>
    </div>
</div>

<!-- Profile Modal -->
<div id="profileModal" class="no-print opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-md overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 class="font-display text-sm font-bold tracking-tight">Edit Profil Kamu</h3>
            <button type="button" data-close-modal="profileModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Username</label>
                <input type="text" name="username" value="{{ old('username', $authUser?->username) }}" class="opstik-input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nama Lengkap</label>
                <input type="text" name="full_name" value="{{ old('full_name', $authUser?->full_name) }}" class="opstik-input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Role Akses</label>
                <input type="text" value="{{ $roleLabel }}" class="opstik-input opacity-75" readonly>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="profileModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan Profil</button>
            </div>
        </form>
    </div>
</div>

<!-- Change Password Modal -->
<div id="passwordModal" class="no-print opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-md overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 class="font-display text-sm font-bold tracking-tight">Ganti Password</h3>
            <button type="button" data-close-modal="passwordModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form method="POST" action="{{ route('profile.password') }}" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Password Sekarang</label>
                <input type="password" name="current_password" class="opstik-input" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Password Baru</label>
                <input type="password" name="password" class="opstik-input" minlength="6" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Ulangi Password Baru</label>
                <input type="password" name="password_confirmation" class="opstik-input" minlength="6" required>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="passwordModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Update Password</button>
            </div>
        </form>
    </div>
</div>

<!-- Activity Log Modal -->
<div id="logsModal" class="no-print opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-2xl max-h-[82vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <div>
                <h3 class="font-display text-sm font-bold tracking-tight">Log Aktivitas</h3>
                <p class="text-[11px] text-white/75 mt-0.5">Riwayat perubahan dan aktivitas terbaru yang tercatat</p>
            </div>
            <button type="button" data-close-modal="logsModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <div id="logsModalBody" class="p-5 overflow-y-auto divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-sm">
            <div class="py-8 text-center text-xs text-[#5C546A] dark:text-[#B0B8D4]">Sebentar ya, lagi muat log aktivitas...</div>
        </div>
        <div class="px-5 py-3.5 bg-[#F6F4F8] dark:bg-[#151B30] border-t border-[#E6E0EB] dark:border-[#2C3559] flex justify-end">
            <button type="button" data-close-modal="logsModal" class="opstik-btn-outline">Tutup</button>
        </div>
    </div>
</div>

<!-- Session Expired Banner Modal -->
<div id="sessionExpiredModal" class="no-print opstik-modal z-[70]" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-sm p-6 text-center space-y-4">
        <div class="mx-auto w-12 h-12 rounded-2xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#B91C2E]/40 text-[#6B0F1A] dark:text-[#F8B4C4] flex items-center justify-center font-bold text-lg">!</div>
        <div>
            <h3 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Yah, Sesi Kamu Udah Habis</h3>
            <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-1">Batas waktu sesi login 1 jam udah lewat nih. Yuk login ulang dulu biar bisa lanjut kerja lagi.</p>
        </div>
        <a href="{{ route('auth.login') }}" class="opstik-btn-primary w-full">Login Lagi Yuk</a>
    </div>
</div>

<!-- Floating Smooth Toast -->
<div id="opstikToast" class="no-print opstik-toast bg-[#14101A] dark:bg-[#212844] text-white border border-white/10 dark:border-[#36416B]" role="status" aria-live="polite">
    <div class="flex items-center gap-3">
        <span class="w-2.5 h-2.5 rounded-full bg-[#E24B6E] shrink-0"></span>
        <span id="opstikToastText" class="text-xs font-medium leading-snug"></span>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebarRail');
    const backdrop = document.getElementById('sidebarBackdrop');
    const openMobile = document.getElementById('openMobileSidebar');
    const closeMobile = document.getElementById('closeMobileSidebar');
    const toggleCollapse = document.getElementById('toggleSidebarCollapse');

    const closeDrawer = () => {
        sidebar?.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    };
    openMobile?.addEventListener('click', () => {
        sidebar?.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
    });
    closeMobile?.addEventListener('click', closeDrawer);
    backdrop?.addEventListener('click', closeDrawer);

    if (localStorage.getItem('opstik_sidebar_collapsed') === '1') {
        sidebar?.classList.add('lg:w-[76px]');
        sidebar?.classList.remove('w-64');
        document.querySelectorAll('.sidebar-label').forEach(el => el.classList.add('lg:hidden'));
    }

    toggleCollapse?.addEventListener('click', () => {
        const collapsed = sidebar.classList.toggle('lg:w-[76px]');
        sidebar.classList.toggle('w-64', !collapsed);
        document.querySelectorAll('.sidebar-label').forEach(el => el.classList.toggle('lg:hidden', collapsed));
        localStorage.setItem('opstik_sidebar_collapsed', collapsed ? '1' : '0');
    });

    // Private F&P Discreet Sidebar Menu Toggle
    const finNavItem = document.getElementById('sidebarFinanceNavItem');
    const toggleFinBtn = document.getElementById('toggleFinanceMenuBtn');
    const finStorageKey = @json('opstik_show_fin_menu_' . ($authUser?->id ?? 'guest'));
    const isFinanceRoute = @json(request()->routeIs('finance.*'));

    const syncFinanceNavVisibility = (show) => {
        if (!finNavItem) return;
        finNavItem.classList.toggle('hidden', !show);
        if (toggleFinBtn) {
            toggleFinBtn.setAttribute('aria-expanded', show ? 'true' : 'false');
            toggleFinBtn.classList.toggle('text-[#E28199]', show);
            toggleFinBtn.classList.toggle('bg-white/10', show);
        }
    };

    if (finNavItem) {
        let savedFinPref = null;
        try {
            savedFinPref = localStorage.getItem(finStorageKey);
        } catch (_) {}
        syncFinanceNavVisibility(isFinanceRoute || savedFinPref === '1');
    }

    toggleFinBtn?.addEventListener('click', () => {
        if (!finNavItem) return;
        const nextVisible = finNavItem.classList.contains('hidden');
        syncFinanceNavVisibility(nextVisible);
        try {
            localStorage.setItem(finStorageKey, nextVisible ? '1' : '0');
        } catch (_) {}
    });

    // Dark / Light Mode Toggle
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeToggleLabel = document.getElementById('themeToggleLabel');
    function syncThemeLabel() {
        const isDark = document.documentElement.classList.contains('dark');
        if (themeToggleLabel) {
            themeToggleLabel.textContent = isDark ? 'Gelap' : 'Terang';
        }
    }
    syncThemeLabel();

    themeToggleBtn?.addEventListener('click', () => {
        const nextDark = !document.documentElement.classList.contains('dark');
        const nextTheme = nextDark ? 'dark' : 'light';
        document.documentElement.classList.toggle('dark', nextDark);
        document.documentElement.dataset.theme = nextTheme;
        try {
            localStorage.setItem('opstik_theme', nextTheme);
        } catch (e) {}
        syncThemeLabel();
        window.dispatchEvent(new CustomEvent('opstik:theme-changed', { detail: { theme: nextTheme, isDark: nextDark } }));
    });

    // User Menu Dropdown
    const userBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userMenuDropdown');
    userBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        userDropdown?.classList.toggle('hidden');
    });
    document.addEventListener('click', (e) => {
        if (!document.getElementById('userMenuWrapper')?.contains(e.target)) {
            userDropdown?.classList.add('hidden');
        }
    });

    // Smooth Animated Modal Helpers
    window.opstikModal = {
        open(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            requestAnimationFrame(() => {
                el.classList.add('is-open');
            });
            document.body.style.overflow = 'hidden';
        },
        close(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('is-open');
            if (!document.querySelector('.opstik-modal.is-open')) {
                document.body.style.overflow = '';
            }
        }
    };

    // Toast Helper
    let toastTimer = null;
    window.opstikToast = function (message) {
        const toast = document.getElementById('opstikToast');
        const text = document.getElementById('opstikToastText');
        if (!toast || !text) return;
        text.textContent = message;
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 3200);
    };

    document.querySelectorAll('[data-open-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            userDropdown?.classList.add('hidden');
            window.opstikModal.open(btn.dataset.openModal);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => window.opstikModal.close(btn.dataset.closeModal));
    });

    // Backdrop-click & Escape close for all .opstik-modal elements
    document.querySelectorAll('.opstik-modal').forEach(modal => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal && modal.id !== 'sessionExpiredModal') {
                window.opstikModal.close(modal.id);
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const openModals = Array.from(document.querySelectorAll('.opstik-modal.is-open'));
            const topModal = openModals[openModals.length - 1];
            if (topModal && topModal.id !== 'sessionExpiredModal') {
                window.opstikModal.close(topModal.id);
            }
        }
    });

    // Activity Logs Modal Fetch (no #id hashtag badge)
    const openLogsBtn = document.getElementById('openLogsModalBtn');
    const logsBody = document.getElementById('logsModalBody');
    openLogsBtn?.addEventListener('click', async () => {
        window.opstikModal.open('logsModal');
        logsBody.innerHTML = '<div class="py-8 text-center text-xs text-[#5C546A] dark:text-[#B0B8D4]">Sebentar ya, lagi muat log aktivitas...</div>';
        try {
            const res = await fetch(@json(route('logs.index', [], false)), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (res.status === 401) {
                window.opstikModal.close('logsModal');
                window.opstikModal.open('sessionExpiredModal');
                return;
            }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const payload = await res.json();
            const items = Array.isArray(payload) ? payload : (payload.logs ?? payload.data ?? []);
            if (!items.length) {
                logsBody.innerHTML = '<div class="py-8 text-center text-xs text-[#5C546A] dark:text-[#B0B8D4]">Belum ada riwayat aktivitas yang tercatat.</div>';
                return;
            }
            logsBody.innerHTML = items.map(log => {
                const dateText = log.waktu ?? log.tgl ?? log.created_at ?? '';
                const userText = log.username ?? 'system';
                const activityText = log.aktivitas ?? '';
                return `
                    <div class="py-3.5 flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg opstik-maroon-gradient text-white text-[11px] font-semibold">${escapeHtml(userText)}</span>
                            </div>
                            <p class="mt-1.5 text-xs text-[#1E1928] dark:text-[#F1F3FA] leading-relaxed">${escapeHtml(activityText)}</p>
                        </div>
                        <span class="shrink-0 text-[11px] font-medium text-[#5C546A] dark:text-[#B0B8D4] tabular-nums">${escapeHtml(dateText)}</span>
                    </div>
                `;
            }).join('');
        } catch (err) {
            logsBody.innerHTML = '<div class="py-8 text-center text-xs text-[#8C1B3A] dark:text-[#F08FA6]">Waduh, gagal muat log aktivitas nih.</div>';
        }
    });

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    // 60s Session Check Ping
    setInterval(async () => {
        try {
            const res = await fetch(@json(route('auth.session-check', [], false)), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (res.status === 401) {
                window.opstikModal.open('sessionExpiredModal');
                return;
            }
            const data = await res.json();
            if (data && data.authenticated === false) {
                window.opstikModal.open('sessionExpiredModal');
            }
        } catch (_) {}
    }, 60000);
});
</script>
@stack('scripts')
</body>
</html>
