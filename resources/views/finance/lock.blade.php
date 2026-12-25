@extends('layouts.app')

@section('title', 'Private F&P — Kunci Keamanan')
@section('page-title', 'Private F&P')

@section('content')
@php
    $hasPinFlag = (bool) ($hasPin ?? false);
    $cooldownSeconds = max(0, (int) ($lockedSecondsRemaining ?? 0));
    $rateMessage = $rateLimitError ?? null;
    $pinError = $errors->first('pin');
@endphp

<div class="min-h-[68vh] flex items-center justify-center py-4">
    <div class="w-full max-w-md opstik-card overflow-hidden">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-[#E6E0EB] dark:border-[#2F385C] flex items-center gap-3.5 bg-[#F6F4F8]/70 dark:bg-[#171C31]">
            <div class="w-11 h-11 rounded-xl opstik-maroon-gradient text-white flex items-center justify-center shrink-0 shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="font-display text-lg font-bold text-[#14101A] dark:text-[#F1F3FA] leading-snug">
                    {{ $hasPinFlag ? 'Masukkan 6-Digit PIN Private F&P' : 'Buat PIN Keamanan Private F&P (6 Digit Angka)' }}
                </h2>
                <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">
                    {{ $hasPinFlag ? 'Brankas keuangan & portofolio terisolasi khusus akun kamu.' : 'Atur PIN 6 digit pertama kali buat ngunci catatan keuangan pribadi kamu.' }}
                </p>
            </div>
        </div>

        <div class="p-6 space-y-5">
            @if (session('status'))
                <div class="rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#F6F4F8] dark:bg-[#212844] px-3.5 py-2.5 text-xs font-medium text-[#1E1928] dark:text-[#F1F3FA]">
                    {{ session('status') }}
                </div>
            @endif

            @if ($rateMessage || $cooldownSeconds > 0)
                <div id="pinCooldownBanner"
                     data-cooldown="{{ $cooldownSeconds }}"
                     class="rounded-xl border border-rose-500/40 bg-rose-50 dark:bg-rose-950/35 px-4 py-3 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                    <div class="font-bold">Percobaan PIN Lagi Kena Cooldown</div>
                    <p class="leading-relaxed">
                        {{ $rateMessage ?: 'Terlalu banyak percobaan PIN salah. Tunggu sebentar sebelum mencoba lagi ya.' }}
                    </p>
                    @if ($cooldownSeconds > 0)
                        <div class="font-semibold tabular-nums">
                            Bisa coba lagi dalam: <span id="pinCooldownTimer">{{ gmdate('i:s', $cooldownSeconds) }}</span>
                        </div>
                    @endif
                </div>
            @endif

            @if (!$hasPinFlag)
                <!-- First-Time 6-Digit PIN Setup -->
                <form method="POST" action="{{ route('finance.pin.setup') }}" class="space-y-4" id="finPinSetupForm">
                    @csrf

                    <div>
                        <label for="setupPinInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                            PIN Baru (6 Digit Angka) <span class="text-rose-600">*</span>
                        </label>
                        <input id="setupPinInput"
                               type="password"
                               name="pin"
                               inputmode="numeric"
                               maxlength="6"
                               pattern="[0-9]{6}"
                               autocomplete="new-password"
                               placeholder="&bull;&bull;&bull;&bull;&bull;&bull;"
                               required
                               autofocus
                               class="opstik-input text-center text-lg font-bold tracking-[0.45em] tabular-nums">
                        @if ($pinError)
                            <p class="mt-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $pinError }}</p>
                        @endif
                    </div>

                    <div>
                        <label for="setupPinConfirmInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                            Ulangi 6-Digit PIN <span class="text-rose-600">*</span>
                        </label>
                        <input id="setupPinConfirmInput"
                               type="password"
                               name="pin_confirmation"
                               inputmode="numeric"
                               maxlength="6"
                               pattern="[0-9]{6}"
                               autocomplete="new-password"
                               placeholder="&bull;&bull;&bull;&bull;&bull;&bull;"
                               required
                               class="opstik-input text-center text-lg font-bold tracking-[0.45em] tabular-nums">
                    </div>

                    <button type="submit" class="opstik-btn-primary w-full">
                        Simpan PIN &amp; Buka Brankas
                    </button>
                </form>
            @else
                <!-- 6-Digit PIN Verification Gate -->
                <form method="POST" action="{{ route('finance.pin.verify') }}" class="space-y-4" id="finPinVerifyForm">
                    @csrf

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="finPinInput" class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                                PIN Keamanan (6 Digit)
                            </label>
                            <button type="button" id="togglePinVisibilityBtn" class="text-[11px] font-semibold text-[#8C1B3A] dark:text-[#F08FA6] hover:underline cursor-pointer">
                                Lihat PIN
                            </button>
                        </div>

                        <!-- 6-Dot Visual Indicator -->
                        <div class="grid grid-cols-6 gap-2 mb-3" aria-hidden="true" id="finPinDots">
                            @for ($i = 0; $i < 6; $i++)
                                <div class="fin-pin-dot h-11 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#F6F4F8] dark:bg-[#212844] flex items-center justify-center transition-colors">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#C9BFD4] dark:bg-[#495584] transition-all"></span>
                                </div>
                            @endfor
                        </div>

                        <input id="finPinInput"
                               type="password"
                               name="pin"
                               inputmode="numeric"
                               maxlength="6"
                               pattern="[0-9]{6}"
                               autocomplete="one-time-code"
                               placeholder="Ketik 6 digit PIN..."
                               required
                               autofocus
                               {{ $cooldownSeconds > 0 ? 'disabled' : '' }}
                               class="opstik-input text-center text-lg font-bold tracking-[0.45em] tabular-nums">

                        @if ($pinError && !$rateMessage)
                            <p class="mt-1.5 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $pinError }}</p>
                        @endif
                    </div>

                    <!-- Quick Tactile Keypad (Desktop & Mobile) -->
                    <div class="grid grid-cols-3 gap-2 pt-1" role="group" aria-label="Keypad Angka PIN">
                        @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                            <button type="button"
                                    data-pin-digit="{{ $digit }}"
                                    {{ $cooldownSeconds > 0 ? 'disabled' : '' }}
                                    class="fin-keypad-btn h-11 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] hover:bg-[#F6F4F8] dark:hover:bg-[#283154] text-sm font-bold text-[#14101A] dark:text-[#F1F3FA] tabular-nums transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                {{ $digit }}
                            </button>
                        @endforeach
                        <button type="button"
                                id="finKeypadClear"
                                {{ $cooldownSeconds > 0 ? 'disabled' : '' }}
                                class="h-11 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#F6F4F8] dark:bg-[#171C31] hover:bg-[#EFEBF4] dark:hover:bg-[#283154] text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            Hapus
                        </button>
                        <button type="button"
                                data-pin-digit="0"
                                {{ $cooldownSeconds > 0 ? 'disabled' : '' }}
                                class="fin-keypad-btn h-11 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] hover:bg-[#F6F4F8] dark:hover:bg-[#283154] text-sm font-bold text-[#14101A] dark:text-[#F1F3FA] tabular-nums transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            0
                        </button>
                        <button type="button"
                                id="finKeypadBack"
                                {{ $cooldownSeconds > 0 ? 'disabled' : '' }}
                                aria-label="Hapus satu digit"
                                class="h-11 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#F6F4F8] dark:bg-[#171C31] hover:bg-[#EFEBF4] dark:hover:bg-[#283154] text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] flex items-center justify-center transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2M3 12l6.414-6.414A2 2 0 0110.828 5H21a1 1 0 011 1v12a1 1 0 01-1 1H10.828a2 2 0 01-1.414-.586L3 12z"/>
                            </svg>
                        </button>
                    </div>

                    <button type="submit"
                            id="finPinSubmitBtn"
                            {{ $cooldownSeconds > 0 ? 'disabled' : '' }}
                            class="opstik-btn-primary w-full">
                        Buka Brankas Private F&amp;P
                    </button>
                </form>
            @endif

            <!-- Security Auto-Lock Info -->
            <div class="pt-3 border-t border-[#E6E0EB] dark:border-[#2F385C] flex items-start gap-2.5 text-[11px] text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">
                <svg class="w-4 h-4 text-[#8C1B3A] dark:text-[#E28199] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    Proteksi auto-lock aktif: brankas otomatis terkunci lagi setelah <strong>15 menit</strong> tidak ada aktivitas, dan dibatasi maksimal 5 percobaan salah sebelum cooldown 10 menit.
                </span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Sanitize numeric PIN inputs
    const numericIds = ['setupPinInput', 'setupPinConfirmInput', 'finPinInput'];
    numericIds.forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', () => {
            const cleaned = el.value.replace(/\D/g, '').slice(0, 6);
            if (el.value !== cleaned) {
                el.value = cleaned;
            }
            if (id === 'finPinInput') {
                syncDots();
            }
        });
    });

    // Verify Gate Interactive Keypad & Dots
    const pinInput = document.getElementById('finPinInput');
    const dotNodes = Array.from(document.querySelectorAll('#finPinDots .fin-pin-dot'));
    const toggleVisBtn = document.getElementById('togglePinVisibilityBtn');
    const submitBtn = document.getElementById('finPinSubmitBtn');

    function syncDots() {
        if (!pinInput || !dotNodes.length) return;
        const len = pinInput.value.length;
        dotNodes.forEach((node, idx) => {
            const filled = idx < len;
            node.classList.toggle('border-[#8C1B3A]', filled);
            node.classList.toggle('dark:border-[#C43A5B]', filled);
            const dot = node.querySelector('span');
            if (dot) {
                dot.classList.toggle('bg-[#8C1B3A]', filled);
                dot.classList.toggle('dark:bg-[#E28199]', filled);
                dot.classList.toggle('scale-110', filled);
                dot.classList.toggle('bg-[#C9BFD4]', !filled);
                dot.classList.toggle('dark:bg-[#495584]', !filled);
            }
        });
    }

    syncDots();

    document.querySelectorAll('.fin-keypad-btn[data-pin-digit]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!pinInput || pinInput.disabled) return;
            if (pinInput.value.length >= 6) return;
            pinInput.value = (pinInput.value + btn.dataset.pinDigit).slice(0, 6);
            syncDots();
            pinInput.focus();
        });
    });

    document.getElementById('finKeypadBack')?.addEventListener('click', () => {
        if (!pinInput || pinInput.disabled) return;
        pinInput.value = pinInput.value.slice(0, -1);
        syncDots();
        pinInput.focus();
    });

    document.getElementById('finKeypadClear')?.addEventListener('click', () => {
        if (!pinInput || pinInput.disabled) return;
        pinInput.value = '';
        syncDots();
        pinInput.focus();
    });

    toggleVisBtn?.addEventListener('click', () => {
        if (!pinInput) return;
        const isPassword = pinInput.type === 'password';
        pinInput.type = isPassword ? 'text' : 'password';
        toggleVisBtn.textContent = isPassword ? 'Sembunyikan' : 'Lihat PIN';
    });

    // Live Cooldown Countdown
    const cooldownBanner = document.getElementById('pinCooldownBanner');
    const cooldownTimer = document.getElementById('pinCooldownTimer');
    if (cooldownBanner && cooldownTimer) {
        let remaining = Number(cooldownBanner.dataset.cooldown || 0);
        if (remaining > 0) {
            const interval = setInterval(() => {
                remaining -= 1;
                if (remaining <= 0) {
                    clearInterval(interval);
                    cooldownBanner.classList.add('hidden');
                    if (pinInput) {
                        pinInput.disabled = false;
                        pinInput.focus();
                    }
                    if (submitBtn) submitBtn.disabled = false;
                    document.querySelectorAll('.fin-keypad-btn, #finKeypadClear, #finKeypadBack').forEach((b) => {
                        b.disabled = false;
                    });
                    return;
                }
                const m = String(Math.floor(remaining / 60)).padStart(2, '0');
                const s = String(remaining % 60).padStart(2, '0');
                cooldownTimer.textContent = `${m}:${s}`;
            }, 1000);
        }
    }
});
</script>
@endpush
