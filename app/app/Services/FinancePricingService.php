<?php

namespace App\Services;

use App\Models\FinAsset;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FinancePricingService
{
    private const CACHE_TTL_MINUTES = 20;

    private const USD_IDR_CACHE_KEY = 'fin_usd_idr_rate';

    private const USD_IDR_FALLBACK_KEY = 'fin_usd_idr_rate_last_known';

    private const DEFAULT_USD_IDR_RATE = 16000.0;

    private const TROY_OUNCE_IN_GRAMS = 31.1034768;

    /**
     * @var array<string, string>
     */
    private const COINGECKO_SYMBOL_MAP = [
        'BTC' => 'bitcoin',
        'ETH' => 'ethereum',
        'SOL' => 'solana',
        'BNB' => 'binancecoin',
        'USDT' => 'tether',
        'USDC' => 'usd-coin',
        'XRP' => 'ripple',
        'ADA' => 'cardano',
        'DOGE' => 'dogecoin',
        'TON' => 'the-open-network',
        'AVAX' => 'avalanche-2',
        'DOT' => 'polkadot',
        'MATIC' => 'matic-network',
        'POL' => 'polygon-ecosystem-token',
        'LINK' => 'chainlink',
        'SUI' => 'sui',
    ];

    public function getUsdIdrRate(bool $force = false): float
    {
        if ($force) {
            Cache::forget(self::USD_IDR_CACHE_KEY);
        } elseif (Cache::has(self::USD_IDR_CACHE_KEY)) {
            $cached = (float) Cache::get(self::USD_IDR_CACHE_KEY);
            if ($cached > 1000) {
                return $cached;
            }
        }

        // Primary provider: Twelve Data (real-time exchange rate when TWELVEDATA_API_KEY is configured)
        $twelveDataKey = trim((string) config('services.twelvedata.key', ''));
        if ($twelveDataKey !== '') {
            try {
                $response = Http::timeout(4)
                    ->acceptJson()
                    ->get('https://api.twelvedata.com/exchange_rate', [
                        'symbol' => 'USD/IDR',
                        'apikey' => $twelveDataKey,
                    ]);

                if ($response->successful()) {
                    $rate = (float) data_get($response->json(), 'rate', 0);
                    if ($rate > 1000) {
                        return $this->storeUsdIdrRate($rate);
                    }
                }
            } catch (\Throwable) {
                // Fall through to secondary provider.
            }
        }

        // Secondary provider: Yahoo Finance JSON chart endpoint (backs finance.yahoo.com/quote/USDIDR=X/)
        try {
            $response = Http::timeout(4)
                ->withHeaders(['User-Agent' => 'PortalOpsTIK/1.0'])
                ->acceptJson()
                ->get('https://query1.finance.yahoo.com/v8/finance/chart/USDIDR=X', [
                    'interval' => '1d',
                    'range' => '1d',
                ]);

            if ($response->successful()) {
                $rate = (float) data_get($response->json(), 'chart.result.0.meta.regularMarketPrice', 0);
                if ($rate > 1000) {
                    return $this->storeUsdIdrRate($rate);
                }
            }
        } catch (\Throwable) {
            // Fall through to tertiary fallback provider.
        }

        // Tertiary fallback: ExchangeRate-API (keyed via .env) or keyless open.er-api.com
        $exchangeRateKey = trim((string) config('services.exchangerate.key', ''));
        $fallbackEndpoint = $exchangeRateKey !== ''
            ? "https://v6.exchangerate-api.com/v6/{$exchangeRateKey}/latest/USD"
            : 'https://open.er-api.com/v6/latest/USD';

        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->get($fallbackEndpoint);

            if ($response->successful()) {
                $json = $response->json();
                $rate = (float) (data_get($json, 'conversion_rates.IDR') ?? data_get($json, 'rates.IDR') ?? 0);
                if ($rate > 1000) {
                    return $this->storeUsdIdrRate($rate);
                }
            }
        } catch (\Throwable) {
            // Fall through to last-known cache / static fallback.
        }

        $lastKnown = (float) Cache::get(self::USD_IDR_FALLBACK_KEY, 0);
        if ($lastKnown > 1000) {
            return $lastKnown;
        }

        return self::DEFAULT_USD_IDR_RATE;
    }

    /**
     * Sync auto-priced portfolio assets for a single user without throwing on API failures.
     *
     * @return array{synced: int, failed: int, fallback_used: bool, usd_idr_rate: float}
     */
    public function syncUserAssets(User $user, bool $force = false): array
    {
        $usdIdrRate = $this->getUsdIdrRate($force);

        $assets = FinAsset::forUser($user)
            ->where('is_auto_price', true)
            ->get();

        $synced = 0;
        $failed = 0;
        $fallbackUsed = false;

        $cryptoAssets = [];
        $yahooAssets = [];

        foreach ($assets as $asset) {
            if ($asset->type === 'crypto') {
                $coinId = $this->resolveCoinGeckoId($asset);
                if ($coinId !== null) {
                    $cryptoAssets[] = ['asset' => $asset, 'coin_id' => $coinId];
                } else {
                    $failed++;
                    $fallbackUsed = true;
                }
            } elseif (in_array($asset->type, ['stock', 'gold'], true)) {
                $yahooAssets[] = $asset;
            }
        }

        if ($cryptoAssets !== []) {
            $coinIds = array_values(array_unique(array_column($cryptoAssets, 'coin_id')));
            $prices = $this->fetchCoinGeckoPrices($coinIds, $force);

            foreach ($cryptoAssets as $entry) {
                /** @var FinAsset $asset */
                $asset = $entry['asset'];
                $coinId = $entry['coin_id'];
                $coinPrices = $prices[$coinId] ?? null;

                if (! is_array($coinPrices)) {
                    $failed++;
                    $fallbackUsed = true;
                    continue;
                }

                $assetCurrency = strtoupper((string) ($asset->currency ?: 'IDR'));
                $price = null;

                if ($assetCurrency === 'USD') {
                    if (isset($coinPrices['usd']) && (float) $coinPrices['usd'] > 0) {
                        $price = (float) $coinPrices['usd'];
                    } elseif (isset($coinPrices['idr']) && (float) $coinPrices['idr'] > 0) {
                        $price = (float) $coinPrices['idr'] / $usdIdrRate;
                    }
                } else {
                    if (isset($coinPrices['idr']) && (float) $coinPrices['idr'] > 0) {
                        $price = (float) $coinPrices['idr'];
                    } elseif (isset($coinPrices['usd']) && (float) $coinPrices['usd'] > 0) {
                        $price = (float) $coinPrices['usd'] * $usdIdrRate;
                    }
                }

                if ($price !== null && $price > 0) {
                    $asset->current_price = round($price, 4);
                    $asset->last_synced_at = now();
                    $asset->save();
                    $synced++;
                } else {
                    $failed++;
                    $fallbackUsed = true;
                }
            }
        }

        foreach ($yahooAssets as $asset) {
            $price = $this->fetchYahooAssetPrice($asset, $usdIdrRate, $force);

            if ($price !== null && $price > 0) {
                $asset->current_price = round($price, 4);
                $asset->last_synced_at = now();
                $asset->save();
                $synced++;
            } else {
                $failed++;
                $fallbackUsed = true;
            }
        }

        return [
            'synced' => $synced,
            'failed' => $failed,
            'fallback_used' => $fallbackUsed,
            'usd_idr_rate' => $usdIdrRate,
        ];
    }

    /**
     * @return array{
     *     unit_price_idr: float,
     *     avg_buy_price_idr: float,
     *     total_value_idr: float,
     *     cost_basis_idr: float,
     *     unrealized_pnl_idr: float,
     *     unrealized_pnl_pct: float
     * }
     */
    public function calculateAssetValuation(FinAsset $asset, float $usdIdrRate): array
    {
        $quantity = (float) $asset->quantity;
        $avgBuy = (float) $asset->avg_buy_price;
        $currentPrice = (float) $asset->current_price;

        $unitPriceIdr = $this->convertToIdr($currentPrice, (string) $asset->currency, $usdIdrRate);
        $avgBuyIdr = $this->convertToIdr($avgBuy, (string) $asset->currency, $usdIdrRate);

        $totalValueIdr = round($quantity * $unitPriceIdr, 2);
        $costBasisIdr = round($quantity * $avgBuyIdr, 2);
        $unrealizedPnlIdr = round($totalValueIdr - $costBasisIdr, 2);
        $unrealizedPnlPct = $costBasisIdr > 0
            ? round(($unrealizedPnlIdr / $costBasisIdr) * 100, 2)
            : 0.0;

        return [
            'unit_price_idr' => round($unitPriceIdr, 2),
            'avg_buy_price_idr' => round($avgBuyIdr, 2),
            'total_value_idr' => $totalValueIdr,
            'cost_basis_idr' => $costBasisIdr,
            'unrealized_pnl_idr' => $unrealizedPnlIdr,
            'unrealized_pnl_pct' => $unrealizedPnlPct,
        ];
    }

    public function convertToIdr(float $amount, string $currency, float $usdIdrRate): float
    {
        if (strtoupper(trim($currency)) === 'USD') {
            return $amount * $usdIdrRate;
        }

        return $amount;
    }

    public function resolveCoinGeckoId(FinAsset $asset): ?string
    {
        $explicit = strtolower(trim((string) $asset->coingecko_id));
        if ($explicit !== '') {
            return preg_match('/^[a-z0-9\-]+$/', $explicit) === 1 ? $explicit : null;
        }

        $symbol = strtoupper(trim((string) $asset->symbol));
        if ($symbol === '') {
            return null;
        }

        $resolved = self::COINGECKO_SYMBOL_MAP[$symbol] ?? strtolower($symbol);

        return preg_match('/^[a-z0-9\-]+$/', $resolved) === 1 ? $resolved : null;
    }

    private function storeUsdIdrRate(float $rate): float
    {
        $ttl = max(1, min(60, (int) config('services.twelvedata.cache_minutes', self::CACHE_TTL_MINUTES)));
        Cache::put(self::USD_IDR_CACHE_KEY, $rate, now()->addMinutes($ttl));
        Cache::put(self::USD_IDR_FALLBACK_KEY, $rate, now()->addDays(30));

        return $rate;
    }

    /**
     * @param  list<string>  $coinIds
     * @return array<string, array<string, mixed>>
     */
    private function fetchCoinGeckoPrices(array $coinIds, bool $force): array
    {
        $coinIds = array_values(array_unique(array_filter(
            array_map(static fn (string $id): string => strtolower(trim($id)), $coinIds),
            static fn (string $id): bool => preg_match('/^[a-z0-9\-]+$/', $id) === 1
        )));

        if ($coinIds === []) {
            return [];
        }

        sort($coinIds);
        $cacheKey = 'fin_cg_prices:'.md5(implode(',', $coinIds));

        if ($force) {
            Cache::forget($cacheKey);
        } elseif (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        try {
            $response = Http::timeout(4)
                ->acceptJson()
                ->get('https://api.coingecko.com/api/v3/simple/price', [
                    'ids' => implode(',', array_map('urlencode', $coinIds)),
                    'vs_currencies' => 'idr,usd',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data) && $data !== []) {
                    Cache::put($cacheKey, $data, now()->addMinutes(self::CACHE_TTL_MINUTES));

                    return $data;
                }
            }
        } catch (\Throwable) {
            // Keep existing DB prices when CoinGecko is unreachable.
        }

        return [];
    }

    private function fetchYahooAssetPrice(FinAsset $asset, float $usdIdrRate, bool $force): ?float
    {
        $yahooSymbol = $this->resolveYahooSymbol($asset);
        if ($yahooSymbol === null) {
            return null;
        }

        $cacheKey = 'fin_yf_price:'.md5($yahooSymbol);
        if ($force) {
            Cache::forget($cacheKey);
        }

        $quote = Cache::get($cacheKey);
        if (! is_array($quote)) {
            if (preg_match('/^[A-Za-z0-9.\-=]+$/', $yahooSymbol) !== 1) {
                return null;
            }

            try {
                $response = Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'PortalOpsTIK/1.0'])
                    ->acceptJson()
                    ->get('https://query1.finance.yahoo.com/v8/finance/chart/'.urlencode($yahooSymbol), [
                        'interval' => '1d',
                        'range' => '1d',
                    ]);

                if ($response->successful()) {
                    $meta = data_get($response->json(), 'chart.result.0.meta');
                    $rawPrice = (float) data_get($meta, 'regularMarketPrice', 0);
                    $quoteCurrency = strtoupper((string) data_get($meta, 'currency', 'USD'));

                    if ($rawPrice > 0) {
                        $quote = [
                            'price' => $rawPrice,
                            'currency' => $quoteCurrency,
                        ];
                        Cache::put($cacheKey, $quote, now()->addMinutes(self::CACHE_TTL_MINUTES));
                    }
                }
            } catch (\Throwable) {
                return null;
            }
        }

        if (! is_array($quote) || ! isset($quote['price']) || (float) $quote['price'] <= 0) {
            return null;
        }

        $marketPrice = (float) $quote['price'];
        $marketCurrency = strtoupper((string) ($quote['currency'] ?? 'USD'));
        $assetCurrency = strtoupper((string) ($asset->currency ?: 'IDR'));

        // GC=F is quoted in USD per troy ounce; convert to per-gram when stored in IDR for Indonesian gold holdings.
        if ($asset->type === 'gold' && $yahooSymbol === 'GC=F' && $assetCurrency === 'IDR') {
            return ($marketPrice / self::TROY_OUNCE_IN_GRAMS) * $usdIdrRate;
        }

        if ($marketCurrency === $assetCurrency) {
            return $marketPrice;
        }

        if ($marketCurrency === 'USD' && $assetCurrency === 'IDR') {
            return $marketPrice * $usdIdrRate;
        }

        if ($marketCurrency === 'IDR' && $assetCurrency === 'USD') {
            return $marketPrice / $usdIdrRate;
        }

        return $marketPrice;
    }

    private function resolveYahooSymbol(FinAsset $asset): ?string
    {
        $raw = strtoupper(trim((string) $asset->symbol));

        if ($asset->type === 'gold') {
            $resolved = ($raw === '' || in_array($raw, ['XAU', 'GOLD', 'EMAS', 'LM', 'ANTAM', 'GC=F'], true))
                ? 'GC=F'
                : $raw;
        } else {
            if ($raw === '') {
                return null;
            }

            $assetCurrency = strtoupper((string) ($asset->currency ?: 'IDR'));
            $resolved = ($assetCurrency === 'IDR' && ! str_contains($raw, '.') && ! str_contains($raw, '='))
                ? $raw.'.JK'
                : $raw;
        }

        if (
            $resolved === ''
            || str_contains($resolved, '..')
            || str_starts_with($resolved, '.')
            || str_ends_with($resolved, '.')
            || preg_match('/^[A-Za-z0-9.\-=]+$/', $resolved) !== 1
        ) {
            return null;
        }

        return $resolved;
    }
}
