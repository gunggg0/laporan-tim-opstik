@extends('layouts.app')

@section('title', 'Private F&P — Keuangan & Portofolio')
@section('page-title', 'Private F&P')

@section('content')
@php
    $authUser = auth()->user();
    $kpis = $kpis ?? [];
    $charts = $charts ?? ['asset_allocation' => ['labels' => [], 'values' => [], 'items' => []], 'net_worth_growth' => ['labels' => [], 'values' => []]];
    $monthlyRecap = $monthlyRecap ?? [];
    $annualRecap = $annualRecap ?? [];
    $dailyInsight = $dailyInsight ?? ['title' => 'Pantau Arus Kas', 'message' => 'Catat pemasukan dan pengeluaran rutin biar gambaran kondisi keuangan makin jelas.', 'tone' => 'slate'];
    $filters = $filters ?? ['recap_month' => now()->month, 'recap_year' => now()->year, 'tx_type' => '', 'tx_account_id' => ''];
    $bulanOptions = $bulanOptions ?? [];
    $tahunOptions = $tahunOptions ?? [now()->year];
    $usdIdrRate = (float) ($usdIdrRate ?? 16000);
    $assetValuations = $assetValuations ?? [];

    $fmtIdr = static function (float|int|null $value, bool $withSign = false): string {
        $num = (float) ($value ?? 0);
        $prefix = $num < 0 ? '-' : ($withSign && $num > 0 ? '+' : '');
        return $prefix . 'Rp ' . number_format(abs($num), 0, ',', '.');
    };

    $fmtMoney = static function (float|int|null $value, ?string $currency = 'IDR'): string {
        $num = (float) ($value ?? 0);
        $cur = strtoupper((string) ($currency ?: 'IDR'));
        $prefix = $num < 0 ? '-' : '';
        if ($cur === 'USD') {
            return $prefix . '$' . number_format(abs($num), 2, '.', ',');
        }
        return $prefix . 'Rp ' . number_format(abs($num), 0, ',', '.');
    };

    $fmtQty = static function (float|int|null $value): string {
        $num = (float) ($value ?? 0);
        $formatted = number_format($num, 8, ',', '.');
        return rtrim(rtrim($formatted, '0'), ',') ?: '0';
    };

    $accountTypeLabels = [
        'bank' => 'Bank',
        'ewallet' => 'E-Wallet',
        'cash' => 'Cash / Tunai',
        'rdn' => 'RDN Saham',
        'exchange' => 'Exchange Crypto',
    ];

    $assetTypeLabels = [
        'crypto' => 'Crypto',
        'stock' => 'Saham',
        'gold' => 'Emas',
        'property' => 'Properti',
        'other' => 'Lainnya',
    ];

    $chatMessages = $chatMessages ?? collect();

    $txTypeLabels = [
        'income' => 'Pemasukan',
        'expense' => 'Pengeluaran',
        'transfer' => 'Transfer Akun',
        'debt_payment' => 'Bayar Utang',
        'asset_buy' => 'Akun -> Aset',
        'asset_sell' => 'Aset -> Akun',
    ];

    $requestedTab = (string) request()->query('tab', '');
    $validTabs = ['transactions', 'accounts', 'assets', 'liabilities', 'recap', 'advisor'];
    if (in_array($requestedTab, $validTabs, true)) {
        $initialTab = $requestedTab;
    } elseif (request()->has('recap_month') || request()->has('recap_year')) {
        $initialTab = 'recap';
    } else {
        $initialTab = 'transactions';
    }

    $netWorthVal = (float) ($kpis['net_worth'] ?? 0);
    $liquidVal = (float) ($kpis['total_liquid'] ?? 0);
    $portfolioVal = (float) ($kpis['total_portfolio_value'] ?? 0);
    $liabilitiesVal = (float) ($kpis['total_liabilities'] ?? 0);
    $monthIncomeVal = (float) ($kpis['month_income'] ?? 0);
    $monthExpenseVal = (float) ($kpis['month_expense'] ?? 0);
    $monthCashflowVal = (float) ($kpis['month_net_cashflow'] ?? 0);
    $savingsRateVal = (float) ($kpis['savings_rate'] ?? 0);
    $runwayMonthsVal = (float) ($kpis['emergency_runway_months'] ?? 0);
    $avgMonthlyExpenseVal = (float) ($kpis['avg_monthly_expense'] ?? 0);

    $insightTone = $dailyInsight['tone'] ?? 'slate';
    $insightClasses = match ($insightTone) {
        'emerald' => 'border-emerald-500/35 bg-emerald-500/[0.06] dark:bg-emerald-500/[0.08] text-emerald-900 dark:text-emerald-100',
        'amber' => 'border-amber-500/35 bg-amber-500/[0.06] dark:bg-amber-500/[0.08] text-amber-950 dark:text-amber-100',
        default => 'border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/80 dark:bg-[#1B2138] text-[#14101A] dark:text-[#F1F3FA]',
    };
@endphp

<div class="space-y-5" id="financeCommandCenter" data-user-id="{{ $authUser?->id ?? 'guest' }}" data-active-tab="{{ $initialTab }}">
    <!-- Header Action Bar -->
    <div class="opstik-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#F6F4F8] dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-xs font-medium text-[#5C546A] dark:text-[#B0B8D4] tabular-nums">
                <span>Kurs USD/IDR:</span>
                <strong class="text-[#14101A] dark:text-[#F1F3FA]">{{ $fmtIdr($usdIdrRate) }}</strong>
            </div>

            <button type="button"
                    data-open-modal="finSettingsModal"
                    class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] text-xs font-semibold text-[#1E1928] dark:text-[#F1F3FA] transition-colors cursor-pointer">
                <svg class="w-3.5 h-3.5 text-[#5C546A] dark:text-[#B0B8D4]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Target Budget:</span>
                <span class="tabular-nums font-bold" data-fin-value="{{ $fmtIdr($setting?->monthly_budget_target ?? 0) }}">{{ $fmtIdr($setting?->monthly_budget_target ?? 0) }}</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Privacy Mode Toggle -->
            <button type="button"
                    id="finPrivacyToggle"
                    aria-pressed="false"
                    class="opstik-btn-outline">
                <svg id="finPrivacyEyeOpen" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
                <svg id="finPrivacyEyeClosed" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                </svg>
                <span id="finPrivacyLabel">Privacy Mode</span>
            </button>

            <!-- Tanya AI Keuangan -->
            <button type="button"
                    id="btnJumpToAdvisor"
                    class="opstik-btn-outline">
                <svg class="w-4 h-4 text-[#8C1B3A] dark:text-[#E28199]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
                Tanya AI Keuangan
            </button>

            <!-- Quick Add Transaction -->
            <button type="button"
                    data-open-modal="quickTxModal"
                    class="opstik-btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Quick Add Transaksi
            </button>

            <!-- Sync Prices -->
            <form method="POST" action="{{ route('finance.sync-prices') }}" class="inline">
                @csrf
                <button type="submit" class="opstik-btn-outline">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    Sync Prices
                </button>
            </form>

            <!-- Lock Now -->
            <form method="POST" action="{{ route('finance.lock-now') }}" class="inline">
                @csrf
                <button type="submit" class="opstik-btn-obsidian">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    Lock Now
                </button>
            </form>
        </div>
    </div>

    <!-- Command Center KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
        <div class="opstik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Net Worth</div>
            <div class="font-display text-xl sm:text-2xl font-bold tracking-tight tabular-nums {{ $netWorthVal >= 0 ? 'text-[#14101A] dark:text-[#F1F3FA]' : 'text-rose-700 dark:text-rose-300' }}"
                 data-fin-value="{{ $fmtIdr($netWorthVal) }}">
                {{ $fmtIdr($netWorthVal) }}
            </div>
            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] tabular-nums flex items-center justify-between gap-2">
                <span>Portofolio <strong class="text-[#14101A] dark:text-[#F1F3FA]" data-fin-value="{{ $fmtIdr($portfolioVal) }}">{{ $fmtIdr($portfolioVal) }}</strong></span>
                <span>Utang <strong class="text-rose-700 dark:text-rose-300" data-fin-value="{{ $fmtIdr($liabilitiesVal) }}">{{ $fmtIdr($liabilitiesVal) }}</strong></span>
            </div>
        </div>

        <div class="opstik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Total Aset Likuid</div>
            <div class="font-display text-xl sm:text-2xl font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA] tabular-nums"
                 data-fin-value="{{ $fmtIdr($liquidVal) }}">
                {{ $fmtIdr($liquidVal) }}
            </div>
            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] tabular-nums">
                Dari {{ $accounts->count() }} akun &amp; sumber dana
            </div>
        </div>

        <div class="opstik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Cashflow Bulan Ini</div>
            <div class="font-display text-xl sm:text-2xl font-bold tracking-tight tabular-nums {{ $monthCashflowVal >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}"
                 data-fin-value="{{ $fmtIdr($monthCashflowVal, true) }}">
                {{ $fmtIdr($monthCashflowVal, true) }}
            </div>
            <div class="text-[11px] tabular-nums flex items-center justify-between gap-2">
                <span class="text-emerald-700 dark:text-emerald-300 font-medium" data-fin-value="In {{ $fmtIdr($monthIncomeVal) }}">In {{ $fmtIdr($monthIncomeVal) }}</span>
                <span class="text-rose-700 dark:text-rose-300 font-medium" data-fin-value="Out {{ $fmtIdr($monthExpenseVal) }}">Out {{ $fmtIdr($monthExpenseVal) }}</span>
            </div>
        </div>

        <div class="opstik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Savings Rate</div>
            <div class="font-display text-xl sm:text-2xl font-bold tracking-tight tabular-nums {{ $savingsRateVal >= 20 ? 'text-emerald-700 dark:text-emerald-300' : ($savingsRateVal < 0 ? 'text-rose-700 dark:text-rose-300' : 'text-[#14101A] dark:text-[#F1F3FA]') }}">
                {{ number_format($savingsRateVal, 1, ',', '.') }}%
            </div>
            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">
                Porsi tabungan bulan berjalan (tanpa transfer)
            </div>
        </div>

        <div class="opstik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Emergency Fund Runway</div>
            <div class="font-display text-xl sm:text-2xl font-bold tracking-tight tabular-nums {{ $runwayMonthsVal >= 6 ? 'text-emerald-700 dark:text-emerald-300' : ($runwayMonthsVal > 0 && $runwayMonthsVal < 3 ? 'text-rose-700 dark:text-rose-300' : 'text-[#14101A] dark:text-[#F1F3FA]') }}">
                {{ number_format($runwayMonthsVal, 1, ',', '.') }} bln
            </div>
            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] tabular-nums">
                Rata-rata keluar <span data-fin-value="{{ $fmtIdr($avgMonthlyExpenseVal) }}">{{ $fmtIdr($avgMonthlyExpenseVal) }}</span>/bln
            </div>
        </div>
    </div>

    <!-- Daily Financial Insight -->
    <div class="rounded-2xl border px-4 py-3.5 flex items-start gap-3 {{ $insightClasses }}">
        <div class="w-8 h-8 rounded-xl bg-white/80 dark:bg-[#212844] border border-black/5 dark:border-white/10 flex items-center justify-center shrink-0 mt-0.5">
            <svg class="w-4 h-4 text-[#8C1B3A] dark:text-[#E28199]" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
            </svg>
        </div>
        <div class="min-w-0">
            <div class="text-xs font-bold">{{ $dailyInsight['title'] ?? 'Insight Keuangan Harian' }}</div>
            <p class="text-xs opacity-90 mt-0.5 leading-relaxed">{{ $dailyInsight['message'] ?? '' }}</p>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Asset Allocation Donut -->
        <div class="lg:col-span-5 opstik-card p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Alokasi Aset</h2>
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4] tabular-nums" data-fin-value="Total {{ $fmtIdr($kpis['total_assets_value'] ?? 0) }}">
                    Total {{ $fmtIdr($kpis['total_assets_value'] ?? 0) }}
                </span>
            </div>
            <div class="h-56 relative">
                <canvas id="finAllocationChart"></canvas>
            </div>
            <div class="space-y-1.5 pt-2 border-t border-[#E6E0EB] dark:border-[#2F385C]">
                @foreach (($charts['asset_allocation']['items'] ?? []) as $alloc)
                    <div class="flex items-center justify-between text-xs gap-2">
                        <span class="text-[#5C546A] dark:text-[#B0B8D4]">{{ $alloc['label'] }}</span>
                        <div class="flex items-center gap-2.5 tabular-nums">
                            <span class="font-semibold text-[#14101A] dark:text-[#F1F3FA]" data-fin-value="{{ $fmtIdr($alloc['value']) }}">
                                {{ $fmtIdr($alloc['value']) }}
                            </span>
                            <span class="w-12 text-right text-[#5C546A] dark:text-[#B0B8D4]">
                                {{ number_format((float) ($alloc['percentage'] ?? 0), 1, ',', '.') }}%
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Net Worth Growth Line Chart -->
        <div class="lg:col-span-7 opstik-card p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Pertumbuhan Net Worth</h2>
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Snapshot historis &amp; posisi saat ini</span>
            </div>
            <div class="h-72 relative">
                <canvas id="finNetWorthChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Section Tabs Navigation -->
    <div class="opstik-card p-3 sm:p-4">
        <div class="flex flex-wrap gap-1.5 p-1.5 rounded-2xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]" role="tablist" aria-label="Menu Private F&P">
            @php
                $tabs = [
                    'transactions' => ['label' => 'Transaksi & Quick-Add', 'count' => $transactions->count()],
                    'accounts' => ['label' => 'Akun & Sumber Dana', 'count' => $accounts->count()],
                    'assets' => ['label' => 'Portofolio Aset', 'count' => $assets->count()],
                    'liabilities' => ['label' => 'Utang / Kewajiban', 'count' => $liabilities->count()],
                    'recap' => ['label' => 'Rekap Bulanan & Tahunan', 'count' => null],
                    'advisor' => ['label' => 'Konsultan AI', 'count' => null],
                ];
            @endphp
            @foreach ($tabs as $tabKey => $tabMeta)
                @php $isActiveTab = $initialTab === $tabKey; @endphp
                <button type="button"
                        role="tab"
                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                        data-fin-tab="{{ $tabKey }}"
                        class="fin-tab-btn min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all duration-200 cursor-pointer {{ $isActiveTab ? 'opstik-maroon-gradient text-white shadow-sm' : 'text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white' }}">
                    <span>{{ $tabMeta['label'] }}</span>
                    @if ($tabMeta['count'] !== null)
                        <span class="fin-tab-badge text-[11px] px-2 py-0.5 rounded-lg tabular-nums {{ $isActiveTab ? 'bg-white/20 text-white' : 'bg-white dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4]' }}">
                            {{ $tabMeta['count'] }}
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    <!-- TAB 1: Transactions & Quick-Add -->
    <section data-fin-panel="transactions" role="tabpanel" class="fin-tab-panel space-y-4 {{ $initialTab === 'transactions' ? '' : 'hidden' }}">
        <div class="opstik-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3">
            <form method="GET" action="{{ route('finance.index') }}" class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                <input type="hidden" name="tab" value="transactions">
                <input type="hidden" name="recap_month" value="{{ $filters['recap_month'] }}">
                <input type="hidden" name="recap_year" value="{{ $filters['recap_year'] }}">

                <div>
                    <label for="filterTxType" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tipe Transaksi</label>
                    <select id="filterTxType" name="tx_type" class="opstik-input">
                        <option value="">Semua Tipe</option>
                        @foreach ($txTypeLabels as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" {{ ($filters['tx_type'] ?? '') === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filterTxAccount" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Akun</label>
                    <select id="filterTxAccount" name="tx_account_id" class="opstik-input">
                        <option value="">Semua Akun</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ (string)($filters['tx_account_id'] ?? '') === (string)$acc->id ? 'selected' : '' }}>
                                {{ $acc->name }} ({{ $acc->currency }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="opstik-btn-obsidian flex-1 sm:flex-initial">Terapkan</button>
                    @if (($filters['tx_type'] ?? '') !== '' || ($filters['tx_account_id'] ?? '') !== '')
                        <a href="{{ route('finance.index', ['tab' => 'transactions', 'recap_month' => $filters['recap_month'], 'recap_year' => $filters['recap_year']]) }}" class="opstik-btn-outline">Reset</a>
                    @endif
                </div>
            </form>

            <button type="button" data-open-modal="quickTxModal" class="opstik-btn-primary shrink-0">
                + Catat Transaksi
            </button>
        </div>

        <div class="opstik-card overflow-hidden">
            @if ($transactions->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Belum ada transaksi yang tercatat nih</div>
                    <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] max-w-md mx-auto">
                        @if ($accounts->isEmpty())
                            Buat minimal 1 akun di tab <strong>Akun &amp; Sumber Dana</strong> dulu, baru catat transaksi pertama kamu.
                        @else
                            Klik tombol Quick Add Transaksi di atas buat catat pemasukan, pengeluaran, atau transfer antar akun.
                        @endif
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#14101A] dark:bg-[#151A2E] text-white text-xs font-semibold">
                                <th class="py-3 px-4 whitespace-nowrap">Tanggal</th>
                                <th class="py-3 px-3">Tipe</th>
                                <th class="py-3 px-3">Kategori &amp; Catatan</th>
                                <th class="py-3 px-3">Akun</th>
                                <th class="py-3 px-3 text-right whitespace-nowrap">Nominal</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs">
                            @foreach ($transactions as $tx)
                                @php
                                    $txCurrency = $tx->account?->currency ?? 'IDR';
                                    $txBadgeClass = match ($tx->type) {
                                        'income', 'asset_sell' => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 dark:text-emerald-300',
                                        'expense' => 'bg-rose-500/10 border-rose-500/30 text-rose-700 dark:text-rose-300',
                                        'debt_payment' => 'bg-violet-500/10 border-violet-500/30 text-violet-700 dark:text-violet-300',
                                        'asset_buy' => 'bg-sky-500/10 border-sky-500/30 text-sky-700 dark:text-sky-300',
                                        default => 'bg-amber-500/10 border-amber-500/30 text-amber-800 dark:text-amber-300',
                                    };
                                    $txAmountClass = match ($tx->type) {
                                        'income', 'asset_sell' => 'text-emerald-700 dark:text-emerald-300',
                                        'expense', 'debt_payment', 'asset_buy' => 'text-rose-700 dark:text-rose-300',
                                        default => 'text-[#5C546A] dark:text-[#B0B8D4]',
                                    };
                                    $txAmountPrefix = match ($tx->type) {
                                        'income', 'asset_sell' => '+',
                                        'expense', 'debt_payment', 'asset_buy' => '-',
                                        default => '',
                                    };
                                    $txFormatted = $txAmountPrefix . $fmtMoney($tx->amount, $txCurrency);
                                @endphp
                                <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#252D4B]/70 transition-colors">
                                    <td class="py-3 px-4 whitespace-nowrap tabular-nums text-[#5C546A] dark:text-[#B0B8D4]">
                                        {{ $tx->transaction_date?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-xl border text-[11px] font-semibold {{ $txBadgeClass }}">
                                            {{ $txTypeLabels[$tx->type] ?? ucfirst($tx->type) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <div class="font-semibold text-[#14101A] dark:text-[#F1F3FA]">{{ $tx->category }}</div>
                                        @if ($tx->notes)
                                            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] mt-0.5 line-clamp-1">{{ $tx->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap text-[#1E1928] dark:text-[#F1F3FA]">
                                        @if ($tx->type === 'transfer')
                                            <span>{{ $tx->account?->name ?? '-' }}</span>
                                            @if ($tx->toAccount)
                                                <span class="text-[#5C546A] dark:text-[#B0B8D4]">&rarr;</span>
                                                <span>{{ $tx->toAccount->name }}</span>
                                            @endif
                                        @elseif ($tx->type === 'debt_payment')
                                            <span>{{ $tx->account?->name ?? '-' }}</span>
                                            <span class="text-[#5C546A] dark:text-[#B0B8D4]">&rarr;</span>
                                            @php
                                                $txDebtAllocs = is_array($tx->debt_allocations) ? $tx->debt_allocations : [];
                                            @endphp
                                            @if (count($txDebtAllocs) > 1)
                                                <span class="font-semibold text-violet-700 dark:text-violet-300">
                                                    {{ count($txDebtAllocs) }} Utang:
                                                    {{ collect($txDebtAllocs)->map(fn ($item) => ($item['name'] ?? 'Utang') . ' (' . $fmtIdr($item['applied_idr'] ?? 0) . ')')->implode(', ') }}
                                                </span>
                                            @else
                                                <span class="font-semibold text-violet-700 dark:text-violet-300">Utang: {{ $txDebtAllocs[0]['name'] ?? $tx->liability?->name ?? 'Kewajiban' }}</span>
                                            @endif
                                        @elseif ($tx->type === 'asset_buy')
                                            <span>{{ $tx->account?->name ?? '-' }}</span>
                                            <span class="text-[#5C546A] dark:text-[#B0B8D4]">&rarr;</span>
                                            <span class="font-semibold text-sky-700 dark:text-sky-300">
                                                {{ $tx->asset?->name ?? 'Aset' }}
                                                @if ($tx->asset_quantity)
                                                    (+{{ $fmtQty($tx->asset_quantity) }} {{ $tx->asset?->symbol ?? 'unit' }})
                                                @endif
                                            </span>
                                        @elseif ($tx->type === 'asset_sell')
                                            <span class="font-semibold text-emerald-700 dark:text-emerald-300">
                                                {{ $tx->asset?->name ?? 'Aset' }}
                                                @if ($tx->asset_quantity)
                                                    (-{{ $fmtQty($tx->asset_quantity) }} {{ $tx->asset?->symbol ?? 'unit' }})
                                                @endif
                                            </span>
                                            <span class="text-[#5C546A] dark:text-[#B0B8D4]">&rarr;</span>
                                            <span>{{ $tx->account?->name ?? '-' }}</span>
                                        @else
                                            <span>{{ $tx->account?->name ?? '-' }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap font-bold tabular-nums {{ $txAmountClass }}" data-fin-value="{{ $txFormatted }}">
                                        {{ $txFormatted }}
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <form method="POST" action="{{ route('finance.transactions.destroy', $tx) }}" class="inline" onsubmit="return confirm('Hapus transaksi ini dan kembalikan saldo akun, unit aset, atau sisa utang?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/35 bg-rose-500/10 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <!-- TAB 2: Accounts & Funding Sources -->
    <section data-fin-panel="accounts" role="tabpanel" class="fin-tab-panel space-y-4 {{ $initialTab === 'accounts' ? '' : 'hidden' }}">
        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Akun &amp; Sumber Dana</h2>
                <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">Saldo otomatis ter-update saat kamu mencatat transaksi masuk, keluar, atau transfer.</p>
            </div>
            <button type="button" id="btnOpenCreateAccount" class="opstik-btn-primary">
                + Tambah Akun
            </button>
        </div>

        <div class="opstik-card overflow-hidden">
            @if ($accounts->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Belum ada akun keuangan</div>
                    <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Tambah rekening bank, e-wallet, cash, RDN saham, atau akun exchange kamu.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#14101A] dark:bg-[#151A2E] text-white text-xs font-semibold">
                                <th class="py-3 px-4">Nama Akun</th>
                                <th class="py-3 px-3">Tipe</th>
                                <th class="py-3 px-3">Mata Uang</th>
                                <th class="py-3 px-3 text-right">Saldo Saat Ini</th>
                                <th class="py-3 px-3">Catatan</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs">
                            @foreach ($accounts as $acc)
                                @php
                                    $accPayload = [
                                        'id' => $acc->id,
                                        'name' => $acc->name,
                                        'type' => $acc->type,
                                        'currency' => $acc->currency,
                                        'current_balance' => $acc->current_balance,
                                        'institution' => $acc->institution ?? '',
                                        'notes' => $acc->notes ?? '',
                                        'update_url' => route('finance.accounts.update', $acc, false),
                                    ];
                                    $accBalanceText = $fmtMoney($acc->current_balance, $acc->currency);
                                @endphp
                                <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#252D4B]/70 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-[#14101A] dark:text-[#F1F3FA]">{{ $acc->name }}</div>
                                        @if ($acc->institution)
                                            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">{{ $acc->institution }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-xl bg-[#F6F4F8] dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[11px] font-semibold text-[#14101A] dark:text-[#F1F3FA]">
                                            {{ $accountTypeLabels[$acc->type] ?? ucfirst($acc->type) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 font-semibold tabular-nums text-[#5C546A] dark:text-[#B0B8D4]">{{ $acc->currency }}</td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums {{ $acc->current_balance >= 0 ? 'text-[#14101A] dark:text-[#F1F3FA]' : 'text-rose-700 dark:text-rose-300' }}" data-fin-value="{{ $accBalanceText }}">
                                        {{ $accBalanceText }}
                                    </td>
                                    <td class="py-3 px-3 text-[#5C546A] dark:text-[#B0B8D4] max-w-[220px] truncate">{{ $acc->notes ?: '-' }}</td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    data-edit-account='@json($accPayload)'
                                                    class="px-2.5 py-1 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] text-[11px] font-semibold text-[#14101A] dark:text-[#F1F3FA] transition-colors cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('finance.accounts.destroy', $acc) }}" class="inline" onsubmit="return confirm('Hapus akun ini? Semua transaksi di akun ini juga ikut terhapus.');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="return_tab" value="accounts">
                                                <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/35 bg-rose-500/10 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <!-- TAB 3: Investment Portfolio Assets -->
    <section data-fin-panel="assets" role="tabpanel" class="fin-tab-panel space-y-4 {{ $initialTab === 'assets' ? '' : 'hidden' }}">
        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Portofolio Aset</h2>
                <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5 tabular-nums">
                    Total nilai portofolio: <strong class="text-[#14101A] dark:text-[#F1F3FA]" data-fin-value="{{ $fmtIdr($portfolioVal) }}">{{ $fmtIdr($portfolioVal) }}</strong>
                </p>
            </div>
            <button type="button" id="btnOpenCreateAsset" class="opstik-btn-primary">
                + Tambah Aset
            </button>
        </div>

        <div class="opstik-card overflow-hidden">
            @if ($assets->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Portofolio aset masih kosong</div>
                    <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Catat kepemilikan Crypto, Saham, Emas, Properti, atau aset lainnya untuk pantau P&amp;L secara real-time.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#14101A] dark:bg-[#151A2E] text-white text-xs font-semibold">
                                <th class="py-3 px-4">Aset</th>
                                <th class="py-3 px-3 text-right">Quantity</th>
                                <th class="py-3 px-3 text-right">Avg Buy</th>
                                <th class="py-3 px-3 text-right">Harga Sekarang</th>
                                <th class="py-3 px-3 text-right">Total Value (IDR)</th>
                                <th class="py-3 px-3 text-right">Unrealized P&amp;L</th>
                                <th class="py-3 px-3 text-center">Auto Price</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs">
                            @foreach ($assets as $asset)
                                @php
                                    $val = $assetValuations[$asset->id] ?? $asset->getAttribute('valuation') ?? [
                                        'total_value_idr' => 0,
                                        'unrealized_pnl_idr' => 0,
                                        'unrealized_pnl_pct' => 0,
                                    ];
                                    $pnlIdr = (float) ($val['unrealized_pnl_idr'] ?? 0);
                                    $pnlPct = (float) ($val['unrealized_pnl_pct'] ?? 0);
                                    $pnlClass = $pnlIdr >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300';
                                    $assetPayload = [
                                        'id' => $asset->id,
                                        'account_id' => $asset->account_id ?? '',
                                        'type' => $asset->type,
                                        'name' => $asset->name,
                                        'symbol' => $asset->symbol ?? '',
                                        'coingecko_id' => $asset->coingecko_id ?? '',
                                        'quantity' => $asset->quantity,
                                        'avg_buy_price' => $asset->avg_buy_price,
                                        'current_price' => $asset->current_price,
                                        'currency' => $asset->currency ?? 'IDR',
                                        'is_auto_price' => (bool) $asset->is_auto_price,
                                        'update_url' => route('finance.assets.update', $asset, false),
                                    ];
                                @endphp
                                <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#252D4B]/70 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-[#14101A] dark:text-[#F1F3FA]">{{ $asset->name }}</span>
                                            @if ($asset->symbol)
                                                <span class="px-1.5 py-0.5 rounded-lg bg-[#F6F4F8] dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[10px] font-bold uppercase tabular-nums text-[#5C546A] dark:text-[#B0B8D4]">
                                                    {{ $asset->symbol }}
                                                </span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">
                                            {{ $assetTypeLabels[$asset->type] ?? ucfirst($asset->type) }}
                                            @if ($asset->account)
                                                &bull; {{ $asset->account->name }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-3 text-right font-semibold tabular-nums text-[#14101A] dark:text-[#F1F3FA]">
                                        {{ $fmtQty($asset->quantity) }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums text-[#5C546A] dark:text-[#B0B8D4]" data-fin-value="{{ $fmtMoney($asset->avg_buy_price, $asset->currency) }}">
                                        {{ $fmtMoney($asset->avg_buy_price, $asset->currency) }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums font-medium text-[#14101A] dark:text-[#F1F3FA]">
                                        <div data-fin-value="{{ $fmtMoney($asset->current_price, $asset->currency) }}">{{ $fmtMoney($asset->current_price, $asset->currency) }}</div>
                                        @if ($asset->last_synced_at)
                                            <div class="text-[10px] text-[#5C546A] dark:text-[#B0B8D4]">Sync {{ $asset->last_synced_at->timezone(config('app.timezone'))->format('d/m H:i') }} WIB</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-[#14101A] dark:text-[#F1F3FA]" data-fin-value="{{ $fmtIdr($val['total_value_idr'] ?? 0) }}">
                                        {{ $fmtIdr($val['total_value_idr'] ?? 0) }}
                                    </td>
                                    <td class="py-3 px-3 text-right whitespace-nowrap font-bold tabular-nums {{ $pnlClass }}">
                                        <div data-fin-value="{{ $fmtIdr($pnlIdr, true) }}">{{ $fmtIdr($pnlIdr, true) }}</div>
                                        <div class="text-[11px]">{{ $pnlPct > 0 ? '+' : '' }}{{ number_format($pnlPct, 2, ',', '.') }}%</div>
                                    </td>
                                    <td class="py-3 px-3 text-center whitespace-nowrap">
                                        <form method="POST" action="{{ route('finance.assets.update', $asset) }}" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="return_tab" value="assets">
                                            <input type="hidden" name="account_id" value="{{ $asset->account_id }}">
                                            <input type="hidden" name="type" value="{{ $asset->type }}">
                                            <input type="hidden" name="name" value="{{ $asset->name }}">
                                            <input type="hidden" name="symbol" value="{{ $asset->symbol }}">
                                            <input type="hidden" name="coingecko_id" value="{{ $asset->coingecko_id }}">
                                            <input type="hidden" name="quantity" value="{{ $asset->quantity }}">
                                            <input type="hidden" name="avg_buy_price" value="{{ $asset->avg_buy_price }}">
                                            <input type="hidden" name="current_price" value="{{ $asset->current_price }}">
                                            <input type="hidden" name="currency" value="{{ $asset->currency }}">
                                            <input type="hidden" name="is_auto_price" value="{{ $asset->is_auto_price ? '0' : '1' }}">
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-xl border text-[11px] font-semibold transition-colors cursor-pointer {{ $asset->is_auto_price ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 dark:text-emerald-300' : 'bg-[#F6F4F8] dark:bg-[#212844] border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4]' }}">
                                                {{ $asset->is_auto_price ? 'Auto ON' : 'Manual' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    data-edit-asset='@json($assetPayload)'
                                                    class="px-2.5 py-1 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] text-[11px] font-semibold text-[#14101A] dark:text-[#F1F3FA] transition-colors cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('finance.assets.destroy', $asset) }}" class="inline" onsubmit="return confirm('Hapus aset ini dari portofolio?');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="return_tab" value="assets">
                                                <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/35 bg-rose-500/10 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <!-- TAB 4: Liabilities / Debt -->
    <section data-fin-panel="liabilities" role="tabpanel" class="fin-tab-panel space-y-4 {{ $initialTab === 'liabilities' ? '' : 'hidden' }}">
        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Utang / Kewajiban</h2>
                <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5 tabular-nums">
                    Total sisa kewajiban: <strong class="text-rose-700 dark:text-rose-300" data-fin-value="{{ $fmtIdr($liabilitiesVal) }}">{{ $fmtIdr($liabilitiesVal) }}</strong>
                </p>
            </div>
            <button type="button" id="btnOpenCreateLiability" class="opstik-btn-primary">
                + Tambah Kewajiban
            </button>
        </div>

        <div class="opstik-card overflow-hidden">
            @if ($liabilities->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Nggak ada utang atau kewajiban tercatat</div>
                    <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Bagus nih! Kalau ada cicilan KPR, kendaraan, atau pinjaman yang perlu dipantau, catat di sini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#14101A] dark:bg-[#151A2E] text-white text-xs font-semibold">
                                <th class="py-3 px-4">Kewajiban</th>
                                <th class="py-3 px-3 text-right">Total Awal</th>
                                <th class="py-3 px-3 text-right">Sisa Utang</th>
                                <th class="py-3 px-3 text-right">Cicilan / Bln</th>
                                <th class="py-3 px-3 whitespace-nowrap">Jatuh Tempo</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs">
                            @foreach ($liabilities as $lib)
                                @php
                                    $paidPct = $lib->total_amount > 0
                                        ? max(0, min(100, round((($lib->total_amount - $lib->remaining_amount) / $lib->total_amount) * 100, 1)))
                                        : 0;
                                    $libPayload = [
                                        'id' => $lib->id,
                                        'name' => $lib->name,
                                        'lender' => $lib->lender ?? '',
                                        'total_amount' => $lib->total_amount,
                                        'remaining_amount' => $lib->remaining_amount,
                                        'monthly_installment' => $lib->monthly_installment ?? '',
                                        'due_date' => $lib->due_date?->format('Y-m-d') ?? '',
                                        'notes' => $lib->notes ?? '',
                                        'update_url' => route('finance.liabilities.update', $lib, false),
                                    ];
                                @endphp
                                <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#252D4B]/70 transition-colors">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-[#14101A] dark:text-[#F1F3FA]">{{ $lib->name }}</div>
                                        @if ($lib->lender)
                                            <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">{{ $lib->lender }}</div>
                                        @endif
                                        <div class="mt-1.5 w-36 h-1.5 rounded-full bg-[#EFEBF4] dark:bg-[#252D4B] overflow-hidden">
                                            <div class="h-full rounded-full bg-emerald-600 dark:bg-emerald-400" style="width: {{ $paidPct }}%"></div>
                                        </div>
                                        <div class="text-[10px] text-[#5C546A] dark:text-[#B0B8D4] mt-0.5 tabular-nums">Lunas {{ $paidPct }}%</div>
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums text-[#5C546A] dark:text-[#B0B8D4]" data-fin-value="{{ $fmtIdr($lib->total_amount) }}">
                                        {{ $fmtIdr($lib->total_amount) }}
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-rose-700 dark:text-rose-300" data-fin-value="{{ $fmtIdr($lib->remaining_amount) }}">
                                        {{ $fmtIdr($lib->remaining_amount) }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums text-[#14101A] dark:text-[#F1F3FA]" data-fin-value="{{ $lib->monthly_installment !== null ? $fmtIdr($lib->monthly_installment) : '-' }}">
                                        {{ $lib->monthly_installment !== null ? $fmtIdr($lib->monthly_installment) : '-' }}
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap tabular-nums text-[#5C546A] dark:text-[#B0B8D4]">
                                        {{ $lib->due_date?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    data-edit-liability='@json($libPayload)'
                                                    class="px-2.5 py-1 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] text-[11px] font-semibold text-[#14101A] dark:text-[#F1F3FA] transition-colors cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('finance.liabilities.destroy', $lib) }}" class="inline" onsubmit="return confirm('Hapus catatan kewajiban ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="return_tab" value="liabilities">
                                                <button type="submit" class="px-2.5 py-1 rounded-xl border border-rose-500/35 bg-rose-500/10 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white text-[11px] font-semibold transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <!-- TAB 5: Monthly & Annual Recap -->
    <section data-fin-panel="recap" role="tabpanel" class="fin-tab-panel space-y-5 {{ $initialTab === 'recap' ? '' : 'hidden' }}">
        <!-- Filter Month & Year -->
        <div class="opstik-card p-4 sm:p-5 flex flex-col md:flex-row md:items-end md:justify-between gap-3">
            <form method="GET" action="{{ route('finance.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" value="recap">
                <input type="hidden" name="tx_type" value="{{ $filters['tx_type'] }}">
                <input type="hidden" name="tx_account_id" value="{{ $filters['tx_account_id'] }}">

                <div>
                    <label for="recapMonthSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Bulan Rekap</label>
                    <select id="recapMonthSelect" name="recap_month" class="opstik-input min-w-[140px]">
                        @foreach ($bulanOptions as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ (int)$filters['recap_month'] === (int)$mNum ? 'selected' : '' }}>{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="recapYearSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tahun</label>
                    <select id="recapYearSelect" name="recap_year" class="opstik-input min-w-[110px]">
                        @foreach ($tahunOptions as $yr)
                            <option value="{{ $yr }}" {{ (int)$filters['recap_year'] === (int)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="opstik-btn-obsidian">Lihat Rekap</button>
            </form>

            <form method="POST" action="{{ route('finance.snapshots.store') }}">
                @csrf
                <input type="hidden" name="return_tab" value="recap">
                <button type="submit" class="opstik-btn-primary">
                    Simpan Snapshot Bulan Ini
                </button>
            </form>
        </div>

        <!-- Monthly Recap Card -->
        <div class="opstik-card p-5 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3.5">
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">
                    Rekap Bulanan &mdash; {{ $monthlyRecap['month_name'] ?? '' }} {{ $monthlyRecap['year'] ?? $filters['recap_year'] }}
                </h2>
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Perbandingan vs bulan sebelumnya</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Pemasukan</div>
                    <div class="font-display text-lg font-bold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums" data-fin-value="{{ $fmtIdr($monthlyRecap['income'] ?? 0) }}">
                        {{ $fmtIdr($monthlyRecap['income'] ?? 0) }}
                    </div>
                    @php $incDelta = (float) ($monthlyRecap['income_delta_pct'] ?? 0); @endphp
                    <div class="text-[11px] mt-1 tabular-nums {{ $incDelta >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                        {{ $incDelta > 0 ? '+' : '' }}{{ number_format($incDelta, 1, ',', '.') }}% vs bulan lalu
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Pengeluaran</div>
                    <div class="font-display text-lg font-bold text-rose-700 dark:text-rose-300 mt-1 tabular-nums" data-fin-value="{{ $fmtIdr($monthlyRecap['expense'] ?? 0) }}">
                        {{ $fmtIdr($monthlyRecap['expense'] ?? 0) }}
                    </div>
                    @php $expDelta = (float) ($monthlyRecap['expense_delta_pct'] ?? 0); @endphp
                    <div class="text-[11px] mt-1 tabular-nums {{ $expDelta <= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                        {{ $expDelta > 0 ? '+' : '' }}{{ number_format($expDelta, 1, ',', '.') }}% vs bulan lalu
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Net Savings</div>
                    @php $mNet = (float) ($monthlyRecap['net_savings'] ?? 0); @endphp
                    <div class="font-display text-lg font-bold mt-1 tabular-nums {{ $mNet >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}" data-fin-value="{{ $fmtIdr($mNet, true) }}">
                        {{ $fmtIdr($mNet, true) }}
                    </div>
                    <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] mt-1 tabular-nums">
                        Savings rate {{ number_format((float) ($monthlyRecap['savings_rate'] ?? 0), 1, ',', '.') }}%
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Pemakaian Budget</div>
                    @php
                        $budgetTarget = (float) ($monthlyRecap['budget_target'] ?? 0);
                        $budgetPct = (float) ($monthlyRecap['budget_used_pct'] ?? 0);
                    @endphp
                    <div class="font-display text-lg font-bold mt-1 tabular-nums {{ $budgetTarget > 0 && $budgetPct > 100 ? 'text-rose-700 dark:text-rose-300' : 'text-[#14101A] dark:text-[#F1F3FA]' }}">
                        {{ $budgetTarget > 0 ? number_format($budgetPct, 1, ',', '.') . '%' : 'Belum diset' }}
                    </div>
                    @if ($budgetTarget > 0)
                        <div class="mt-1.5 h-1.5 rounded-full bg-[#E6E0EB] dark:bg-[#2F385C] overflow-hidden">
                            <div class="h-full rounded-full {{ $budgetPct > 100 ? 'bg-rose-600' : 'bg-[#8C1B3A]' }}" style="width: {{ min(100, $budgetPct) }}%"></div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Expense Breakdown by Category -->
            <div class="space-y-3">
                <h3 class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">Pengeluaran per Kategori</h3>
                @php $expenseCats = $monthlyRecap['expense_by_category'] ?? []; @endphp
                @if (empty($expenseCats))
                    <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Belum ada pengeluaran tercatat di bulan ini.</p>
                @else
                    <div class="space-y-2.5">
                        @foreach ($expenseCats as $catRow)
                            @php $pct = (float) ($catRow['percentage'] ?? 0); @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between text-xs gap-2">
                                    <span class="font-semibold text-[#14101A] dark:text-[#F1F3FA]">{{ $catRow['category'] }}</span>
                                    <div class="flex items-center gap-2.5 tabular-nums">
                                        <span class="font-bold text-rose-700 dark:text-rose-300" data-fin-value="{{ $fmtIdr($catRow['amount']) }}">
                                            {{ $fmtIdr($catRow['amount']) }}
                                        </span>
                                        <span class="w-12 text-right text-[#5C546A] dark:text-[#B0B8D4]">{{ number_format($pct, 1, ',', '.') }}%</span>
                                    </div>
                                </div>
                                <div class="h-2 rounded-full bg-[#EFEBF4] dark:bg-[#252D4B] overflow-hidden">
                                    <div class="h-full rounded-full bg-[#8C1B3A] dark:bg-[#C43A5B]" style="width: {{ min(100, $pct) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Annual Recap Card -->
        <div class="opstik-card p-5 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3.5">
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">
                    Rekap Tahunan {{ $annualRecap['year'] ?? $filters['recap_year'] }}
                </h2>
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Januari &ndash; Desember</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Pemasukan Setahun</div>
                    <div class="font-display text-lg font-bold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums" data-fin-value="{{ $fmtIdr($annualRecap['total_income'] ?? 0) }}">
                        {{ $fmtIdr($annualRecap['total_income'] ?? 0) }}
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Pengeluaran Setahun</div>
                    <div class="font-display text-lg font-bold text-rose-700 dark:text-rose-300 mt-1 tabular-nums" data-fin-value="{{ $fmtIdr($annualRecap['total_expense'] ?? 0) }}">
                        {{ $fmtIdr($annualRecap['total_expense'] ?? 0) }}
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Total Tabungan Setahun</div>
                    @php $annSav = (float) ($annualRecap['total_savings'] ?? 0); @endphp
                    <div class="font-display text-lg font-bold mt-1 tabular-nums {{ $annSav >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}" data-fin-value="{{ $fmtIdr($annSav, true) }}">
                        {{ $fmtIdr($annSav, true) }}
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]">
                    <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Pertumbuhan Net Worth Jan&rarr;Des</div>
                    @php
                        $nwGrowthAmt = (float) ($annualRecap['net_worth_growth_amount'] ?? 0);
                        $nwGrowthPct = (float) ($annualRecap['net_worth_growth_pct'] ?? 0);
                    @endphp
                    <div class="font-display text-lg font-bold mt-1 tabular-nums {{ $nwGrowthAmt >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}" data-fin-value="{{ $fmtIdr($nwGrowthAmt, true) }}">
                        {{ $fmtIdr($nwGrowthAmt, true) }}
                    </div>
                    <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] mt-0.5 tabular-nums">
                        {{ $nwGrowthPct > 0 ? '+' : '' }}{{ number_format($nwGrowthPct, 1, ',', '.') }}% sepanjang tahun
                    </div>
                </div>
            </div>

            <!-- 12-Month Income vs Expense Bar Chart -->
            <div class="h-72 relative">
                <canvas id="finAnnualBarChart"></canvas>
            </div>

            <!-- Best & Worst Performing Assets -->
            @php
                $bestAsset = $annualRecap['best_asset'] ?? null;
                $worstAsset = $annualRecap['worst_asset'] ?? null;
            @endphp
            @if ($bestAsset || $worstAsset)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 pt-2 border-t border-[#E6E0EB] dark:border-[#2F385C]">
                    @if ($bestAsset)
                        <div class="p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/[0.06] dark:bg-emerald-500/[0.08] flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Performa Aset Terbaik</div>
                                <div class="text-sm font-bold text-[#14101A] dark:text-[#F1F3FA] mt-0.5">{{ $bestAsset['name'] }}</div>
                            </div>
                            <div class="text-right tabular-nums">
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-300">
                                    {{ $bestAsset['unrealized_pnl_pct'] > 0 ? '+' : '' }}{{ number_format((float) $bestAsset['unrealized_pnl_pct'], 2, ',', '.') }}%
                                </div>
                                <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]" data-fin-value="{{ $fmtIdr($bestAsset['unrealized_pnl_idr'], true) }}">
                                    {{ $fmtIdr($bestAsset['unrealized_pnl_idr'], true) }}
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($worstAsset)
                        <div class="p-3.5 rounded-xl border border-rose-500/30 bg-rose-500/[0.06] dark:bg-rose-500/[0.08] flex items-center justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-semibold text-rose-700 dark:text-rose-300">Performa Aset Terlemah</div>
                                <div class="text-sm font-bold text-[#14101A] dark:text-[#F1F3FA] mt-0.5">{{ $worstAsset['name'] }}</div>
                            </div>
                            <div class="text-right tabular-nums">
                                <div class="text-sm font-bold {{ $worstAsset['unrealized_pnl_pct'] >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">
                                    {{ $worstAsset['unrealized_pnl_pct'] > 0 ? '+' : '' }}{{ number_format((float) $worstAsset['unrealized_pnl_pct'], 2, ',', '.') }}%
                                </div>
                                <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]" data-fin-value="{{ $fmtIdr($worstAsset['unrealized_pnl_idr'], true) }}">
                                    {{ $fmtIdr($worstAsset['unrealized_pnl_idr'], true) }}
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <!-- TAB 6: Konsultan AI Keuangan (Local AI) -->
    <section data-fin-panel="advisor" role="tabpanel" class="fin-tab-panel space-y-4 {{ $initialTab === 'advisor' ? '' : 'hidden' }}">
        <div class="opstik-card overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-full opstik-maroon-gradient text-white text-lg shadow-sm" aria-hidden="true">&#10024;</span>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Konsultan AI Keuangan</h2>
                            <span class="px-2.5 py-0.5 rounded-xl bg-[#F6F4F8] dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[11px] font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                                Local AI &bull; Privat
                            </span>
                        </div>
                        <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">Teman ngobrol bebas seputar keputusan keuangan sehari-hari, keluarga, rencana beli aset, utang, sampai review portofolio.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('finance.chat.clear') }}" onsubmit="return confirm('Bersihkan seluruh riwayat chat dengan Konsultan AI?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="return_tab" value="advisor">
                    <button type="submit" class="opstik-btn-outline text-xs">
                        Bersihkan Chat
                    </button>
                </form>
            </div>

            <!-- Quick Starter Prompts -->
            <div class="px-4 sm:px-5 py-3 bg-[#F6F4F8]/70 dark:bg-[#171C31]/70 border-b border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap gap-2">
                @foreach ([
                    'Mending KPR rumah dulu atau ngontrak sambil kumpulin DP?',
                    'Tips atur uang sebagai generasi sandwich biar nggak kewalahan',
                    'Target nabung 20 juta dalam 10 bulan perlu sisihin berapa?',
                    'Mending lunasin utang dulu atau nabung & investasi?',
                    'Gimana kondisi keuanganku di catatan Private F&P sekarang?',
                ] as $promptText)
                    <button type="button"
                            data-ai-starter="{{ $promptText }}"
                            class="px-3 py-1.5 rounded-xl bg-white dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] text-xs font-medium text-[#1E1928] dark:text-[#F1F3FA] transition-colors cursor-pointer">
                        {{ $promptText }}
                    </button>
                @endforeach
            </div>

            <!-- Messages Stream -->
            <div id="finChatMessages" class="p-4 sm:p-5 space-y-3.5 max-h-[440px] overflow-y-auto bg-[#FAF8FC]/60 dark:bg-[#14182B]/40">
                @if ($chatMessages->isEmpty())
                    <div id="finChatEmpty" class="rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] p-4 text-xs leading-relaxed text-[#1E1928] dark:text-[#F1F3FA] max-w-2xl">
                        <div class="font-bold text-[#8C1B3A] dark:text-[#E28199] mb-1">Halo! Aku teman diskusi keuangan kamu &#10024;</div>
                        <p class="text-[#5C546A] dark:text-[#B0B8D4]">
                            Ngobrol santai soal apa aja seputar uang dan hidup—mulai dari dilema beli rumah/kendaraan, ngatur uang bareng pasangan atau keluarga, simulasi target tabungan, sampai ngecek catatan Private F&amp;P kamu kalau lagi butuh.
                        </p>
                    </div>
                @else
                    @foreach ($chatMessages as $msg)
                        @php $isUserMsg = $msg->role === 'user'; @endphp
                        <div class="flex {{ $isUserMsg ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] sm:max-w-[75%] rounded-2xl px-4 py-3 text-xs leading-relaxed {{ $isUserMsg ? 'opstik-maroon-gradient text-white shadow-sm' : 'bg-white dark:bg-[#1E243D] border border-[#E6E0EB] dark:border-[#2F385C] text-[#14101A] dark:text-[#F1F3FA]' }}">
                                <div class="whitespace-pre-line">{{ $msg->content }}</div>
                                <div class="mt-1.5 text-[10px] {{ $isUserMsg ? 'text-white/75 text-right' : 'text-[#5C546A] dark:text-[#B0B8D4]' }}">
                                    @if (!$isUserMsg)
                                        {{ $msg->source === 'ollama' ? 'Ollama Local AI' : 'Local Advisor' }} &bull;
                                    @endif
                                    {{ $msg->created_at?->timezone(config('app.timezone'))->format('H:i') }} WIB
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>

            <!-- Composer -->
            <form id="finChatForm" class="p-4 sm:p-5 border-t border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1B2138] space-y-2">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input id="finChatInput"
                           type="text"
                           name="message"
                           maxlength="1000"
                           autocomplete="off"
                           placeholder="Tulis pertanyaan atau curhatan keuangan kamu di sini..."
                           class="opstik-input flex-1 text-sm"
                           required>
                    <button type="submit" id="finChatSendBtn" class="opstik-btn-primary shrink-0">
                        Kirim Pesan
                    </button>
                </div>
                <div id="finChatStatus" class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] hidden"></div>
            </form>
        </div>
    </section>
</div>

<!-- MODAL 1: Quick Add Transaction (3-Second Flow) -->
<div id="quickTxModal" class="no-print opstik-modal" role="dialog" aria-modal="true" aria-labelledby="quickTxModalTitle">
    <div class="opstik-modal-panel max-w-lg overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 id="quickTxModalTitle" class="font-display text-sm font-bold tracking-tight">Quick Add Transaksi</h3>
            <button type="button" data-close-modal="quickTxModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form id="quickTxForm" method="POST" action="{{ route('finance.transactions.store') }}" class="p-5 space-y-4">
            @csrf

            <!-- Type Selector -->
            <div>
                <span class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tipe Transaksi</span>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach ([
                        'expense' => 'Pengeluaran',
                        'income' => 'Pemasukan',
                        'transfer' => 'Transfer Akun',
                        'debt_payment' => 'Bayar Utang',
                        'asset_buy' => 'Akun -> Aset',
                        'asset_sell' => 'Aset -> Akun',
                    ] as $tVal => $tText)
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="{{ $tVal }}" class="sr-only peer" {{ $tVal === 'expense' ? 'checked' : '' }}>
                            <div class="py-2 px-2.5 rounded-xl border border-[#DDD5E4] dark:border-[#36416B] text-center text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] peer-checked:border-[#8C1B3A] peer-checked:bg-[#F9EFF2] dark:peer-checked:bg-[#8C1B3A]/25 peer-checked:text-[#6B0F1A] dark:peer-checked:text-[#F8C6D3] transition-colors">
                                {{ $tText }}
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="txAmountInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nominal <span class="text-rose-600">*</span></label>
                    <input id="txAmountInput" type="number" name="amount" step="0.01" min="0.01" placeholder="Contoh: 50000" required class="opstik-input tabular-nums font-bold">
                </div>

                <div>
                    <label for="txDateInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tanggal <span class="text-rose-600">*</span></label>
                    <input id="txDateInput" type="text" name="transaction_date" value="{{ now()->toDateString() }}" required class="opstik-input opstik-datepicker">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label id="txAccountLabel" for="txAccountSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Akun Sumber <span class="text-rose-600">*</span></label>
                    <select id="txAccountSelect" name="account_id" required class="opstik-input">
                        <option value="">Pilih akun...</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" data-currency="{{ $acc->currency }}">{{ $acc->name }} ({{ $acc->currency }})</option>
                        @endforeach
                    </select>
                </div>

                <div id="txToAccountWrapper" class="hidden">
                    <label for="txToAccountSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Akun Tujuan <span class="text-rose-600">*</span></label>
                    <select id="txToAccountSelect" name="to_account_id" disabled class="opstik-input">
                        <option value="">Pilih tujuan...</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->currency }})</option>
                        @endforeach
                    </select>
                </div>

                <div id="txLiabilityWrapper" class="hidden sm:col-span-2 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                            Pilih Utang / Kewajiban Dibayar <span class="text-rose-600">*</span>
                        </span>
                        <div class="flex flex-wrap items-center gap-2 text-[11px]">
                            <button type="button" id="txSelectAllDebtsBtn" class="font-semibold text-[#8C1B3A] dark:text-[#E28199] hover:underline cursor-pointer">
                                Pilih Semua
                            </button>
                            <span class="text-[#DDD5E4] dark:text-[#36416B]">&bull;</span>
                            <button type="button" id="txModeAllInstallmentBtn" class="font-semibold text-violet-700 dark:text-violet-300 hover:underline cursor-pointer">
                                Mode Cicilan/bln
                            </button>
                            <span class="text-[#DDD5E4] dark:text-[#36416B]">&bull;</span>
                            <button type="button" id="txModeAllFullBtn" class="font-semibold text-[#5C546A] dark:text-[#B0B8D4] hover:underline cursor-pointer">
                                Mode Total Sisa
                            </button>
                            <span class="text-[#DDD5E4] dark:text-[#36416B]">&bull;</span>
                            <button type="button" id="txFillDebtTotalBtn" class="font-semibold text-[#14101A] dark:text-[#F1F3FA] hover:underline cursor-pointer">
                                Sesuaikan Total
                            </button>
                        </div>
                    </div>

                    @php
                        $unpaidLiabilities = $liabilities->filter(fn ($lib) => (float) $lib->remaining_amount > 0)->values();
                    @endphp
                    @if ($unpaidLiabilities->isEmpty())
                        <div class="rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#F6F4F8] dark:bg-[#171C31] px-3.5 py-2.5 text-xs text-[#5C546A] dark:text-[#B0B8D4]">
                            Belum ada utang aktif (semua kewajiban sudah lunas atau belum ditambahkan).
                        </div>
                    @else
                        <div id="txDebtChecklist" class="max-h-52 overflow-y-auto space-y-2 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-[#FAF8FC] dark:bg-[#151A2E] p-2.5">
                            @foreach ($unpaidLiabilities as $lib)
                                @php
                                    $libRem = round((float) $lib->remaining_amount, 2);
                                    $libInst = round((float) ($lib->monthly_installment ?? 0), 2);
                                    $hasInstallment = $libInst > 0;
                                    $instCap = $hasInstallment ? min($libRem, $libInst) : $libRem;
                                    $defaultMode = $hasInstallment ? 'installment' : 'full';
                                @endphp
                                <div class="tx-debt-row flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white dark:bg-[#1E243D] border border-[#E6E0EB]/80 dark:border-[#2F385C] transition-colors"
                                     data-lib-id="{{ $lib->id }}"
                                     data-remaining-idr="{{ $libRem }}"
                                     data-installment-idr="{{ $instCap }}"
                                     data-mode="{{ $defaultMode }}">
                                    <label class="flex items-start gap-2.5 min-w-0 flex-1 cursor-pointer">
                                        <input type="checkbox"
                                               name="liability_ids[]"
                                               value="{{ $lib->id }}"
                                               data-lib-id="{{ $lib->id }}"
                                               data-remaining-idr="{{ $libRem }}"
                                               data-installment-idr="{{ $instCap }}"
                                               data-name="{{ $lib->name }}"
                                               disabled
                                               class="tx-debt-checkbox mt-0.5 rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA] truncate">{{ $lib->name }}</div>
                                            <div class="text-[11px] tabular-nums text-[#5C546A] dark:text-[#B0B8D4] flex flex-wrap gap-x-2">
                                                <span>Total sisa: <strong class="text-[#14101A] dark:text-[#F1F3FA]">{{ $fmtIdr($libRem) }}</strong></span>
                                                @if ($hasInstallment)
                                                    <span>&bull; Cicilan/bln: <strong class="text-violet-700 dark:text-violet-300">{{ $fmtIdr($instCap) }}</strong></span>
                                                @endif
                                            </div>
                                        </div>
                                    </label>

                                    <input type="hidden"
                                           name="liability_modes[{{ $lib->id }}]"
                                           value="{{ $defaultMode }}"
                                           class="tx-debt-mode-input"
                                           data-lib-id="{{ $lib->id }}"
                                           disabled>

                                    <div class="flex items-center gap-1 shrink-0 pl-6 sm:pl-0">
                                        @if ($hasInstallment)
                                            <button type="button"
                                                    data-debt-mode-btn="installment"
                                                    data-lib-id="{{ $lib->id }}"
                                                    class="px-2 py-1 rounded-lg border text-[10px] font-semibold tabular-nums transition-colors cursor-pointer">
                                                Cicilan {{ $fmtIdr($instCap) }}
                                            </button>
                                        @endif
                                        <button type="button"
                                                data-debt-mode-btn="full"
                                                data-lib-id="{{ $lib->id }}"
                                                class="px-2 py-1 rounded-lg border text-[10px] font-semibold tabular-nums transition-colors cursor-pointer">
                                            Total {{ $fmtIdr($libRem) }}
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div id="txDebtSummary" class="flex flex-wrap items-center justify-between gap-2 text-[11px] px-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 tabular-nums text-[#5C546A] dark:text-[#B0B8D4]">
                                <span>Target terpilih: <strong id="txDebtSelectedTotal" class="text-[#14101A] dark:text-[#F1F3FA]">Rp 0</strong></span>
                                <span>Maks sisa: <strong id="txDebtMaxTotal" class="text-violet-700 dark:text-violet-300">Rp 0</strong></span>
                            </div>
                            <span id="txDebtStatusHint" class="text-[#5C546A] dark:text-[#B0B8D4]">Pilih utang &amp; mode (Cicilan/bln atau Total); nominal bisa custom &le; maks sisa.</span>
                        </div>
                    @endif
                </div>

                <div id="txCategoryWrapper">
                    <label for="txCategoryInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Kategori <span class="text-rose-600">*</span></label>
                    <input id="txCategoryInput" type="text" name="category" list="finCategorySuggestions" maxlength="100" placeholder="Tabungan, Makan, Gaji..." required class="opstik-input">
                    <datalist id="finCategorySuggestions">
                        <option value="Tabungan">
                        <option value="Dana Darurat">
                        <option value="Gaji">
                        <option value="Bonus / Freelance">
                        <option value="Makan & Minum">
                        <option value="Transportasi">
                        <option value="Tagihan & Utilitas">
                        <option value="Belanja">
                        <option value="Investasi">
                        <option value="Kesehatan">
                        <option value="Hiburan">
                    </datalist>
                </div>
            </div>

            <div id="txAssetWrapper" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label id="txAssetLabel" for="txAssetSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Aset Portofolio <span class="text-rose-600">*</span></label>
                    <select id="txAssetSelect" name="asset_id" disabled class="opstik-input">
                        <option value="">Pilih aset...</option>
                        @foreach ($assets as $assetOpt)
                            <option value="{{ $assetOpt->id }}"
                                    data-price="{{ (float) $assetOpt->current_price }}"
                                    data-quantity="{{ (float) $assetOpt->quantity }}"
                                    data-currency="{{ $assetOpt->currency ?? 'IDR' }}"
                                    data-symbol="{{ $assetOpt->symbol ?: $assetOpt->name }}">
                                {{ $assetOpt->name }} ({{ $assetOpt->symbol ?: ucfirst($assetOpt->type) }} &bull; {{ $fmtMoney($assetOpt->current_price, $assetOpt->currency) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="txAssetQtyInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                        Jumlah Unit Aset <span class="text-[11px] font-normal text-[#5C546A] dark:text-[#B0B8D4]">(otomatis/opsional)</span>
                    </label>
                    <input id="txAssetQtyInput" type="number" name="asset_quantity" step="0.00000001" min="0.00000001" disabled placeholder="Auto dari harga aset" class="opstik-input tabular-nums">
                </div>
            </div>

            <div>
                <label for="txNotesInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Catatan (Opsional)</label>
                <input id="txNotesInput" type="text" name="notes" maxlength="1000" placeholder="Keterangan singkat..." class="opstik-input">
            </div>

            <div id="txModalError" class="hidden rounded-xl border border-rose-500/45 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-800 dark:text-rose-200"></div>

            @if ($accounts->isEmpty())
                <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-900 dark:text-amber-200">
                    Kamu belum punya akun nih. Tambah akun dulu di tab <strong>Akun &amp; Sumber Dana</strong> supaya bisa pilih akun sumber.
                </div>
            @endif

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="quickTxModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary" {{ $accounts->isEmpty() ? 'disabled' : '' }}>Simpan Transaksi</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: Create / Edit Account -->
<div id="accountModal" class="no-print opstik-modal" role="dialog" aria-modal="true" aria-labelledby="accountModalTitle">
    <div class="opstik-modal-panel max-w-md overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 id="accountModalTitle" class="font-display text-sm font-bold tracking-tight">Tambah Akun Keuangan</h3>
            <button type="button" data-close-modal="accountModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form id="accountForm" method="POST" action="{{ route('finance.accounts.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="accountMethodInput" value="POST">
            <input type="hidden" name="return_tab" value="accounts">

            <div>
                <label for="accNameInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nama Akun <span class="text-rose-600">*</span></label>
                <input id="accNameInput" type="text" name="name" maxlength="120" required placeholder="Contoh: BCA Utama, GoPay, RDN Stockbit" class="opstik-input">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="accTypeSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tipe <span class="text-rose-600">*</span></label>
                    <select id="accTypeSelect" name="type" required class="opstik-input">
                        @foreach ($accountTypeLabels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="accCurrencySelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Mata Uang <span class="text-rose-600">*</span></label>
                    <select id="accCurrencySelect" name="currency" required class="opstik-input">
                        <option value="IDR">IDR</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="accBalanceInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Saldo Saat Ini <span class="text-rose-600">*</span></label>
                    <input id="accBalanceInput" type="number" name="current_balance" step="0.01" required value="0" class="opstik-input tabular-nums">
                </div>
                <div>
                    <label for="accInstitutionInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Institusi</label>
                    <input id="accInstitutionInput" type="text" name="institution" maxlength="120" placeholder="BCA, Mandiri, Binance..." class="opstik-input">
                </div>
            </div>

            <div>
                <label for="accNotesInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Catatan</label>
                <input id="accNotesInput" type="text" name="notes" maxlength="1000" placeholder="Catatan opsional..." class="opstik-input">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="accountModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: Create / Edit Asset -->
<div id="assetModal" class="no-print opstik-modal" role="dialog" aria-modal="true" aria-labelledby="assetModalTitle">
    <div class="opstik-modal-panel max-w-lg overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 id="assetModalTitle" class="font-display text-sm font-bold tracking-tight">Tambah Aset Portofolio</h3>
            <button type="button" data-close-modal="assetModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form id="assetForm" method="POST" action="{{ route('finance.assets.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="assetMethodInput" value="POST">
            <input type="hidden" name="return_tab" value="assets">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="assetNameInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nama Aset <span class="text-rose-600">*</span></label>
                    <input id="assetNameInput" type="text" name="name" maxlength="150" required placeholder="Contoh: Bitcoin, BBCA, Antam" class="opstik-input">
                </div>

                <div>
                    <label for="assetTypeSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Kategori Aset <span class="text-rose-600">*</span></label>
                    <select id="assetTypeSelect" name="type" required class="opstik-input">
                        @foreach ($assetTypeLabels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="assetSymbolInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Ticker / Simbol</label>
                    <input id="assetSymbolInput" type="text" name="symbol" maxlength="40" placeholder="BTC, BBCA, XAU" class="opstik-input uppercase">
                </div>
                <div>
                    <label for="assetCoinGeckoInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">CoinGecko ID (Crypto)</label>
                    <input id="assetCoinGeckoInput" type="text" name="coingecko_id" maxlength="100" placeholder="bitcoin, ethereum" class="opstik-input">
                </div>
                <div>
                    <label for="assetAccountSelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Akun Penyimpanan</label>
                    <select id="assetAccountSelect" name="account_id" class="opstik-input">
                        <option value="">Tidak ditautkan</option>
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label for="assetQtyInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Quantity <span class="text-rose-600">*</span></label>
                    <input id="assetQtyInput" type="number" name="quantity" step="0.00000001" min="0" required value="0" class="opstik-input tabular-nums">
                </div>
                <div>
                    <label for="assetAvgBuyInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Avg Buy <span class="text-rose-600">*</span></label>
                    <input id="assetAvgBuyInput" type="number" name="avg_buy_price" step="0.0001" min="0" required value="0" class="opstik-input tabular-nums">
                </div>
                <div>
                    <label for="assetCurrentPriceInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Harga Skrg <span class="text-rose-600">*</span></label>
                    <input id="assetCurrentPriceInput" type="number" name="current_price" step="0.0001" min="0" required value="0" class="opstik-input tabular-nums">
                </div>
                <div>
                    <label for="assetCurrencySelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Mata Uang <span class="text-rose-600">*</span></label>
                    <select id="assetCurrencySelect" name="currency" required class="opstik-input">
                        <option value="IDR">IDR</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2.5 text-xs font-medium text-[#14101A] dark:text-[#F1F3FA] cursor-pointer">
                <input type="hidden" name="is_auto_price" value="0">
                <input id="assetAutoPriceCheck" type="checkbox" name="is_auto_price" value="1" checked class="rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                <span>Aktifkan sinkronisasi harga otomatis (CoinGecko / Yahoo Finance)</span>
            </label>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="assetModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan Aset</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 4: Create / Edit Liability -->
<div id="liabilityModal" class="no-print opstik-modal" role="dialog" aria-modal="true" aria-labelledby="liabilityModalTitle">
    <div class="opstik-modal-panel max-w-md overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 id="liabilityModalTitle" class="font-display text-sm font-bold tracking-tight">Tambah Kewajiban</h3>
            <button type="button" data-close-modal="liabilityModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form id="liabilityForm" method="POST" action="{{ route('finance.liabilities.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="liabilityMethodInput" value="POST">
            <input type="hidden" name="return_tab" value="liabilities">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="libNameInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Nama Kewajiban <span class="text-rose-600">*</span></label>
                    <input id="libNameInput" type="text" name="name" maxlength="150" required placeholder="Contoh: KPR Rumah, Cicilan Laptop" class="opstik-input">
                </div>
                <div>
                    <label for="libLenderInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Pemberi Pinjaman</label>
                    <input id="libLenderInput" type="text" name="lender" maxlength="120" placeholder="Bank BTN, Kartu Kredit..." class="opstik-input">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="libTotalInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Total Awal (IDR) <span class="text-rose-600">*</span></label>
                    <input id="libTotalInput" type="number" name="total_amount" step="0.01" min="0" required class="opstik-input tabular-nums">
                </div>
                <div>
                    <label for="libRemainingInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Sisa Utang (IDR) <span class="text-rose-600">*</span></label>
                    <input id="libRemainingInput" type="number" name="remaining_amount" step="0.01" min="0" required class="opstik-input tabular-nums">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="libInstallmentInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Cicilan / Bulan (IDR)</label>
                    <input id="libInstallmentInput" type="number" name="monthly_installment" step="0.01" min="0" class="opstik-input tabular-nums">
                </div>
                <div>
                    <label for="libDueDateInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Jatuh Tempo</label>
                    <input id="libDueDateInput" type="text" name="due_date" placeholder="dd/mm/yyyy" class="opstik-input opstik-datepicker">
                </div>
            </div>

            <div>
                <label for="libNotesInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Catatan</label>
                <input id="libNotesInput" type="text" name="notes" maxlength="1000" placeholder="Keterangan tambahan..." class="opstik-input">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="liabilityModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan Kewajiban</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 5: Finance Settings -->
<div id="finSettingsModal" class="no-print opstik-modal" role="dialog" aria-modal="true" aria-labelledby="finSettingsModalTitle">
    <div class="opstik-modal-panel max-w-sm overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 id="finSettingsModalTitle" class="font-display text-sm font-bold tracking-tight">Pengaturan Private F&amp;P</h3>
            <button type="button" data-close-modal="finSettingsModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer transition-colors">&times;</button>
        </div>
        <form method="POST" action="{{ route('finance.settings.update') }}" class="p-5 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="finBaseCurrencySelect" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Mata Uang Utama</label>
                <select id="finBaseCurrencySelect" name="base_currency" class="opstik-input">
                    <option value="IDR" {{ ($setting?->base_currency ?? 'IDR') === 'IDR' ? 'selected' : '' }}>IDR (Rupiah)</option>
                    <option value="USD" {{ ($setting?->base_currency ?? '') === 'USD' ? 'selected' : '' }}>USD (US Dollar)</option>
                </select>
            </div>

            <div>
                <label for="finBudgetTargetInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Target Budget Pengeluaran / Bulan (IDR)</label>
                <input id="finBudgetTargetInput" type="number" name="monthly_budget_target" step="0.01" min="0" value="{{ $setting?->monthly_budget_target ?? 0 }}" required class="opstik-input tabular-nums">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" data-close-modal="finSettingsModal" class="opstik-btn-outline">Batal</button>
                <button type="submit" class="opstik-btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('financeCommandCenter');
    const userId = root?.dataset.userId || 'guest';
    const privacyKey = `opstik_fin_privacy_${userId}`;

    // 1. Privacy Mode Toggle
    const privacyBtn = document.getElementById('finPrivacyToggle');
    const privacyLabel = document.getElementById('finPrivacyLabel');
    const eyeOpen = document.getElementById('finPrivacyEyeOpen');
    const eyeClosed = document.getElementById('finPrivacyEyeClosed');
    const valueNodes = Array.from(document.querySelectorAll('[data-fin-value]'));

    let isPrivacyOn = false;
    try {
        isPrivacyOn = localStorage.getItem(privacyKey) === '1';
    } catch (_) {}

    function applyPrivacyMode(enabled) {
        isPrivacyOn = enabled;
        valueNodes.forEach((el) => {
            el.textContent = enabled ? 'Rp \u2022\u2022\u2022\u2022\u2022\u2022' : (el.dataset.finValue || '');
        });
        if (privacyBtn) {
            privacyBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
        }
        if (privacyLabel) {
            privacyLabel.textContent = enabled ? 'Buka Nominal' : 'Privacy Mode';
        }
        eyeOpen?.classList.toggle('hidden', enabled);
        eyeClosed?.classList.toggle('hidden', !enabled);
    }

    applyPrivacyMode(isPrivacyOn);

    privacyBtn?.addEventListener('click', () => {
        const nextState = !isPrivacyOn;
        applyPrivacyMode(nextState);
        try {
            localStorage.setItem(privacyKey, nextState ? '1' : '0');
        } catch (_) {}
        buildFinanceCharts();
    });

    // 2. Client-Side Tabs
    const tabBtns = Array.from(document.querySelectorAll('.fin-tab-btn[data-fin-tab]'));
    const tabPanels = Array.from(document.querySelectorAll('.fin-tab-panel[data-fin-panel]'));

    function activateTab(tabName) {
        tabBtns.forEach((btn) => {
            const active = btn.dataset.finTab === tabName;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.classList.toggle('opstik-maroon-gradient', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-[#5C546A]', !active);
            btn.classList.toggle('dark:text-[#B0B8D4]', !active);

            const badge = btn.querySelector('.fin-tab-badge');
            if (badge) {
                badge.classList.toggle('bg-white/20', active);
                badge.classList.toggle('text-white', active);
                badge.classList.toggle('bg-white', !active);
                badge.classList.toggle('dark:bg-[#212844]', !active);
                badge.classList.toggle('border', !active);
                badge.classList.toggle('border-[#E6E0EB]', !active);
                badge.classList.toggle('dark:border-[#36416B]', !active);
            }
        });

        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.finPanel !== tabName);
        });

        if (tabName === 'recap') {
            buildAnnualChart();
        }
        if (tabName === 'advisor') {
            const chatBox = document.getElementById('finChatMessages');
            if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
        }
    }

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetTab = btn.dataset.finTab;
            activateTab(targetTab);
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', targetTab);
                window.history.replaceState({}, '', url.toString());
            } catch (_) {}
        });
    });

    document.getElementById('btnJumpToAdvisor')?.addEventListener('click', () => {
        activateTab('advisor');
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', 'advisor');
            window.history.replaceState({}, '', url.toString());
        } catch (_) {}
        document.querySelector('[data-fin-panel="advisor"]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(() => document.getElementById('finChatInput')?.focus({ preventScroll: true }), 150);
    });

    // 3. Quick-Add Transaction Modal: expense / income / transfer / debt_payment (multi) / asset_buy / asset_sell
    const liveUsdIdrRate = Number(@json($usdIdrRate));
    const quickTxForm = document.getElementById('quickTxForm');
    const txModalError = document.getElementById('txModalError');
    const txTypeRadios = Array.from(document.querySelectorAll('#quickTxModal input[name="type"]'));
    const txAccountLabel = document.getElementById('txAccountLabel');
    const txAccountSelect = document.getElementById('txAccountSelect');
    const txAmountInput = document.getElementById('txAmountInput');
    const txToWrapper = document.getElementById('txToAccountWrapper');
    const txToSelect = document.getElementById('txToAccountSelect');
    const txLiabilityWrapper = document.getElementById('txLiabilityWrapper');
    const txDebtRows = Array.from(document.querySelectorAll('.tx-debt-row'));
    const txDebtCheckboxes = Array.from(document.querySelectorAll('.tx-debt-checkbox'));
    const txSelectAllDebtsBtn = document.getElementById('txSelectAllDebtsBtn');
    const txModeAllInstallmentBtn = document.getElementById('txModeAllInstallmentBtn');
    const txModeAllFullBtn = document.getElementById('txModeAllFullBtn');
    const txFillDebtTotalBtn = document.getElementById('txFillDebtTotalBtn');
    const txDebtSelectedTotalEl = document.getElementById('txDebtSelectedTotal');
    const txDebtMaxTotalEl = document.getElementById('txDebtMaxTotal');
    const txDebtStatusHintEl = document.getElementById('txDebtStatusHint');
    const txAssetWrapper = document.getElementById('txAssetWrapper');
    const txAssetLabel = document.getElementById('txAssetLabel');
    const txAssetSelect = document.getElementById('txAssetSelect');
    const txAssetQtyInput = document.getElementById('txAssetQtyInput');
    const txCategoryWrapper = document.getElementById('txCategoryWrapper');
    const txCategoryInput = document.getElementById('txCategoryInput');

    function setTxModalError(msg) {
        if (!txModalError) return;
        if (!msg) {
            txModalError.textContent = '';
            txModalError.classList.add('hidden');
            return;
        }
        txModalError.textContent = msg;
        txModalError.classList.remove('hidden');
    }

    function getAccountCurrency() {
        return (txAccountSelect?.selectedOptions?.[0]?.dataset.currency || 'IDR').toUpperCase();
    }

    function idrToAccountCurrency(idrAmount) {
        if (getAccountCurrency() === 'USD' && liveUsdIdrRate > 0) {
            return Number((idrAmount / liveUsdIdrRate).toFixed(2));
        }
        return Math.round(idrAmount * 100) / 100;
    }

    function accountCurrencyToIdr(amount) {
        if (getAccountCurrency() === 'USD' && liveUsdIdrRate > 0) {
            return amount * liveUsdIdrRate;
        }
        return amount;
    }

    function setRowMode(row, desiredMode) {
        if (!row) return;
        const instAmt = Number(row.dataset.installmentIdr || 0);
        const remAmt = Number(row.dataset.remainingIdr || 0);
        const effectiveMode = (desiredMode === 'installment' && instAmt > 0 && instAmt <= remAmt)
            ? 'installment'
            : 'full';
        row.dataset.mode = effectiveMode;

        const libId = row.dataset.libId;
        const hiddenInput = row.querySelector(`.tx-debt-mode-input[data-lib-id="${libId}"]`);
        const checkbox = row.querySelector('.tx-debt-checkbox');
        if (hiddenInput) {
            hiddenInput.value = effectiveMode;
            hiddenInput.disabled = !(checkbox && !checkbox.disabled && checkbox.checked);
        }

        row.querySelectorAll('[data-debt-mode-btn]').forEach((btn) => {
            const isActive = btn.dataset.debtModeBtn === effectiveMode;
            btn.className = isActive
                ? 'px-2 py-1 rounded-lg border border-[#8C1B3A] bg-[#F9EFF2] dark:bg-[#8C1B3A]/25 text-[#6B0F1A] dark:text-[#F8C6D3] text-[10px] font-bold tabular-nums transition-colors cursor-pointer'
                : 'px-2 py-1 rounded-lg border border-[#E6E0EB] dark:border-[#36416B] bg-[#FAF8FC] dark:bg-[#171C31] text-[#5C546A] dark:text-[#B0B8D4] hover:border-[#8C1B3A]/60 text-[10px] font-semibold tabular-nums transition-colors cursor-pointer';
        });
    }

    function getSelectedDebtStats() {
        let count = 0;
        let targetIdr = 0;
        let maxRemainingIdr = 0;

        txDebtRows.forEach((row) => {
            const cb = row.querySelector('.tx-debt-checkbox');
            const libId = row.dataset.libId;
            const hiddenInput = row.querySelector(`.tx-debt-mode-input[data-lib-id="${libId}"]`);
            const isChecked = Boolean(cb && !cb.disabled && cb.checked);

            if (hiddenInput) {
                hiddenInput.disabled = !isChecked;
            }

            if (!isChecked) return;
            count += 1;

            const rem = Number(row.dataset.remainingIdr || 0);
            const inst = Number(row.dataset.installmentIdr || 0);
            const mode = row.dataset.mode || 'full';
            const chosen = (mode === 'installment' && inst > 0) ? Math.min(rem, inst) : rem;

            targetIdr += chosen;
            maxRemainingIdr += rem;
        });

        return {
            count,
            targetIdr: Math.round(targetIdr * 100) / 100,
            totalIdr: Math.round(maxRemainingIdr * 100) / 100,
        };
    }

    function refreshDebtSummary(syncAmount = false) {
        txDebtRows.forEach((row) => setRowMode(row, row.dataset.mode || 'full'));

        const { count, targetIdr, totalIdr } = getSelectedDebtStats();
        if (txDebtSelectedTotalEl) {
            txDebtSelectedTotalEl.textContent = `Rp ${Math.round(targetIdr).toLocaleString('id-ID')}`;
        }
        if (txDebtMaxTotalEl) {
            txDebtMaxTotalEl.textContent = `Rp ${Math.round(totalIdr).toLocaleString('id-ID')}`;
        }

        if (txSelectAllDebtsBtn) {
            const allChecked = txDebtCheckboxes.length > 0 && count === txDebtCheckboxes.length;
            txSelectAllDebtsBtn.textContent = allChecked ? 'Batal Pilih Semua' : 'Pilih Semua';
        }

        if (txAmountInput && !txDebtCheckboxes.every((cb) => cb.disabled)) {
            const prevAuto = txAmountInput.dataset.autoDebtVal || '';
            const currentVal = (txAmountInput.value || '').trim();
            if (syncAmount || currentVal === '' || currentVal === prevAuto) {
                const targetVal = targetIdr > 0 ? idrToAccountCurrency(targetIdr) : '';
                txAmountInput.value = targetVal === '' ? '' : String(targetVal);
                txAmountInput.dataset.autoDebtVal = targetVal === '' ? '' : String(targetVal);
            }
        }

        if (!txDebtStatusHintEl) return;
        const enteredAmount = Number(txAmountInput?.value || 0);
        const enteredIdr = accountCurrencyToIdr(enteredAmount);
        setTxModalError('');

        if (count === 0) {
            txDebtStatusHintEl.textContent = 'Pilih utang & mode (Cicilan/bln atau Total); nominal bisa custom <= maks sisa.';
            txDebtStatusHintEl.className = 'text-[#5C546A] dark:text-[#B0B8D4]';
        } else if (enteredAmount > 0 && enteredIdr > totalIdr + 0.01) {
            txDebtStatusHintEl.textContent = 'Nominal melebihi batas maksimal sisa utang yang dipilih!';
            txDebtStatusHintEl.className = 'font-semibold text-rose-600 dark:text-rose-300';
        } else if (enteredAmount > 0 && Math.abs(enteredIdr - totalIdr) <= 1) {
            txDebtStatusHintEl.textContent = `Lunas ${count} item utang terpilih.`;
            txDebtStatusHintEl.className = 'font-semibold text-emerald-700 dark:text-emerald-300';
        } else if (enteredAmount > 0 && Math.abs(enteredIdr - targetIdr) <= 1) {
            txDebtStatusHintEl.textContent = `Sesuai target pilihan (${count} utang).`;
            txDebtStatusHintEl.className = 'font-semibold text-violet-700 dark:text-violet-300';
        } else if (enteredAmount > 0 && enteredIdr < totalIdr) {
            txDebtStatusHintEl.textContent = 'Nominal custom: dialokasikan berurutan ke utang terpilih.';
            txDebtStatusHintEl.className = 'text-[#5C546A] dark:text-[#B0B8D4]';
        } else {
            txDebtStatusHintEl.textContent = `${count} utang dipilih — isi atau sesuaikan nominal.`;
            txDebtStatusHintEl.className = 'text-[#5C546A] dark:text-[#B0B8D4]';
        }
    }

    function estimateAssetQuantityPlaceholder() {
        if (!txAssetSelect || !txAssetQtyInput || txAssetQtyInput.disabled) return;
        const selectedOpt = txAssetSelect.selectedOptions?.[0];
        const assetPrice = Number(selectedOpt?.dataset.price || 0);
        const assetCur = (selectedOpt?.dataset.currency || 'IDR').toUpperCase();
        const accCur = getAccountCurrency();
        const amount = Number(txAmountInput?.value || 0);

        if (amount > 0 && assetPrice > 0) {
            let converted = amount;
            if (accCur !== assetCur && liveUsdIdrRate > 0) {
                converted = accCur === 'USD' ? amount * liveUsdIdrRate : amount / liveUsdIdrRate;
            }
            const est = (converted / assetPrice).toFixed(6).replace(/\.?0+$/, '');
            txAssetQtyInput.placeholder = `Estimasi: ${est} (kosongkan = auto)`;
        } else {
            txAssetQtyInput.placeholder = assetPrice > 0 ? 'Auto dari harga aset' : 'Isi jumlah unit aset';
        }
    }

    function syncQuickTxFields() {
        const selected = txTypeRadios.find((r) => r.checked)?.value || 'expense';
        const isTransfer = selected === 'transfer';
        const isDebtPayment = selected === 'debt_payment';
        const isAssetBuy = selected === 'asset_buy';
        const isAssetSell = selected === 'asset_sell';
        const isAssetFlow = isAssetBuy || isAssetSell;
        const needsCategory = selected === 'expense' || selected === 'income';
        setTxModalError('');

        if (txAccountLabel) {
            txAccountLabel.innerHTML = (selected === 'income' || isAssetSell)
                ? 'Akun Tujuan (Dana Masuk) <span class="text-rose-600">*</span>'
                : 'Akun Sumber <span class="text-rose-600">*</span>';
        }

        if (txToWrapper && txToSelect) {
            txToWrapper.classList.toggle('hidden', !isTransfer);
            txToSelect.disabled = !isTransfer;
            txToSelect.required = isTransfer;
            if (!isTransfer) txToSelect.value = '';
        }

        if (txLiabilityWrapper) {
            txLiabilityWrapper.classList.toggle('hidden', !isDebtPayment);
            txDebtCheckboxes.forEach((cb) => {
                cb.disabled = !isDebtPayment;
                if (!isDebtPayment) {
                    cb.checked = false;
                }
            });
            if (!isDebtPayment && txAmountInput) {
                if ((txAmountInput.dataset.autoDebtVal || '') !== '' && txAmountInput.value === txAmountInput.dataset.autoDebtVal) {
                    txAmountInput.value = '';
                }
                txAmountInput.dataset.autoDebtVal = '';
            }
            refreshDebtSummary(false);
        }

        if (txAssetWrapper && txAssetSelect && txAssetQtyInput) {
            txAssetWrapper.classList.toggle('hidden', !isAssetFlow);
            txAssetSelect.disabled = !isAssetFlow;
            txAssetSelect.required = isAssetFlow;
            txAssetQtyInput.disabled = !isAssetFlow;
            if (!isAssetFlow) {
                txAssetSelect.value = '';
                txAssetQtyInput.value = '';
            } else if (txAssetLabel) {
                txAssetLabel.innerHTML = isAssetBuy
                    ? 'Aset Tujuan (Beli/Top-up) <span class="text-rose-600">*</span>'
                    : 'Aset Sumber (Jual/Cairkan) <span class="text-rose-600">*</span>';
            }
            estimateAssetQuantityPlaceholder();
        }

        if (txCategoryWrapper && txCategoryInput) {
            txCategoryWrapper.classList.toggle('hidden', !needsCategory);
            txCategoryInput.required = needsCategory;
        }
    }

    txTypeRadios.forEach((r) => r.addEventListener('change', syncQuickTxFields));
    txDebtCheckboxes.forEach((cb) => cb.addEventListener('change', () => refreshDebtSummary(true)));
    document.querySelectorAll('[data-debt-mode-btn]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const row = btn.closest('.tx-debt-row');
            const cb = row?.querySelector('.tx-debt-checkbox');
            if (cb && !cb.disabled && !cb.checked) {
                cb.checked = true;
            }
            setRowMode(row, btn.dataset.debtModeBtn || 'full');
            refreshDebtSummary(true);
        });
    });
    txModeAllInstallmentBtn?.addEventListener('click', () => {
        txDebtRows.forEach((row) => setRowMode(row, 'installment'));
        refreshDebtSummary(true);
    });
    txModeAllFullBtn?.addEventListener('click', () => {
        txDebtRows.forEach((row) => setRowMode(row, 'full'));
        refreshDebtSummary(true);
    });
    txSelectAllDebtsBtn?.addEventListener('click', () => {
        const { count } = getSelectedDebtStats();
        const shouldCheckAll = count < txDebtCheckboxes.length;
        txDebtCheckboxes.forEach((cb) => {
            if (!cb.disabled) cb.checked = shouldCheckAll;
        });
        refreshDebtSummary(true);
    });
    txFillDebtTotalBtn?.addEventListener('click', () => refreshDebtSummary(true));
    txAmountInput?.addEventListener('input', () => {
        estimateAssetQuantityPlaceholder();
        if ((txTypeRadios.find((r) => r.checked)?.value || '') === 'debt_payment') {
            refreshDebtSummary(false);
        }
    });
    txAccountSelect?.addEventListener('change', () => {
        estimateAssetQuantityPlaceholder();
        if ((txTypeRadios.find((r) => r.checked)?.value || '') === 'debt_payment') {
            refreshDebtSummary(false);
        }
    });
    txAssetSelect?.addEventListener('change', estimateAssetQuantityPlaceholder);

    quickTxForm?.addEventListener('submit', (e) => {
        const selected = txTypeRadios.find((r) => r.checked)?.value || 'expense';
        const enteredAmount = Number(txAmountInput?.value || 0);

        if (selected === 'debt_payment') {
            const { count, totalIdr } = getSelectedDebtStats();
            if (count === 0) {
                e.preventDefault();
                setTxModalError('Pilih minimal 1 item utang/kewajiban yang ingin dibayar terlebih dahulu.');
                return;
            }
            const enteredIdr = accountCurrencyToIdr(enteredAmount);
            if (enteredIdr > totalIdr + 0.01) {
                e.preventDefault();
                setTxModalError(`Nominal pembayaran (Rp ${Math.round(enteredIdr).toLocaleString('id-ID')}) melebihi total sisa utang yang dipilih (Rp ${Math.round(totalIdr).toLocaleString('id-ID')}). Silakan kurangi nominalnya atau pilih utang lain.`);
                txAmountInput?.focus();
                return;
            }
        }

        if (selected === 'asset_sell' && txAssetSelect && txAssetQtyInput) {
            const opt = txAssetSelect.selectedOptions?.[0];
            const ownedQty = Number(opt?.dataset.quantity || 0);
            const explicitQty = Number(txAssetQtyInput.value || 0);
            const assetPrice = Number(opt?.dataset.price || 0);
            const assetCur = (opt?.dataset.currency || 'IDR').toUpperCase();
            const accCur = getAccountCurrency();
            let impliedQty = explicitQty;
            if (impliedQty <= 0 && assetPrice > 0 && enteredAmount > 0) {
                let converted = enteredAmount;
                if (accCur !== assetCur && liveUsdIdrRate > 0) {
                    converted = accCur === 'USD' ? enteredAmount * liveUsdIdrRate : enteredAmount / liveUsdIdrRate;
                }
                impliedQty = converted / assetPrice;
            }
            if (impliedQty > ownedQty + 0.00000001) {
                e.preventDefault();
                setTxModalError(`Jumlah unit aset yang dicairkan melebihi kepemilikan saat ini (tersedia ${ownedQty}).`);
                txAssetQtyInput?.focus();
                return;
            }
        }

        setTxModalError('');
    });

    syncQuickTxFields();

    // 3b. Private F&P Local AI Financial Consultant Chat
    const chatForm = document.getElementById('finChatForm');
    const chatInput = document.getElementById('finChatInput');
    const chatMessagesEl = document.getElementById('finChatMessages');
    const chatSendBtn = document.getElementById('finChatSendBtn');
    const chatStatus = document.getElementById('finChatStatus');
    const chatEndpoint = @json(route('finance.chat', [], false));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function appendChatBubble(role, text, metaLabel) {
        if (!chatMessagesEl) return;
        document.getElementById('finChatEmpty')?.remove();

        const isUser = role === 'user';
        const row = document.createElement('div');
        row.className = `flex ${isUser ? 'justify-end' : 'justify-start'}`;

        const bubble = document.createElement('div');
        bubble.className = isUser
            ? 'max-w-[85%] sm:max-w-[75%] rounded-2xl px-4 py-3 text-xs leading-relaxed opstik-maroon-gradient text-white shadow-sm'
            : 'max-w-[85%] sm:max-w-[75%] rounded-2xl px-4 py-3 text-xs leading-relaxed bg-white dark:bg-[#1E243D] border border-[#E6E0EB] dark:border-[#2F385C] text-[#14101A] dark:text-[#F1F3FA]';

        const body = document.createElement('div');
        body.className = 'whitespace-pre-line';
        body.textContent = text;

        const meta = document.createElement('div');
        meta.className = `mt-1.5 text-[10px] ${isUser ? 'text-white/75 text-right' : 'text-[#5C546A] dark:text-[#B0B8D4]'}`;
        meta.textContent = metaLabel;

        bubble.append(body, meta);
        row.appendChild(bubble);
        chatMessagesEl.appendChild(row);
        chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
    }

    async function sendAiChat(messageText) {
        const trimmed = (messageText || '').trim();
        if (!trimmed || !chatSendBtn || chatSendBtn.disabled) return;

        appendChatBubble('user', trimmed, 'Baru saja');
        if (chatInput) chatInput.value = '';
        chatSendBtn.disabled = true;
        if (chatStatus) {
            chatStatus.textContent = 'Konsultan AI lagi ngecek catatanmu & nyusun saran...';
            chatStatus.classList.remove('hidden');
        }

        try {
            const res = await fetch(chatEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ message: trimmed }),
            });

            if (res.status === 423) {
                window.location.href = @json(route('finance.lock', [], false));
                return;
            }

            if (res.status === 401) {
                window.opstikModal?.open('sessionExpiredModal');
                return;
            }

            if (res.status === 419) {
                if (chatStatus) {
                    chatStatus.textContent = 'Sesi keamanan kedaluwarsa, silakan muat ulang halaman lalu coba lagi.';
                    chatStatus.classList.remove('hidden');
                }
                return;
            }

            if (!res.ok) {
                const errPayload = await res.json().catch(() => null);
                throw new Error(errPayload?.message || ('HTTP ' + res.status));
            }
            const data = await res.json();
            const replyMsg = data.assistant_message || {};
            const sourceLabel = replyMsg.source === 'ollama' ? 'Ollama Local AI' : 'Local Advisor';
            appendChatBubble(
                'assistant',
                replyMsg.content || 'Maaf, belum bisa menyusun saran sekarang.',
                `${sourceLabel} \u2022 ${replyMsg.time || ''} WIB`
            );
            chatStatus?.classList.add('hidden');
        } catch (err) {
            if (chatStatus) {
                chatStatus.textContent = err?.message && !String(err.message).startsWith('HTTP ')
                    ? err.message
                    : 'Gagal terhubung ke Konsultan AI lokal, coba kirim ulang sebentar lagi ya.';
                chatStatus.classList.remove('hidden');
            }
        } finally {
            chatSendBtn.disabled = false;
            chatInput?.focus();
        }
    }

    chatForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        sendAiChat(chatInput?.value || '');
    });

    document.querySelectorAll('[data-ai-starter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            sendAiChat(btn.dataset.aiStarter || '');
        });
    });

    // 4. Account Create / Edit Modal
    const accForm = document.getElementById('accountForm');
    const accMethod = document.getElementById('accountMethodInput');
    const accTitle = document.getElementById('accountModalTitle');
    const accStoreUrl = @json(route('finance.accounts.store', [], false));

    document.getElementById('btnOpenCreateAccount')?.addEventListener('click', () => {
        if (!accForm) return;
        accForm.action = accStoreUrl;
        accMethod.value = 'POST';
        accTitle.textContent = 'Tambah Akun Keuangan';
        accForm.reset();
        document.getElementById('accBalanceInput').value = '0';
        window.opstikModal?.open('accountModal');
    });

    document.querySelectorAll('[data-edit-account]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.dataset.editAccount || '{}');
            accForm.action = data.update_url;
            accMethod.value = 'PUT';
            accTitle.textContent = 'Edit Akun Keuangan';
            document.getElementById('accNameInput').value = data.name || '';
            document.getElementById('accTypeSelect').value = data.type || 'bank';
            document.getElementById('accCurrencySelect').value = data.currency || 'IDR';
            document.getElementById('accBalanceInput').value = data.current_balance ?? 0;
            document.getElementById('accInstitutionInput').value = data.institution || '';
            document.getElementById('accNotesInput').value = data.notes || '';
            window.opstikModal?.open('accountModal');
        });
    });

    // 5. Asset Create / Edit Modal
    const assetForm = document.getElementById('assetForm');
    const assetMethod = document.getElementById('assetMethodInput');
    const assetTitle = document.getElementById('assetModalTitle');
    const assetStoreUrl = @json(route('finance.assets.store', [], false));

    document.getElementById('btnOpenCreateAsset')?.addEventListener('click', () => {
        if (!assetForm) return;
        assetForm.action = assetStoreUrl;
        assetMethod.value = 'POST';
        assetTitle.textContent = 'Tambah Aset Portofolio';
        assetForm.reset();
        document.getElementById('assetQtyInput').value = '0';
        document.getElementById('assetAvgBuyInput').value = '0';
        document.getElementById('assetCurrentPriceInput').value = '0';
        document.getElementById('assetAutoPriceCheck').checked = true;
        window.opstikModal?.open('assetModal');
    });

    document.querySelectorAll('[data-edit-asset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.dataset.editAsset || '{}');
            assetForm.action = data.update_url;
            assetMethod.value = 'PUT';
            assetTitle.textContent = 'Edit Aset Portofolio';
            document.getElementById('assetNameInput').value = data.name || '';
            document.getElementById('assetTypeSelect').value = data.type || 'crypto';
            document.getElementById('assetSymbolInput').value = data.symbol || '';
            document.getElementById('assetCoinGeckoInput').value = data.coingecko_id || '';
            document.getElementById('assetAccountSelect').value = data.account_id || '';
            document.getElementById('assetQtyInput').value = data.quantity ?? 0;
            document.getElementById('assetAvgBuyInput').value = data.avg_buy_price ?? 0;
            document.getElementById('assetCurrentPriceInput').value = data.current_price ?? 0;
            document.getElementById('assetCurrencySelect').value = data.currency || 'IDR';
            document.getElementById('assetAutoPriceCheck').checked = Boolean(data.is_auto_price);
            window.opstikModal?.open('assetModal');
        });
    });

    // 6. Liability Create / Edit Modal
    const libForm = document.getElementById('liabilityForm');
    const libMethod = document.getElementById('liabilityMethodInput');
    const libTitle = document.getElementById('liabilityModalTitle');
    const libStoreUrl = @json(route('finance.liabilities.store', [], false));

    document.getElementById('btnOpenCreateLiability')?.addEventListener('click', () => {
        if (!libForm) return;
        libForm.action = libStoreUrl;
        libMethod.value = 'POST';
        libTitle.textContent = 'Tambah Kewajiban';
        libForm.reset();
        window.syncOpstikDatepicker?.('#libDueDateInput', '');
        window.opstikModal?.open('liabilityModal');
    });

    document.querySelectorAll('[data-edit-liability]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const data = JSON.parse(btn.dataset.editLiability || '{}');
            libForm.action = data.update_url;
            libMethod.value = 'PUT';
            libTitle.textContent = 'Edit Kewajiban';
            document.getElementById('libNameInput').value = data.name || '';
            document.getElementById('libLenderInput').value = data.lender || '';
            document.getElementById('libTotalInput').value = data.total_amount ?? 0;
            document.getElementById('libRemainingInput').value = data.remaining_amount ?? 0;
            document.getElementById('libInstallmentInput').value = data.monthly_installment ?? '';
            document.getElementById('libNotesInput').value = data.notes || '';
            window.syncOpstikDatepicker?.('#libDueDateInput', data.due_date || '');
            window.opstikModal?.open('liabilityModal');
        });
    });

    // 7. Chart.js Visualizations (Light & Planetarium Dark Mode)
    const libs = window.OpstikLibs;
    const chartsPayload = @json($charts);
    const annualMonthsPayload = @json($annualRecap['months'] ?? []);

    let allocationChart = null;
    let netWorthChart = null;
    let annualBarChart = null;

    function formatIdrShort(val) {
        if (isPrivacyOn) return 'Rp \u2022\u2022\u2022\u2022\u2022\u2022';
        const num = Number(val || 0);
        const abs = Math.abs(num);
        const sign = num < 0 ? '-' : '';
        if (abs >= 1e9) return `${sign}Rp ${(abs / 1e9).toFixed(1)}M`;
        if (abs >= 1e6) return `${sign}Rp ${(abs / 1e6).toFixed(1)}jt`;
        return `${sign}Rp ${Math.round(abs).toLocaleString('id-ID')}`;
    }

    function formatIdrFull(val) {
        if (isPrivacyOn) return 'Rp \u2022\u2022\u2022\u2022\u2022\u2022';
        const num = Number(val || 0);
        const sign = num < 0 ? '-' : '';
        return `${sign}Rp ${Math.round(Math.abs(num)).toLocaleString('id-ID')}`;
    }

    function getThemeTokens() {
        const isDark = document.documentElement.classList.contains('dark');
        return {
            isDark,
            text: isDark ? '#F1F3FA' : '#14101A',
            mutedText: isDark ? '#C8CEE6' : '#5C546A',
            grid: isDark ? 'rgba(176, 184, 212, 0.14)' : '#EFEBF4',
            surfaceBorder: isDark ? '#1B2138' : '#FFFFFF',
            emptySlice: isDark ? '#2F385C' : '#E6E0EB',
            lineStroke: isDark ? '#E24B6E' : '#8C1B3A',
            lineFill: isDark ? 'rgba(226, 75, 110, 0.16)' : 'rgba(140, 27, 58, 0.10)',
            incomeBar: isDark ? '#34D399' : '#059669',
            expenseBar: isDark ? '#FB7185' : '#E11D48',
            palette: isDark
                ? ['#5A6B9C', '#C43A5B', '#34D399', '#FBBF24', '#8B5CF6']
                : ['#1E1928', '#8C1B3A', '#059669', '#D97706', '#6D28D9'],
        };
    }

    function buildAnnualChart() {
        if (!libs || !libs.Chart) return;
        const annualCanvas = document.getElementById('finAnnualBarChart');
        if (!annualCanvas) return;

        annualBarChart?.destroy();
        const theme = getThemeTokens();
        const labels = annualMonthsPayload.map((m) => m.label);
        const incomes = annualMonthsPayload.map((m) => Number(m.income || 0));
        const expenses = annualMonthsPayload.map((m) => Number(m.expense || 0));

        annualBarChart = new libs.Chart(annualCanvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: incomes,
                        backgroundColor: theme.incomeBar,
                        borderRadius: 6,
                        maxBarThickness: 22,
                    },
                    {
                        label: 'Pengeluaran',
                        data: expenses,
                        backgroundColor: theme.expenseBar,
                        borderRadius: 6,
                        maxBarThickness: 22,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    datalabels: { display: false },
                    legend: {
                        position: 'bottom',
                        labels: { color: theme.mutedText, boxWidth: 12, font: { size: 11 } },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.dataset.label}: ${formatIdrFull(ctx.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: theme.grid },
                        ticks: {
                            color: theme.mutedText,
                            font: { size: 11 },
                            callback: (val) => formatIdrShort(val),
                        },
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: theme.mutedText, font: { size: 11 } },
                    },
                },
            },
        });
    }

    function buildFinanceCharts() {
        if (!libs || !libs.Chart) return;
        const Chart = libs.Chart;
        const theme = getThemeTokens();

        Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
        Chart.defaults.color = theme.mutedText;

        // Asset Allocation Solid Pie Chart
        allocationChart?.destroy();
        const allocCanvas = document.getElementById('finAllocationChart');
        if (allocCanvas) {
            const rawLabels = chartsPayload.asset_allocation?.labels || [];
            const rawValues = (chartsPayload.asset_allocation?.values || []).map((v) => Math.max(0, Number(v || 0)));
            const totalAlloc = rawValues.reduce((sum, v) => sum + v, 0);

            allocationChart = new Chart(allocCanvas, {
                type: 'pie',
                data: {
                    labels: totalAlloc > 0 ? rawLabels : ['Belum ada aset'],
                    datasets: [{
                        data: totalAlloc > 0 ? rawValues : [1],
                        backgroundColor: totalAlloc > 0 ? theme.palette : [theme.emptySlice],
                        borderColor: theme.surfaceBorder,
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: { color: theme.mutedText, boxWidth: 10, padding: 12, font: { size: 11 } },
                        },
                        datalabels: {
                            color: '#FFFFFF',
                            font: { weight: 'bold', size: 10 },
                            formatter: (val) => {
                                if (totalAlloc <= 0 || val <= 0) return '';
                                const pct = Math.round((val / totalAlloc) * 100);
                                return pct >= 7 ? `${pct}%` : '';
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    if (totalAlloc <= 0) return 'Belum ada data aset';
                                    return `${ctx.label}: ${formatIdrFull(ctx.parsed)}`;
                                },
                            },
                        },
                    },
                },
            });
        }

        // Net Worth Growth Line Chart
        netWorthChart?.destroy();
        const nwCanvas = document.getElementById('finNetWorthChart');
        if (nwCanvas) {
            const nwLabels = chartsPayload.net_worth_growth?.labels || [];
            const nwValues = (chartsPayload.net_worth_growth?.values || []).map((v) => Number(v || 0));

            netWorthChart = new Chart(nwCanvas, {
                type: 'line',
                data: {
                    labels: nwLabels,
                    datasets: [{
                        label: 'Net Worth',
                        data: nwValues,
                        borderColor: theme.lineStroke,
                        backgroundColor: theme.lineFill,
                        fill: true,
                        tension: 0.28,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: theme.lineStroke,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        datalabels: { display: false },
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `Net Worth: ${formatIdrFull(ctx.parsed.y)}`,
                            },
                        },
                    },
                    scales: {
                        y: {
                            grid: { color: theme.grid },
                            ticks: {
                                color: theme.mutedText,
                                font: { size: 11 },
                                callback: (val) => formatIdrShort(val),
                            },
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: theme.mutedText, font: { size: 11 } },
                        },
                    },
                },
            });
        }

        if (root?.dataset.activeTab === 'recap' || !document.querySelector('[data-fin-panel="recap"]')?.classList.contains('hidden')) {
            buildAnnualChart();
        }
    }

    buildFinanceCharts();
    window.addEventListener('opstik:theme-changed', buildFinanceCharts);
});
</script>
@endpush
