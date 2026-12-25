<?php

namespace App\Services;

use App\Models\FinAccount;
use App\Models\FinAsset;
use App\Models\FinLiability;
use App\Models\FinSetting;
use App\Models\FinSnapshot;
use App\Models\FinTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FinanceRecapService
{
    public function __construct(
        private readonly FinancePricingService $pricingService,
    ) {}

    /**
     * Build the full Command Center dashboard, charts, monthly recap, and annual recap payload for a user.
     *
     * @return array<string, mixed>
     */
    public function buildDashboardData(User $user, int $recapMonth, int $recapYear): array
    {
        $usdIdrRate = $this->pricingService->getUsdIdrRate();
        $setting = FinSetting::forUser($user)->first();

        $accounts = FinAccount::forUser($user)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $assets = FinAsset::forUser($user)
            ->with('account:id,name,currency')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $liabilities = FinLiability::forUser($user)
            ->orderByDesc('remaining_amount')
            ->orderBy('name')
            ->get();

        $snapshots = FinSnapshot::forUser($user)
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $totalLiquid = $this->sumLiquidAccountsIdr($accounts, $usdIdrRate);
        [$assetValuations, $assetTotalsByType, $totalPortfolioValue, $valuedAssetsList] = $this->evaluateAssets(
            $assets,
            $usdIdrRate
        );

        $totalAssetsValue = round($totalLiquid + $totalPortfolioValue, 2);
        $totalLiabilities = round((float) $liabilities->sum('remaining_amount'), 2);
        $netWorth = round($totalAssetsValue - $totalLiabilities, 2);

        $now = now();
        [$monthIncome, $monthExpense] = $this->sumMonthCashflow($user, $now->year, $now->month);
        $monthNetCashflow = round($monthIncome - $monthExpense, 2);
        $savingsRate = $monthIncome > 0
            ? round((($monthIncome - $monthExpense) / $monthIncome) * 100, 1)
            : 0.0;

        $avgMonthlyExpense = $this->calculateAverageMonthlyExpense($user, $now);
        $emergencyRunwayMonths = $avgMonthlyExpense > 0
            ? round($totalLiquid / $avgMonthlyExpense, 1)
            : 0.0;

        $kpis = [
            'net_worth' => $netWorth,
            'total_liquid' => round($totalLiquid, 2),
            'total_portfolio_value' => round($totalPortfolioValue, 2),
            'total_assets_value' => $totalAssetsValue,
            'total_liabilities' => $totalLiabilities,
            'month_income' => round($monthIncome, 2),
            'month_expense' => round($monthExpense, 2),
            'month_net_cashflow' => $monthNetCashflow,
            'savings_rate' => $savingsRate,
            'emergency_runway_months' => $emergencyRunwayMonths,
            'avg_monthly_expense' => round($avgMonthlyExpense, 2),
        ];

        $charts = [
            'asset_allocation' => $this->buildAssetAllocationChart($totalLiquid, $assetTotalsByType, $totalAssetsValue),
            'net_worth_growth' => $this->buildNetWorthGrowthChart($snapshots, $totalAssetsValue, $totalLiabilities, $netWorth, $now),
        ];

        $monthlyRecap = $this->buildMonthlyRecap($user, $recapMonth, $recapYear, $setting);
        $annualRecap = $this->buildAnnualRecap($user, $recapYear, $snapshots, $netWorth, $valuedAssetsList, $now);
        $dailyInsight = $this->dailyInsight($savingsRate);

        return [
            'setting' => $setting,
            'accounts' => $accounts,
            'assets' => $assets,
            'assetValuations' => $assetValuations,
            'liabilities' => $liabilities,
            'snapshots' => $snapshots,
            'usdIdrRate' => $usdIdrRate,
            'kpis' => $kpis,
            'charts' => $charts,
            'monthlyRecap' => $monthlyRecap,
            'annualRecap' => $annualRecap,
            'dailyInsight' => $dailyInsight,
        ];
    }

    public function captureMonthlySnapshot(User $user): FinSnapshot
    {
        $now = now();
        $usdIdrRate = $this->pricingService->getUsdIdrRate();

        $accounts = FinAccount::forUser($user)->get();
        $assets = FinAsset::forUser($user)->get();
        $liabilities = FinLiability::forUser($user)->get();

        $totalLiquid = $this->sumLiquidAccountsIdr($accounts, $usdIdrRate);
        [, , $totalPortfolioValue] = $this->evaluateAssets($assets, $usdIdrRate);

        $totalAssets = round($totalLiquid + $totalPortfolioValue, 2);
        $totalLiabilities = round((float) $liabilities->sum('remaining_amount'), 2);
        $netWorth = round($totalAssets - $totalLiabilities, 2);

        [$monthIncome, $monthExpense] = $this->sumMonthCashflow($user, $now->year, $now->month);

        $snapshot = FinSnapshot::query()->firstOrNew([
            'user_id' => $user->id,
            'year' => $now->year,
            'month' => $now->month,
        ]);

        $snapshot->user_id = $user->id;
        $snapshot->year = $now->year;
        $snapshot->month = $now->month;
        $snapshot->recorded_at = $now->toDateString();
        $snapshot->total_assets = $totalAssets;
        $snapshot->total_liabilities = $totalLiabilities;
        $snapshot->net_worth = $netWorth;
        $snapshot->total_income = round($monthIncome, 2);
        $snapshot->total_expense = round($monthExpense, 2);
        $snapshot->save();

        return $snapshot;
    }

    /**
     * Deterministic daily Indonesian financial insight based on date and savings rate.
     *
     * @return array{title: string, message: string, tone: string}
     */
    public function dailyInsight(float $savingsRate): array
    {
        $lowSavingsInsights = [
            [
                'title' => 'Jaga Arus Kas Dulu',
                'message' => 'Bulan ini pengeluaran masih rapet sama pemasukan. Coba pisahin pos wajib dan jajan di awal gajian biar tabungan nggak cuma nunggu sisa.',
                'tone' => 'amber',
            ],
            [
                'title' => 'Audit Bocor Halus',
                'message' => 'Transaksi kecil yang rutin sering lebih kerasa daripada belanja besar. Cek 3 kategori pengeluaran terbesar bulan ini buat dapet ruang napas baru.',
                'tone' => 'amber',
            ],
            [
                'title' => 'Prioritaskan Dana Darurat',
                'message' => 'Sebelum ngejar return investasi tinggi, pastikan dana likuid minimal cukup 3–6 bulan biaya hidup biar portofolio nggak terpaksa dijual pas butuh cepat.',
                'tone' => 'amber',
            ],
        ];

        $steadySavingsInsights = [
            [
                'title' => 'Ritme Cashflow Sehat',
                'message' => 'Savings rate kamu udah di jalur aman. Pertahankan alokasi rutin ke aset produktif tiap bulan dengan strategi cicil berkala (DCA) biar nggak kepancing FOMO.',
                'tone' => 'slate',
            ],
            [
                'title' => 'Seimbangkan Likuid & Investasi',
                'message' => 'Uang dingin yang terparkir rapi bikin keputusan investasi lebih tenang. Pastikan porsi saham, emas, dan kripto masih sesuai profil risiko kamu.',
                'tone' => 'slate',
            ],
            [
                'title' => 'Konsisten Lebih Penting dari Timing',
                'message' => 'Nggak perlu nunggu momen paling sempurna buat nabung atau nambah aset—konsistensi bulanan biasanya menang jauh dalam jangka panjang.',
                'tone' => 'slate',
            ],
        ];

        $strongSavingsInsights = [
            [
                'title' => 'Surplus Kuat, Saatnya Optimasi',
                'message' => 'Savings rate kamu di atas 30%—keren! Manfaatkan surplus bulan ini buat mempertebal aset produktif atau mempercepat pelunasan kewajiban berbunga tinggi.',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Efek Compounding Bekerja',
                'message' => 'Disiplin menahan gaya hidup di bawah kapasitas penghasilan adalah mesin kekayaan tercepat. Biarkan aset bertumbuh tanpa sering diotak-atik.',
                'tone' => 'emerald',
            ],
            [
                'title' => 'Rebalancing Berkala',
                'message' => 'Kalau salah satu kelas aset naik terlalu tinggi dibanding target alokasi awal, pertimbangkan rebalancing pelan-pelan supaya risiko portofolio tetap terjaga.',
                'tone' => 'emerald',
            ],
        ];

        if ($savingsRate < 10) {
            $pool = $lowSavingsInsights;
        } elseif ($savingsRate < 30) {
            $pool = $steadySavingsInsights;
        } else {
            $pool = $strongSavingsInsights;
        }

        $index = now()->dayOfYear % count($pool);

        return $pool[$index];
    }

    /**
     * @param  Collection<int, FinAccount>  $accounts
     */
    private function sumLiquidAccountsIdr(Collection $accounts, float $usdIdrRate): float
    {
        $total = 0.0;
        foreach ($accounts as $account) {
            $total += $this->pricingService->convertToIdr(
                (float) $account->current_balance,
                (string) $account->currency,
                $usdIdrRate
            );
        }

        return round($total, 2);
    }

    /**
     * @param  Collection<int, FinAsset>  $assets
     * @return array{
     *     0: array<int, array<string, float>>,
     *     1: array<string, float>,
     *     2: float,
     *     3: list<array<string, mixed>>
     * }
     */
    private function evaluateAssets(Collection $assets, float $usdIdrRate): array
    {
        $valuations = [];
        $totalsByType = [
            'crypto' => 0.0,
            'stock' => 0.0,
            'gold' => 0.0,
            'property' => 0.0,
            'other' => 0.0,
        ];
        $totalPortfolioValue = 0.0;
        $valuedAssetsList = [];

        foreach ($assets as $asset) {
            $val = $this->pricingService->calculateAssetValuation($asset, $usdIdrRate);
            $valuations[$asset->id] = $val;
            $asset->setAttribute('valuation', $val);

            $type = array_key_exists($asset->type, $totalsByType) ? $asset->type : 'other';
            $totalsByType[$type] += $val['total_value_idr'];
            $totalPortfolioValue += $val['total_value_idr'];

            $valuedAssetsList[] = [
                'id' => $asset->id,
                'name' => $asset->name,
                'symbol' => $asset->symbol,
                'type' => $asset->type,
                'total_value_idr' => $val['total_value_idr'],
                'unrealized_pnl_idr' => $val['unrealized_pnl_idr'],
                'unrealized_pnl_pct' => $val['unrealized_pnl_pct'],
            ];
        }

        return [$valuations, $totalsByType, round($totalPortfolioValue, 2), $valuedAssetsList];
    }

    /**
     * Transfers MUST NEVER be counted as income or expense.
     *
     * @return array{0: float, 1: float}
     */
    private function sumMonthCashflow(User $user, int $year, int $month): array
    {
        $rows = FinTransaction::forUser($user)
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $month)
            ->whereIn('type', ['income', 'expense'])
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return [
            round((float) ($rows['income'] ?? 0), 2),
            round((float) ($rows['expense'] ?? 0), 2),
        ];
    }

    private function calculateAverageMonthlyExpense(User $user, Carbon $referenceDate): float
    {
        $start = $referenceDate->copy()->subMonths(2)->startOfMonth()->toDateString();
        $end = $referenceDate->copy()->endOfMonth()->toDateString();

        $expenses = FinTransaction::forUser($user)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$start, $end])
            ->get(['transaction_date', 'amount']);

        if ($expenses->isEmpty()) {
            return 0.0;
        }

        $monthlyTotals = [];
        foreach ($expenses as $tx) {
            $key = $tx->transaction_date?->format('Y-m') ?? 'unknown';
            $monthlyTotals[$key] = ($monthlyTotals[$key] ?? 0.0) + (float) $tx->amount;
        }

        $activeMonths = array_filter($monthlyTotals, fn (float $total): bool => $total > 0);
        if ($activeMonths === []) {
            return 0.0;
        }

        return round(array_sum($activeMonths) / count($activeMonths), 2);
    }

    /**
     * @param  array<string, float>  $assetTotalsByType
     * @return array<string, mixed>
     */
    private function buildAssetAllocationChart(
        float $totalLiquid,
        array $assetTotalsByType,
        float $totalAssetsValue,
    ): array {
        $buckets = [
            'Liquid' => round($totalLiquid, 2),
            'Crypto' => round($assetTotalsByType['crypto'], 2),
            'Saham' => round($assetTotalsByType['stock'], 2),
            'Emas' => round($assetTotalsByType['gold'], 2),
            'Properti/Lainnya' => round($assetTotalsByType['property'] + $assetTotalsByType['other'], 2),
        ];

        $items = [];
        foreach ($buckets as $label => $value) {
            $pct = $totalAssetsValue > 0 ? round(($value / $totalAssetsValue) * 100, 1) : 0.0;
            $items[] = [
                'label' => $label,
                'value' => $value,
                'percentage' => $pct,
            ];
        }

        return [
            'labels' => array_keys($buckets),
            'values' => array_values($buckets),
            'items' => $items,
        ];
    }

    /**
     * @param  Collection<int, FinSnapshot>  $snapshots
     * @return array<string, mixed>
     */
    private function buildNetWorthGrowthChart(
        Collection $snapshots,
        float $liveAssets,
        float $liveLiabilities,
        float $liveNetWorth,
        Carbon $now,
    ): array {
        $shortMonths = $this->shortMonthLabels();
        $points = [];

        foreach ($snapshots as $snap) {
            $key = sprintf('%04d-%02d', $snap->year, $snap->month);
            $points[$key] = [
                'label' => ($shortMonths[$snap->month] ?? (string) $snap->month).' '.$snap->year,
                'net_worth' => round((float) $snap->net_worth, 2),
                'assets' => round((float) $snap->total_assets, 2),
                'liabilities' => round((float) $snap->total_liabilities, 2),
            ];
        }

        $currentKey = sprintf('%04d-%02d', $now->year, $now->month);
        $points[$currentKey] = [
            'label' => ($shortMonths[$now->month] ?? (string) $now->month).' '.$now->year,
            'net_worth' => $liveNetWorth,
            'assets' => $liveAssets,
            'liabilities' => $liveLiabilities,
        ];

        ksort($points);

        return [
            'labels' => array_column($points, 'label'),
            'values' => array_column($points, 'net_worth'),
            'assets' => array_column($points, 'assets'),
            'liabilities' => array_column($points, 'liabilities'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildMonthlyRecap(
        User $user,
        int $month,
        int $year,
        ?FinSetting $setting,
    ): array {
        $bulanMap = config('opstik.bulan', []);
        [$income, $expense] = $this->sumMonthCashflow($user, $year, $month);

        $prevDate = Carbon::create($year, $month, 1)->subMonth();
        [$prevIncome, $prevExpense] = $this->sumMonthCashflow($user, $prevDate->year, $prevDate->month);

        $transactions = FinTransaction::forUser($user)
            ->whereYear('transaction_date', $year)
            ->whereMonth('transaction_date', $month)
            ->whereIn('type', ['income', 'expense'])
            ->get(['type', 'category', 'amount']);

        $expenseGroups = [];
        $incomeGroups = [];
        foreach ($transactions as $tx) {
            $cat = trim((string) $tx->category) !== '' ? $tx->category : 'Lainnya';
            if ($tx->type === 'expense') {
                $expenseGroups[$cat] = ($expenseGroups[$cat] ?? 0.0) + (float) $tx->amount;
            } elseif ($tx->type === 'income') {
                $incomeGroups[$cat] = ($incomeGroups[$cat] ?? 0.0) + (float) $tx->amount;
            }
        }

        arsort($expenseGroups);
        arsort($incomeGroups);

        $expenseByCategory = [];
        foreach ($expenseGroups as $cat => $amt) {
            $expenseByCategory[] = [
                'category' => $cat,
                'amount' => round($amt, 2),
                'percentage' => $expense > 0 ? round(($amt / $expense) * 100, 1) : 0.0,
            ];
        }

        $incomeByCategory = [];
        foreach ($incomeGroups as $cat => $amt) {
            $incomeByCategory[] = [
                'category' => $cat,
                'amount' => round($amt, 2),
                'percentage' => $income > 0 ? round(($amt / $income) * 100, 1) : 0.0,
            ];
        }

        $netSavings = round($income - $expense, 2);
        $savingsRate = $income > 0 ? round(($netSavings / $income) * 100, 1) : 0.0;

        $budgetTarget = round((float) ($setting?->monthly_budget_target ?? 0), 2);
        $budgetUsedPct = $budgetTarget > 0 ? round(($expense / $budgetTarget) * 100, 1) : 0.0;

        return [
            'month' => $month,
            'year' => $year,
            'month_name' => $bulanMap[$month] ?? (string) $month,
            'income' => $income,
            'expense' => $expense,
            'net_savings' => $netSavings,
            'savings_rate' => $savingsRate,
            'budget_target' => $budgetTarget,
            'budget_used_pct' => $budgetUsedPct,
            'prev_income' => $prevIncome,
            'prev_expense' => $prevExpense,
            'income_delta_pct' => $this->percentDelta($income, $prevIncome),
            'expense_delta_pct' => $this->percentDelta($expense, $prevExpense),
            'expense_by_category' => $expenseByCategory,
            'income_by_category' => $incomeByCategory,
        ];
    }

    /**
     * @param  Collection<int, FinSnapshot>  $snapshots
     * @param  list<array<string, mixed>>  $valuedAssetsList
     * @return array<string, mixed>
     */
    private function buildAnnualRecap(
        User $user,
        int $year,
        Collection $snapshots,
        float $liveNetWorth,
        array $valuedAssetsList,
        Carbon $now,
    ): array {
        $shortMonths = $this->shortMonthLabels();

        $transactions = FinTransaction::forUser($user)
            ->whereYear('transaction_date', $year)
            ->whereIn('type', ['income', 'expense'])
            ->get(['type', 'amount', 'transaction_date']);

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyData[$m] = [
                'month' => $m,
                'label' => $shortMonths[$m],
                'income' => 0.0,
                'expense' => 0.0,
                'savings' => 0.0,
            ];
        }

        foreach ($transactions as $tx) {
            if (! $tx->transaction_date) {
                continue;
            }
            $m = (int) $tx->transaction_date->month;
            if (! isset($monthlyData[$m])) {
                continue;
            }
            if ($tx->type === 'income') {
                $monthlyData[$m]['income'] += (float) $tx->amount;
            } elseif ($tx->type === 'expense') {
                $monthlyData[$m]['expense'] += (float) $tx->amount;
            }
        }

        $totalIncome = 0.0;
        $totalExpense = 0.0;
        foreach ($monthlyData as $m => $row) {
            $inc = round($row['income'], 2);
            $exp = round($row['expense'], 2);
            $monthlyData[$m]['income'] = $inc;
            $monthlyData[$m]['expense'] = $exp;
            $monthlyData[$m]['savings'] = round($inc - $exp, 2);
            $totalIncome += $inc;
            $totalExpense += $exp;
        }

        $yearSnapshots = $snapshots
            ->where('year', $year)
            ->sortBy('month')
            ->values();

        $netWorthStart = $yearSnapshots->isNotEmpty()
            ? round((float) $yearSnapshots->first()->net_worth, 2)
            : 0.0;

        if ($year === $now->year) {
            $netWorthEnd = $liveNetWorth;
        } elseif ($yearSnapshots->isNotEmpty()) {
            $netWorthEnd = round((float) $yearSnapshots->last()->net_worth, 2);
        } else {
            $netWorthEnd = 0.0;
        }

        $netWorthGrowthAmount = round($netWorthEnd - $netWorthStart, 2);
        $netWorthGrowthPct = abs($netWorthStart) > 0
            ? round(($netWorthGrowthAmount / abs($netWorthStart)) * 100, 1)
            : 0.0;

        $bestAsset = null;
        $worstAsset = null;
        if ($valuedAssetsList !== []) {
            $sorted = $valuedAssetsList;
            usort($sorted, fn (array $a, array $b): int => $b['unrealized_pnl_pct'] <=> $a['unrealized_pnl_pct']);
            $bestAsset = $sorted[0];
            $worstAsset = count($sorted) > 1 ? $sorted[count($sorted) - 1] : null;
        }

        return [
            'year' => $year,
            'months' => array_values($monthlyData),
            'total_income' => round($totalIncome, 2),
            'total_expense' => round($totalExpense, 2),
            'total_savings' => round($totalIncome - $totalExpense, 2),
            'net_worth_start' => $netWorthStart,
            'net_worth_end' => $netWorthEnd,
            'net_worth_growth_amount' => $netWorthGrowthAmount,
            'net_worth_growth_pct' => $netWorthGrowthPct,
            'best_asset' => $bestAsset,
            'worst_asset' => $worstAsset,
        ];
    }

    private function percentDelta(float $current, float $previous): float
    {
        if ($previous > 0) {
            return round((($current - $previous) / $previous) * 100, 1);
        }

        return $current > 0 ? 100.0 : 0.0;
    }

    /**
     * @return array<int, string>
     */
    private function shortMonthLabels(): array
    {
        return [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
    }
}
