<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — Laporan OpsTIK</title>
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
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
<div class="min-h-screen grid lg:grid-cols-12">
    <!-- Left Planetarium & Maroon Vinyl-Lounge Panel -->
    <div class="lg:col-span-7 bg-[#0E0A16] text-white relative overflow-hidden flex flex-col justify-between p-8 sm:p-12 lg:p-16 border-b lg:border-b-0 lg:border-r border-[#272136]">
        <!-- Celestial Radial & Vinyl Ring Ambiance -->
        <div class="pointer-events-none absolute -top-24 -left-24 w-96 h-96 rounded-full bg-[#8C1B3A]/30 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 right-0 w-[28rem] h-[28rem] rounded-full bg-[#420B21]/45 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[36rem] h-[36rem] rounded-full border border-white/[0.04]"></div>
        <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[26rem] h-[26rem] rounded-full border border-[#E24B6E]/10"></div>
        <div class="pointer-events-none absolute top-0 left-0 right-0 h-1.5 opstik-maroon-gradient"></div>

        <div class="relative z-10 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-white p-1.5 flex items-center justify-center border border-white/20 shadow-lg">
                <img src="{{ asset('images/opstik.png') }}" alt="Logo OpsTIK" class="w-full h-full object-contain">
            </div>
            <div>
                <div class="font-display text-xl font-bold tracking-tight">Ops<span class="text-[#E24B6E]">TIK</span></div>
                <div class="text-xs font-medium text-[#A69FB5]">Operasional Teknologi Informasi &amp; Komunikasi</div>
            </div>
        </div>

        <div class="relative z-10 my-10 lg:my-0 max-w-xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#8C1B3A]/25 border border-[#C43A5B]/45 text-[#F6D5DF] text-xs font-semibold mb-5">
                <span class="w-2 h-2 rounded-full bg-[#E24B6E]"></span>
                Command Center Pelaporan
            </div>
            <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight leading-[1.12] text-white">
                Dokumentasi Kerja Tenang, Terstruktur, dan Terkendali.
            </h1>
            <p class="mt-4 text-sm sm:text-base text-[#B8B0C8] leading-relaxed">
                Kelola laporan operasional Tim OpsTIK dan catatan kerja private Anda dalam satu ruang kerja terpadu—lengkap dengan asisten AI lokal, ekspor Word instan, analitik RHK, serta kalender agenda.
            </p>

            <div class="mt-8 grid sm:grid-cols-3 gap-3.5">
                <div class="border border-white/10 bg-white/[0.04] backdrop-blur-sm rounded-2xl p-4">
                    <div class="text-[11px] font-medium text-[#D9A3B1]">Isolasi Data</div>
                    <div class="mt-1 text-sm font-bold text-white">Mode Tim &amp; Private</div>
                </div>
                <div class="border border-white/10 bg-white/[0.04] backdrop-blur-sm rounded-2xl p-4">
                    <div class="text-[11px] font-medium text-[#D9A3B1]">AI Lokal</div>
                    <div class="mt-1 text-sm font-bold text-white">Rekomendasi Uraian</div>
                </div>
                <div class="border border-white/10 bg-white/[0.04] backdrop-blur-sm rounded-2xl p-4">
                    <div class="text-[11px] font-medium text-[#D9A3B1]">Dokumentasi</div>
                    <div class="mt-1 text-sm font-bold text-white">Upload Tanpa Batas</div>
                </div>
            </div>
        </div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3 text-xs text-[#A69FB5]">
            <span>Laporan Team OpsTIK &middot; Develop by gungslinger &amp; mahd!k</span>
            <span>&copy; 2025 Team OpsTIK - PUSDATIN &middot; v 2.1.11.5</span>
        </div>
    </div>

    <!-- Right Adaptive Light/Dark Login Panel -->
    <div class="lg:col-span-5 bg-white dark:bg-[#14111D] text-[#14101A] dark:text-[#F3EFF7] flex flex-col justify-between p-6 sm:p-12 transition-colors duration-300">
        <div class="flex justify-end">
            <button type="button" id="loginThemeToggle"
                    class="min-h-[42px] px-3.5 inline-flex items-center gap-2 rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8] dark:bg-[#1A1626] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] hover:border-[#8C1B3A] transition-all duration-300 cursor-pointer">
                <svg class="w-4 h-4 text-amber-300 hidden dark:block" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2m0 14v2m9-9h-2M5 12H3m15.364 6.364l-1.414-1.414M7.05 7.05L5.636 5.636m12.728 0l-1.414 1.414M7.05 16.95l-1.414 1.414M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <svg class="w-4 h-4 text-[#6B0F1A] block dark:hidden" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
                <span id="loginThemeLabel">Tema</span>
            </button>
        </div>

        <div class="w-full max-w-md mx-auto space-y-7 my-auto py-8">
            <div>
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Autentikasi Akun</div>
                <h2 class="font-display mt-1.5 text-2xl sm:text-3xl font-bold tracking-tight text-[#14101A] dark:text-[#F3EFF7]">Masuk ke Sistem</h2>
                <p class="mt-1 text-sm text-[#5C546A] dark:text-[#A69FB5]">Gunakan username dan password akun OpsTIK Anda.</p>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8] dark:bg-[#1A1626] px-4 py-3 text-xs font-medium text-[#14101A] dark:text-[#F3EFF7]">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2A121C] px-4 py-3 text-xs font-medium text-[#6B0F1A] dark:text-[#F8B4C4]">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2A121C] px-4 py-3 text-xs text-[#6B0F1A] dark:text-[#F8B4C4] space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('auth.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}"
                           autocomplete="username" autofocus required
                           placeholder="Masukkan username"
                           class="opstik-input">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password"
                               autocomplete="current-password" required
                               placeholder="••••••••"
                               class="opstik-input pr-16">
                        <button type="button" id="toggleLoginPassword"
                                class="absolute inset-y-0 right-2 my-auto h-8 px-2.5 rounded-lg text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] hover:text-[#14101A] dark:hover:text-white cursor-pointer">
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2.5 text-xs text-[#5C546A] dark:text-[#A69FB5] cursor-pointer select-none min-h-[42px]">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                               class="rounded border-[#DDD5E4] dark:border-[#2E2740] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                        <span>Ingat sesi saya</span>
                    </label>
                </div>

                <button type="submit" class="opstik-btn-primary w-full py-3 text-sm">
                    Masuk ke Workspace
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </form>

            <div class="pt-5 border-t border-[#E6E0EB] dark:border-[#272136] text-xs text-[#5C546A] dark:text-[#A69FB5] leading-relaxed">
                Akses terbatas untuk personel OpsTIK terdaftar. Semua aktivitas perubahan laporan dan ekspor dokumen tercatat di log sistem.
            </div>
        </div>

        <div class="text-center text-[11px] text-[#5C546A] dark:text-[#A69FB5] lg:hidden">
            &copy; 2025 Team OpsTIK - PUSDATIN &middot; v 2.1.11.5
        </div>
    </div>
</div>

<script>
document.getElementById('toggleLoginPassword')?.addEventListener('click', function () {
    const input = document.getElementById('password');
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    this.textContent = isPassword ? 'Tutup' : 'Lihat';
});

const loginThemeBtn = document.getElementById('loginThemeToggle');
const loginThemeLabel = document.getElementById('loginThemeLabel');
function syncLoginThemeLabel() {
    if (loginThemeLabel) {
        loginThemeLabel.textContent = document.documentElement.classList.contains('dark') ? 'Mode Gelap' : 'Mode Terang';
    }
}
syncLoginThemeLabel();
loginThemeBtn?.addEventListener('click', () => {
    const nextDark = !document.documentElement.classList.contains('dark');
    const nextTheme = nextDark ? 'dark' : 'light';
    document.documentElement.classList.toggle('dark', nextDark);
    document.documentElement.dataset.theme = nextTheme;
    try { localStorage.setItem('opstik_theme', nextTheme); } catch (e) {}
    syncLoginThemeLabel();
});
</script>
</body>
</html>
