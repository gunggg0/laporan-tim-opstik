<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — Portal OpsTIK</title>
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
    <div class="lg:col-span-7 bg-[#0E0A16] dark:bg-[#13182E] text-white relative overflow-hidden flex flex-col justify-between p-8 sm:p-12 lg:p-16 border-b lg:border-b-0 lg:border-r border-[#272136] dark:border-[#2C3559]">
        <!-- Celestial Radial & Vinyl Ring Ambiance -->
        <div class="pointer-events-none absolute -top-24 -left-24 w-96 h-96 rounded-full bg-[#8C1B3A]/30 blur-3xl"></div>
        <div class="pointer-events-none absolute bottom-0 right-0 w-[28rem] h-[28rem] rounded-full bg-[#4B5CA8]/25 dark:bg-[#4B5CA8]/30 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[36rem] h-[36rem] rounded-full border border-white/[0.05]"></div>
        <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[26rem] h-[26rem] rounded-full border border-[#E24B6E]/12"></div>
        <div class="pointer-events-none absolute top-0 left-0 right-0 h-1.5 opstik-maroon-gradient"></div>

        <div class="relative z-10 flex items-center gap-4">
            <div class="w-12 h-12 rounded-full bg-white p-1.5 flex items-center justify-center border border-white/20 shadow-lg overflow-hidden">
                <img src="{{ asset('images/opstik.png') }}" alt="Logo OpsTIK" class="w-full h-full object-contain rounded-full">
            </div>
            <div>
                <div class="font-display text-xl font-bold tracking-tight">Portal Ops<span class="text-[#E24B6E]">TIK</span></div>
            </div>
        </div>

        <div class="relative z-10 my-10 lg:my-0 max-w-xl">
            <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight leading-[1.12] text-white">
                Catat &amp; Pantau Kerja Harian Lebih Rapi, Nggak Pake Ribet
            </h1>
            <p class="mt-4 text-sm sm:text-base text-[#B8B0C8] dark:text-[#B0B8D4] leading-relaxed">
                Kelola laporan Tim Opstik dan catatan kerja Private kamu di satu tempat aja—udah lengkap sama bantuan AI lokal, ekspor Word instan, pantauan RHK, plus Kalender agenda lho
            </p>

            <div class="mt-8 grid sm:grid-cols-3 gap-3.5">
                <div class="border border-white/10 bg-white/[0.05] backdrop-blur-sm rounded-2xl p-4">
                    <div class="text-[11px] font-medium text-[#D9A3B1]">Privasi Aman</div>
                    <div class="mt-1 text-sm font-bold text-white">Mode Tim &amp; Private</div>
                </div>
                <div class="border border-white/10 bg-white/[0.05] backdrop-blur-sm rounded-2xl p-4">
                    <div class="text-[11px] font-medium text-[#D9A3B1]">AI Lokal</div>
                    <div class="mt-1 text-sm font-bold text-white">Bantu Susun Uraian</div>
                </div>
                <div class="border border-white/10 bg-white/[0.05] backdrop-blur-sm rounded-2xl p-4">
                    <div class="text-[11px] font-medium text-[#D9A3B1]">Dokumentasi</div>
                    <div class="mt-1 text-sm font-bold text-white">Upload Tanpa Batas</div>
                </div>
            </div>
        </div>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-3 text-xs text-[#A69FB5] dark:text-[#B0B8D4]">
            <span>Laporan Team OpsTIK &middot; Made with 💦 by gungslinger &amp; mahd!k</span>
            <span>&copy; 2025 Team OpsTIK - PUSDATIN &middot; v 2.3.12.22</span>
        </div>
    </div>

    <!-- Right Adaptive Light/Dark Login Panel -->
    <div class="lg:col-span-5 bg-white dark:bg-[#171C31] text-[#14101A] dark:text-[#F1F3FA] flex flex-col justify-between p-6 sm:p-12 transition-colors duration-300">
        <div class="flex justify-end">
            <button type="button" id="loginThemeToggle"
                    class="min-h-[42px] px-3.5 inline-flex items-center gap-2 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#F6F4F8] dark:bg-[#212844] text-xs font-semibold text-[#1E1928] dark:text-[#F1F3FA] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] dark:hover:bg-[#283154] transition-all duration-300 cursor-pointer">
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
                <h2 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA]">Masuk ke Portal OpsTIK</h2>
                <p class="mt-1 text-sm text-[#5C546A] dark:text-[#B0B8D4]">Masukin username sama password akun OpsTIK kamu ya</p>
            </div>

            @if (session('status'))
                <div class="rounded-xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8] dark:bg-[#212844] px-4 py-3 text-xs font-medium text-[#14101A] dark:text-[#F1F3FA]">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2B1525] px-4 py-3 text-xs font-medium text-[#6B0F1A] dark:text-[#F8B4C4]">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2B1525] px-4 py-3 text-xs text-[#6B0F1A] dark:text-[#F8B4C4] space-y-1">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('auth.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="username" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}"
                           autocomplete="username" autofocus required
                           placeholder="Ketik username kamu di sini"
                           class="opstik-input">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Password</label>
                    <div class="relative">
                        <input id="password" type="password" name="password"
                               autocomplete="current-password" required
                               placeholder="••••••••"
                               class="opstik-input pr-16">
                        <button type="button" id="toggleLoginPassword"
                                class="absolute inset-y-0 right-2 my-auto h-8 px-2.5 rounded-lg text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white cursor-pointer">
                            Lihat
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2.5 text-xs text-[#5C546A] dark:text-[#B0B8D4] cursor-pointer select-none min-h-[42px]">
                        <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}
                               class="rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                        <span>Ingat sesi aku</span>
                    </label>
                </div>

                <button type="submit" class="opstik-btn-primary w-full py-3 text-sm">
                    Yuk, Masuk
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </form>

            <div class="pt-5 border-t border-[#E6E0EB] dark:border-[#2F385C] text-xs text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">
                Khusus buat personel OpsTIK yang udah terdaftar ya. Semua editan laporan dan ekspor dokumen bakal ke-record di log sistem
            </div>
        </div>

        <div class="text-center text-[11px] text-[#5C546A] dark:text-[#B0B8D4] lg:hidden">
            Made with 💦 by gungslinger &amp; mahd!k<br>
            &copy; 2025 Team OpsTIK - PUSDATIN &middot; v 2.3.12.07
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
