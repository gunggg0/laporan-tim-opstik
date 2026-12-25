<?php

namespace App\Services;

use App\Models\FinAsset;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FinancePricingService
{
    private const DEFAULT_CACHE_TTL_MINUTES = 5;

    private const USD_IDR_CACHE_KEY = 'fin_usd_idr_rate';

    private const USD_IDR_FALLBACK_KEY = 'fin_usd_idr_rate_last_known';

    private const FAWAZ_USD_CACHE_KEY = 'fin_fawaz_usd_rates';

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

    /**
     * @var list<string>
     */
    private const GOLD_SYMBOLS = ['XAU', 'GOLD', 'EMAS', 'LM', 'ANTAM', 'GC=F'];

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

        // 1. Optional high-frequency provider: Twelve Data (only when TWELVEDATA_API_KEY is set)
        $twelveDataKey = trim((string) config('services.twelvedata.key', ''));
        if ($twelveDataKey !== '') {
            try {
                $response = $this->httpClient()->get('https://api.twelvedata.com/exchange_rate', [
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
                // Fall through to free providers.
            }
        }

        // 2. Primary free real-time provider (no API key required): Yahoo Finance USDIDR=X
        $yahooQuote = $this->fetchYahooSymbolQuote('USDIDR=X', $force);
        if ($yahooQuote !== null && (float) ($yahooQuote['price'] ?? 0) > 1000) {
            return $this->storeUsdIdrRate((float) $yahooQuote['price']);
        }

        // 3. Secondary free CDN provider (zero rate limit): Fawazahmed0 Currency API (jsDelivr + Pages mirror)
        $fawazRates = $this->fetchFawazUsdRates($force);
        $fawazIdr = (float) ($fawazRates['idr'] ?? 0);
        if ($fawazIdr > 1000) {
            return $this->storeUsdIdrRate($fawazIdr);
        }

        // 4. Tertiary fallback: ExchangeRate-API (keyed via .env) or keyless open.er-api.com
        $exchangeRateKey = trim((string) config('services.exchangerate.key', ''));
        $fallbackEndpoint = $exchangeRateKey !== ''
            ? "https://v6.exchangerate-api.com/v6/{$exchangeRateKey}/latest/USD"
            : 'https://open.er-api.com/v6/latest/USD';

        try {
            $response = $this->httpClient()->get($fallbackEndpoint);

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

        $pendingCoinGecko = [];

        foreach ($assets as $asset) {
            if ($this->isGoldAsset($asset)) {
                $price = $this->fetchGoldAssetPrice($asset, $usdIdrRate, $force);
                if ($this->applyUpdatedAssetPrice($asset, $price)) {
                    $synced++;
                } else {
                    $failed++;
                    $fallbackUsed = true;
                }

                continue;
            }

            if ($asset->type === 'crypto') {
                $cachedOrFast = $this->fetchFastCryptoPrice($asset, $usdIdrRate, $force);
                if ($cachedOrFast !== null && $cachedOrFast > 0) {
                    $this->applyUpdatedAssetPrice($asset, $cachedOrFast);
                    $synced++;
                    continue;
                }

                $coinId = $this->resolveCoinGeckoId($asset);
                if ($coinId !== null) {
                    $pendingCoinGecko[] = ['asset' => $asset, 'coin_id' => $coinId];
                } else {
                    $failed++;
                    $fallbackUsed = true;
                }

                continue;
            }

            if ($asset->type === 'stock') {
                $price = $this->fetchYahooStockPrice($asset, $usdIdrRate, $force);
                if ($this->applyUpdatedAssetPrice($asset, $price)) {
                    $synced++;
                } else {
                    $failed++;
                    $fallbackUsed = true;
                }
            }
        }

        if ($pendingCoinGecko !== []) {
            $coinIds = array_values(array_unique(array_column($pendingCoinGecko, 'coin_id')));
            $prices = $this->fetchCoinGeckoPrices($coinIds, $force);

            foreach ($pendingCoinGecko as $entry) {
                /** @var FinAsset $asset */
                $asset = $entry['asset'];
                $coinId = $entry['coin_id'];
                $coinPrices = $prices[$coinId] ?? null;

                $price = null;
                if (is_array($coinPrices)) {
                    $usdVal = isset($coinPrices['usd']) && (float) $coinPrices['usd'] > 0 ? (float) $coinPrices['usd'] : null;
                    $idrVal = isset($coinPrices['idr']) && (float) $coinPrices['idr'] > 0 ? (float) $coinPrices['idr'] : null;

                    if ($usdVal !== null || $idrVal !== null) {
                        $this->storeCryptoQuoteCache($asset, [
                            'usd' => $usdVal ?? ($idrVal / max(1.0, $usdIdrRate)),
                            'idr' => $idrVal,
                        ]);
                    }

                    if ($asset->currency === 'USD' && $usdVal !== null) {
                        $price = $usdVal;
                    } elseif ($asset->currency === 'IDR' && $idrVal !== null) {
                        $price = $idrVal;
                    } elseif ($usdVal !== null) {
                        $price = $usdVal * $usdIdrRate;
                    }
                }

                if ($this->applyUpdatedAssetPrice($asset, $price)) {
                    $synced++;
                } else {
                    $failed++;
                    $fallbackUsed = true;
                }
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
        if (
            $explicit !== ''
            && ! in_array($explicit, ['-', '--', '—', 'none', 'null', 'na', 'n/a'], true)
            && preg_match('/^[a-z0-9][a-z0-9\-]*$/', $explicit) === 1
        ) {
            return $explicit;
        }

        $symbol = strtoupper(trim((string) $asset->symbol));
        if ($symbol === '') {
            return null;
        }

        $resolved = self::COINGECKO_SYMBOL_MAP[$symbol] ?? strtolower($symbol);

        return preg_match('/^[a-z0-9][a-z0-9\-]*$/', $resolved) === 1 ? $resolved : null;
    }

    private function cacheTtlMinutes(): int
    {
        return max(1, min(60, (int) config('services.twelvedata.cache_minutes', self::DEFAULT_CACHE_TTL_MINUTES)));
    }

    private function httpClient(int $timeoutSeconds = 4): PendingRequest
    {
        $client = Http::timeout($timeoutSeconds)
            ->acceptJson()
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) PortalOpsTIK/1.0']);

        $caPath = $this->resolveCaBundlePath();
        if ($caPath !== null) {
            $client = $client->withOptions(['verify' => $caPath]);
        }

        return $client;
    }

    private function resolveCaBundlePath(): ?string
    {
        foreach (['curl.cainfo', 'openssl.cafile'] as $iniKey) {
            $val = trim((string) ini_get($iniKey));
            if ($val !== '' && is_file($val) && is_readable($val)) {
                return null;
            }
        }

        $certLocations = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : [];
        $defaultCertFile = (string) ($certLocations['default_cert_file'] ?? '');
        if ($defaultCertFile !== '' && is_file($defaultCertFile) && is_readable($defaultCertFile)) {
            return null;
        }

        $candidates = [
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
            'C:\\Windows\\System32\\curl-ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function storeUsdIdrRate(float $rate): float
    {
        Cache::put(self::USD_IDR_CACHE_KEY, $rate, now()->addMinutes($this->cacheTtlMinutes()));
        Cache::put(self::USD_IDR_FALLBACK_KEY, $rate, now()->addDays(30));

        return $rate;
    }

    private function applyUpdatedAssetPrice(FinAsset $asset, ?float $price): bool
    {
        if ($price === null || $price <= 0) {
            return false;
        }

        $asset->current_price = round($price, 4);
        $asset->last_synced_at = now();
        $asset->save();

        return true;
    }

    private function isGoldAsset(FinAsset $asset): bool
    {
        if ($asset->type === 'gold') {
            return true;
        }

        $symbol = strtoupper(trim((string) $asset->symbol));

        return in_array($symbol, self::GOLD_SYMBOLS, true);
    }

    private function fetchGoldAssetPrice(FinAsset $asset, float $usdIdrRate, bool $force): ?float
    {
        $yahooSymbol = $this->resolveYahooSymbol($asset) ?? 'GC=F';
        $quote = $this->fetchYahooSymbolQuote($yahooSymbol, $force);

        if ($quote !== null && (float) ($quote['price'] ?? 0) > 0) {
            return $this->convertMarketQuoteToAssetCurrency(
                (float) $quote['price'],
                strtoupper((string) ($quote['currency'] ?? 'USD')),
                $asset,
                $usdIdrRate,
                $yahooSymbol === 'GC=F'
            );
        }

        // Fallback to Fawazahmed0 CDN spot gold (xau = troy oz per 1 USD)
        $fawazRates = $this->fetchFawazUsdRates($force);
        $xauPerUsd = (float) ($fawazRates['xau'] ?? 0);
        if ($xauPerUsd > 0) {
            $usdPerTroyOz = 1 / $xauPerUsd;

            return $this->convertMarketQuoteToAssetCurrency($usdPerTroyOz, 'USD', $asset, $usdIdrRate, true);
        }

        return null;
    }

    private function fetchYahooStockPrice(FinAsset $asset, float $usdIdrRate, bool $force): ?float
    {
        $yahooSymbol = $this->resolveYahooSymbol($asset);
        if ($yahooSymbol === null) {
            return null;
        }

        $quote = $this->fetchYahooSymbolQuote($yahooSymbol, $force);
        if ($quote === null || (float) ($quote['price'] ?? 0) <= 0) {
            return null;
        }

        return $this->convertMarketQuoteToAssetCurrency(
            (float) $quote['price'],
            strtoupper((string) ($quote['currency'] ?? 'USD')),
            $asset,
            $usdIdrRate,
            false
        );
    }

    private function fetchFastCryptoPrice(FinAsset $asset, float $usdIdrRate, bool $force): ?float
    {
        $cacheKey = $this->cryptoQuoteCacheKey($asset);
        if ($force) {
            Cache::forget($cacheKey);
        } elseif (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                $fromCache = $this->pickCryptoCurrencyPrice($cached, $asset, $usdIdrRate);
                if ($fromCache !== null) {
                    return $fromCache;
                }
            }
        }

        $rawSymbol = strtoupper(trim((string) $asset->symbol));
        if ($rawSymbol !== '' && preg_match('/^[A-Z0-9]{1,15}$/', $rawSymbol) === 1) {
            // 1. Yahoo Finance real-time crypto ticker (e.g. BTC-USD, ETH-USD)
            $yahooQuote = $this->fetchYahooSymbolQuote($rawSymbol.'-USD', $force);
            if ($yahooQuote !== null && (float) ($yahooQuote['price'] ?? 0) > 0) {
                $usdPrice = $this->convertMarketQuoteToUsd(
                    (float) $yahooQuote['price'],
                    strtoupper((string) ($yahooQuote['currency'] ?? 'USD')),
                    $usdIdrRate
                );
                if ($usdPrice !== null && $usdPrice > 0) {
                    $payload = ['usd' => $usdPrice, 'idr' => null];
                    $this->storeCryptoQuoteCache($asset, $payload);

                    return $this->pickCryptoCurrencyPrice($payload, $asset, $usdIdrRate);
                }
            }

            // 2. Fawazahmed0 Currency CDN (free, zero rate limit, batch fiat+crypto JSON)
            $fawazRates = $this->fetchFawazUsdRates($force);
            $unitPerUsd = (float) ($fawazRates[strtolower($rawSymbol)] ?? 0);
            if ($unitPerUsd > 0) {
                $usdPrice = 1 / $unitPerUsd;
                $payload = ['usd' => $usdPrice, 'idr' => null];
                $this->storeCryptoQuoteCache($asset, $payload);

                return $this->pickCryptoCurrencyPrice($payload, $asset, $usdIdrRate);
            }
        }

        return null;
    }

    private function cryptoQuoteCacheKey(FinAsset $asset): string
    {
        $coinId = $this->resolveCoinGeckoId($asset) ?? 'none';
        $symbol = strtoupper(trim((string) $asset->symbol)) ?: 'NONE';

        return 'fin_crypto_quote:'.md5($symbol.'|'.$coinId);
    }

    /**
     * @param  array{usd: float|null, idr: float|null}  $payload
     */
    private function storeCryptoQuoteCache(FinAsset $asset, array $payload): void
    {
        Cache::put($this->cryptoQuoteCacheKey($asset), $payload, now()->addMinutes($this->cacheTtlMinutes()));
    }

    /**
     * @param  array{usd?: float|null, idr?: float|null}  $payload
     */
    private function pickCryptoCurrencyPrice(array $payload, FinAsset $asset, float $usdIdrRate): ?float
    {
        $usdVal = isset($payload['usd']) && (float) $payload['usd'] > 0 ? (float) $payload['usd'] : null;
        $idrVal = isset($payload['idr']) && (float) $payload['idr'] > 0 ? (float) $payload['idr'] : null;
        $targetCurrency = strtoupper((string) ($asset->currency ?: 'IDR'));

        if ($targetCurrency === 'USD') {
            return $usdVal ?? ($idrVal !== null ? $idrVal / max(1.0, $usdIdrRate) : null);
        }

        return $idrVal ?? ($usdVal !== null ? $usdVal * $usdIdrRate : null);
    }

    /**
     * @return array<string, float>
     */
    private function fetchFawazUsdRates(bool $force): array
    {
        if ($force) {
            Cache::forget(self::FAWAZ_USD_CACHE_KEY);
        } elseif (Cache::has(self::FAWAZ_USD_CACHE_KEY)) {
            $cached = Cache::get(self::FAWAZ_USD_CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $endpoints = [
            'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.min.json',
            'https://latest.currency-api.pages.dev/v1/currencies/usd.min.json',
        ];

        foreach ($endpoints as $endpoint) {
            try {
                $response = $this->httpClient()->get($endpoint);
                if (! $response->successful()) {
                    continue;
                }

                $usdMap = data_get($response->json(), 'usd');
                if (! is_array($usdMap) || $usdMap === []) {
                    continue;
                }

                $normalized = [];
                foreach ($usdMap as $code => $val) {
                    if (is_string($code) && is_numeric($val) && (float) $val > 0) {
                        $normalized[strtolower($code)] = (float) $val;
                    }
                }

                if ($normalized !== []) {
                    Cache::put(self::FAWAZ_USD_CACHE_KEY, $normalized, now()->addMinutes($this->cacheTtlMinutes()));

                    return $normalized;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return [];
    }

    /**
     * @param  list<string>  $coinIds
     * @return array<string, array<string, mixed>>
     */
    private function fetchCoinGeckoPrices(array $coinIds, bool $force): array
    {
        $coinIds = array_values(array_unique(array_filter(
            array_map(static fn (string $id): string => strtolower(trim($id)), $coinIds),
            static fn (string $id): bool => preg_match('/^[a-z0-9][a-z0-9\-]*$/', $id) === 1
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
            $response = $this->httpClient(3)->get('https://api.coingecko.com/api/v3/simple/price', [
                'ids' => implode(',', array_map('urlencode', $coinIds)),
                'vs_currencies' => 'idr,usd',
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data) && $data !== []) {
                    Cache::put($cacheKey, $data, now()->addMinutes($this->cacheTtlMinutes()));

                    return $data;
                }
            }
        } catch (\Throwable) {
            // Keep existing DB prices when CoinGecko is unreachable.
        }

        return [];
    }

    /**
     * @return array{price: float, currency: string}|null
     */
    private function fetchYahooSymbolQuote(string $yahooSymbol, bool $force): ?array
    {
        if (
            $yahooSymbol === ''
            || str_contains($yahooSymbol, '..')
            || str_starts_with($yahooSymbol, '.')
            || str_ends_with($yahooSymbol, '.')
            || preg_match('/^[A-Za-z0-9.\-=]+$/', $yahooSymbol) !== 1
        ) {
            return null;
        }

        $cacheKey = 'fin_yf_price:'.md5($yahooSymbol);
        if ($force) {
            Cache::forget($cacheKey);
        } else {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['price']) && (float) $cached['price'] > 0) {
                return [
                    'price' => (float) $cached['price'],
                    'currency' => strtoupper((string) ($cached['currency'] ?? 'USD')),
                ];
            }
        }

        try {
            $encodedSymbol = str_replace('%3D', '=', rawurlencode($yahooSymbol));
            $response = $this->httpClient()->get('https://query1.finance.yahoo.com/v8/finance/chart/'.$encodedSymbol, [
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
                    Cache::put($cacheKey, $quote, now()->addMinutes($this->cacheTtlMinutes()));

                    return $quote;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private function convertMarketQuoteToUsd(float $marketPrice, string $marketCurrency, float $usdIdrRate): ?float
    {
        if ($marketPrice <= 0) {
            return null;
        }

        if ($marketCurrency === 'USD') {
            return $marketPrice;
        }

        if ($marketCurrency === 'IDR') {
            return $marketPrice / max(1.0, $usdIdrRate);
        }

        return $marketPrice;
    }

    private function convertMarketQuoteToAssetCurrency(
        float $marketPrice,
        string $marketCurrency,
        FinAsset $asset,
        float $usdIdrRate,
        bool $goldPerTroyOz = false
    ): float {
        $assetCurrency = strtoupper((string) ($asset->currency ?: 'IDR'));

        if ($goldPerTroyOz && $assetCurrency === 'IDR' && $marketCurrency === 'USD') {
            return ($marketPrice / self::TROY_OUNCE_IN_GRAMS) * $usdIdrRate;
        }

        if ($marketCurrency === $assetCurrency) {
            return $marketPrice;
        }

        if ($marketCurrency === 'USD' && $assetCurrency === 'IDR') {
            return $marketPrice * $usdIdrRate;
        }

        if ($marketCurrency === 'IDR' && $assetCurrency === 'USD') {
            return $marketPrice / max(1.0, $usdIdrRate);
        }

        return $marketPrice;
    }

    private function resolveYahooSymbol(FinAsset $asset): ?string
    {
        $raw = strtoupper(trim((string) $asset->symbol));

        if ($this->isGoldAsset($asset)) {
            $resolved = ($raw === '' || in_array($raw, self::GOLD_SYMBOLS, true))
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
