<?php

namespace Tests\Feature;

use App\Models\FinAccount;
use App\Models\FinAsset;
use App\Models\FinLiability;
use App\Models\FinSetting;
use App\Models\FinTransaction;
use App\Models\User;
use App\Services\FinancePricingService;
use App\Services\FinanceRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FinanceModuleAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_routes_and_json_endpoints_require_pin_verification(): void
    {
        $user = User::factory()->anggota()->create();

        // Before PIN setup: web routes redirect to /finance/lock
        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertRedirect(route('finance.lock'));

        $this->actingAs($user)
            ->post(route('finance.accounts.store'), [
                'name' => 'BCA',
                'type' => 'bank',
                'currency' => 'IDR',
                'current_balance' => 100000,
            ])
            ->assertRedirect(route('finance.lock'));

        // Before PIN setup: JSON/AJAX requests return 423 Locked
        $this->actingAs($user)
            ->getJson(route('finance.index'))
            ->assertStatus(423)
            ->assertJsonPath('locked', true)
            ->assertJsonPath('has_pin', false);

        $this->actingAs($user)
            ->putJson(route('finance.settings.update'), [
                'base_currency' => 'IDR',
                'monthly_budget_target' => 5000000,
            ])
            ->assertStatus(423);

        $this->actingAs($user)
            ->postJson(route('finance.transactions.store'), [])
            ->assertStatus(423);

        $this->actingAs($user)
            ->postJson(route('finance.assets.store'), [])
            ->assertStatus(423);

        $this->actingAs($user)
            ->postJson(route('finance.liabilities.store'), [])
            ->assertStatus(423);

        $this->actingAs($user)
            ->postJson(route('finance.sync-prices'))
            ->assertStatus(423);

        $this->actingAs($user)
            ->postJson(route('finance.snapshots.store'))
            ->assertStatus(423);

        // Lock page renders PIN setup form when user has no PIN yet
        $this->actingAs($user)
            ->get(route('finance.lock'))
            ->assertOk()
            ->assertSee('Buat PIN Keamanan Private F&amp;P', false);
    }

    public function test_pin_setup_hashes_pin_prevents_overwrite_rate_limits_bruteforce_and_locks_on_idle_or_lock_now(): void
    {
        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $user = User::factory()->anggota()->create();

        // 1. Setup 6-digit PIN
        $this->actingAs($user)
            ->post(route('finance.pin.setup'), [
                'pin' => '654321',
                'pin_confirmation' => '654321',
            ])
            ->assertRedirect(route('finance.index'));

        $setting = FinSetting::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame('654321', $setting->pin_hash);
        $this->assertTrue(Hash::check('654321', (string) $setting->pin_hash));

        // 2. Setup overwrite must be rejected (403) and keep original pin_hash
        $originalHash = $setting->pin_hash;
        $this->actingAs($user)
            ->postJson(route('finance.pin.setup'), [
                'pin' => '111111',
                'pin_confirmation' => '111111',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('finance.pin.setup'), [
                'pin' => '111111',
                'pin_confirmation' => '111111',
            ])
            ->assertForbidden();

        $setting->refresh();
        $this->assertSame($originalHash, $setting->pin_hash);

        // 3. Explicit lock-now clears session PIN and re-locks /finance
        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk();

        $this->actingAs($user)
            ->post(route('finance.lock-now'))
            ->assertRedirect(route('finance.lock'));

        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertRedirect(route('finance.lock'));

        $this->actingAs($user)
            ->getJson(route('finance.index'))
            ->assertStatus(423)
            ->assertJsonPath('has_pin', true);

        // 4. Brute-force 5 failed attempts trigger 429 cooldown
        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->actingAs($user)
                ->postJson(route('finance.pin.verify'), ['pin' => '000000'])
                ->assertStatus(422);
        }

        // 5th failed attempt triggers 429 lockout
        $this->actingAs($user)
            ->postJson(route('finance.pin.verify'), ['pin' => '000000'])
            ->assertStatus(429);

        // Even the correct PIN is blocked with 429 during cooldown
        $this->actingAs($user)
            ->postJson(route('finance.pin.verify'), ['pin' => '654321'])
            ->assertStatus(429);

        // After 10+ minutes cooldown expires, valid PIN unlocks again
        $this->travel(11)->minutes();
        $this->actingAs($user)
            ->postJson(route('finance.pin.verify'), ['pin' => '654321'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk();

        // 5. 15-minute idle PIN timeout re-locks /finance while user stays authenticated
        $this->travel(16)->minutes();
        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertRedirect(route('finance.lock'));

        $this->actingAs($user)
            ->postJson(route('finance.accounts.store'), [
                'name' => 'Should Be Locked',
                'type' => 'bank',
                'currency' => 'IDR',
                'current_balance' => 50000,
            ])
            ->assertStatus(423);

        $this->assertAuthenticatedAs($user);
    }

    public function test_full_idor_isolation_prevents_accessing_or_mutating_other_users_finance_records(): void
    {
        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $userA = User::factory()->anggota()->create();
        $userB = User::factory()->anggota()->create();

        // Setup and unlock User B's vault and create records belonging to User B
        $this->setupAndVerifyPin($userB, '222222');

        $accountB = new FinAccount([
            'name' => 'Rekening Rahasia User B',
            'type' => 'bank',
            'currency' => 'IDR',
            'current_balance' => 10000000,
        ]);
        $accountB->user_id = $userB->id;
        $accountB->save();

        $txB = new FinTransaction([
            'account_id' => $accountB->id,
            'type' => 'income',
            'category' => 'Bonus Rahasia User B',
            'amount' => 2500000,
            'transaction_date' => now()->toDateString(),
        ]);
        $txB->user_id = $userB->id;
        $txB->save();

        $assetB = new FinAsset([
            'account_id' => $accountB->id,
            'type' => 'crypto',
            'name' => 'Aset Rahasia User B',
            'symbol' => 'BTC',
            'quantity' => 1.5,
            'avg_buy_price' => 900000000,
            'current_price' => 1500000000,
            'currency' => 'IDR',
            'is_auto_price' => false,
        ]);
        $assetB->user_id = $userB->id;
        $assetB->save();

        $liabilityB = new FinLiability([
            'name' => 'Utang Rahasia User B',
            'lender' => 'Bank B',
            'total_amount' => 5000000,
            'remaining_amount' => 3000000,
        ]);
        $liabilityB->user_id = $userB->id;
        $liabilityB->save();

        // Switch session to User A with User A's own PIN and own account
        $this->post('/logout');
        $this->setupAndVerifyPin($userA, '111111');

        $accountA = new FinAccount([
            'name' => 'Rekening User A',
            'type' => 'bank',
            'currency' => 'IDR',
            'current_balance' => 5000000,
        ]);
        $accountA->user_id = $userA->id;
        $accountA->save();

        $assetA = new FinAsset([
            'account_id' => $accountA->id,
            'type' => 'stock',
            'name' => 'Aset Milik User A',
            'symbol' => 'BBCA',
            'quantity' => 100,
            'avg_buy_price' => 9500,
            'current_price' => 10000,
            'currency' => 'IDR',
            'is_auto_price' => false,
        ]);
        $assetA->user_id = $userA->id;
        $assetA->save();

        // User A cannot see any of User B's records in /finance
        $this->actingAs($userA)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('Rekening User A')
            ->assertDontSee('Rekening Rahasia User B')
            ->assertDontSee('Bonus Rahasia User B')
            ->assertDontSee('Aset Rahasia User B')
            ->assertDontSee('Utang Rahasia User B');

        // User A cannot update/delete User B's account, transaction, asset, or liability (403)
        $this->actingAs($userA)->putJson(route('finance.accounts.update', $accountB), [
            'name' => 'Hacked',
            'type' => 'bank',
            'currency' => 'IDR',
            'current_balance' => 0,
        ])->assertForbidden();
        $this->actingAs($userA)->deleteJson(route('finance.accounts.destroy', $accountB))->assertForbidden();
        $this->actingAs($userA)->deleteJson(route('finance.transactions.destroy', $txB))->assertForbidden();

        $this->actingAs($userA)->putJson(route('finance.assets.update', $assetB), [
            'type' => 'crypto',
            'name' => 'Hacked Asset',
            'quantity' => 0,
            'avg_buy_price' => 0,
            'current_price' => 0,
            'currency' => 'IDR',
        ])->assertForbidden();
        $this->actingAs($userA)->deleteJson(route('finance.assets.destroy', $assetB))->assertForbidden();

        $this->actingAs($userA)->putJson(route('finance.liabilities.update', $liabilityB), [
            'name' => 'Hacked Debt',
            'total_amount' => 0,
            'remaining_amount' => 0,
        ])->assertForbidden();
        $this->actingAs($userA)->deleteJson(route('finance.liabilities.destroy', $liabilityB))->assertForbidden();

        // User A cannot create a transaction charging or crediting User B's account_id / to_account_id
        $chargeRes = $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'expense',
            'account_id' => $accountB->id,
            'category' => 'Belanja',
            'amount' => 1000000,
            'transaction_date' => now()->toDateString(),
        ]);
        $this->assertContains($chargeRes->status(), [403, 422]);

        $transferRes = $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'transfer',
            'account_id' => $accountA->id,
            'to_account_id' => $accountB->id,
            'amount' => 500000,
            'transaction_date' => now()->toDateString(),
        ]);
        $this->assertContains($transferRes->status(), [403, 422]);

        // User A cannot link an asset to User B's account_id
        $storeAssetForeignAcc = $this->actingAs($userA)->postJson(route('finance.assets.store'), [
            'account_id' => $accountB->id,
            'type' => 'stock',
            'name' => 'Saham Cross Account',
            'symbol' => 'TLKM',
            'quantity' => 10,
            'avg_buy_price' => 3000,
            'current_price' => 3200,
            'currency' => 'IDR',
        ]);
        $this->assertContains($storeAssetForeignAcc->status(), [403, 422]);

        $updateAssetForeignAcc = $this->actingAs($userA)->putJson(route('finance.assets.update', $assetA), [
            'account_id' => $accountB->id,
            'type' => 'stock',
            'name' => 'Aset Milik User A',
            'symbol' => 'BBCA',
            'quantity' => 100,
            'avg_buy_price' => 9500,
            'current_price' => 10000,
            'currency' => 'IDR',
        ]);
        $this->assertContains($updateAssetForeignAcc->status(), [403, 422]);

        // Verify balances and DB state remained untouched
        $accountA->refresh();
        $accountB->refresh();
        $this->assertSame(5000000.0, (float) $accountA->current_balance);
        $this->assertSame(10000000.0, (float) $accountB->current_balance);
        $this->assertDatabaseHas('fin_transactions', ['id' => $txB->id]);
        $this->assertDatabaseHas('fin_assets', ['id' => $assetB->id]);
        $this->assertDatabaseHas('fin_liabilities', ['id' => $liabilityB->id]);
    }

    public function test_transfer_updates_both_account_balances_atomically_and_is_excluded_from_income_and_expense(): void
    {
        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $user = User::factory()->anggota()->create();
        $this->setupAndVerifyPin($user, '123456');

        $source = new FinAccount([
            'name' => 'BCA Utama',
            'type' => 'bank',
            'currency' => 'IDR',
            'current_balance' => 1000000,
        ]);
        $source->user_id = $user->id;
        $source->save();

        $destination = new FinAccount([
            'name' => 'GoPay',
            'type' => 'ewallet',
            'currency' => 'IDR',
            'current_balance' => 200000,
        ]);
        $destination->user_id = $user->id;
        $destination->save();

        $today = now()->toDateString();

        // Income +5,000,000 on source -> 6,000,000
        $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'income',
            'account_id' => $source->id,
            'category' => 'Gaji',
            'amount' => 5000000,
            'transaction_date' => $today,
        ])->assertStatus(201);

        // Expense -1,500,000 on source -> 4,500,000
        $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'expense',
            'account_id' => $source->id,
            'category' => 'Makan & Minum',
            'amount' => 1500000,
            'transaction_date' => $today,
        ])->assertStatus(201);

        // Transfer 300,000 from source -> destination (source: 4,200,000, destination: 500,000)
        $transferRes = $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'transfer',
            'account_id' => $source->id,
            'to_account_id' => $destination->id,
            'amount' => 300000,
            'transaction_date' => $today,
        ])->assertStatus(201);

        $transferId = $transferRes->json('transaction.id');

        $source->refresh();
        $destination->refresh();
        $this->assertSame(4200000.0, (float) $source->current_balance);
        $this->assertSame(500000.0, (float) $destination->current_balance);

        // Transfer MUST NOT be counted as income or expense in KPIs or monthly/annual recap
        $recap = app(FinanceRecapService::class)->buildDashboardData($user, now()->month, now()->year);

        $this->assertSame(5000000.0, (float) $recap['kpis']['month_income']);
        $this->assertSame(1500000.0, (float) $recap['kpis']['month_expense']);
        $this->assertSame(3500000.0, (float) $recap['kpis']['month_net_cashflow']);
        $this->assertSame(5000000.0, (float) $recap['monthlyRecap']['income']);
        $this->assertSame(1500000.0, (float) $recap['monthlyRecap']['expense']);
        $this->assertSame(5000000.0, (float) $recap['annualRecap']['total_income']);
        $this->assertSame(1500000.0, (float) $recap['annualRecap']['total_expense']);

        // Deleting the transfer atomically reverses both balances
        $this->actingAs($user)
            ->deleteJson(route('finance.transactions.destroy', $transferId))
            ->assertOk();

        $source->refresh();
        $destination->refresh();
        $this->assertSame(4500000.0, (float) $source->current_balance);
        $this->assertSame(200000.0, (float) $destination->current_balance);
    }

    public function test_pricing_service_uses_cache_computes_usd_idr_pnl_blocks_ssrf_and_falls_back_on_api_failure(): void
    {
        Cache::flush();

        $shouldFail = false;

        Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$shouldFail) {
            if ($shouldFail) {
                return Http::response(['error' => 'upstream down'], 500);
            }

            $url = $request->url();
            if (str_contains($url, 'open.er-api.com')) {
                return Http::response(['rates' => ['IDR' => 16500]], 200);
            }

            if (str_contains($url, 'api.coingecko.com')) {
                return Http::response([
                    'bitcoin' => ['idr' => 1650000000, 'usd' => 100000],
                ], 200);
            }

            if (str_contains($url, 'query1.finance.yahoo.com/v8/finance/chart/BBCA.JK')) {
                return Http::response([
                    'chart' => [
                        'result' => [
                            [
                                'meta' => [
                                    'regularMarketPrice' => 10200,
                                    'currency' => 'IDR',
                                ],
                            ],
                        ],
                    ],
                ], 200);
            }

            return Http::response(['error' => 'unexpected url'], 404);
        });

        $user = User::factory()->anggota()->create();

        $btcAsset = new FinAsset([
            'type' => 'crypto',
            'name' => 'Bitcoin',
            'symbol' => 'BTC',
            'coingecko_id' => 'bitcoin',
            'quantity' => 0.5,
            'avg_buy_price' => 80000,
            'current_price' => 70000,
            'currency' => 'USD',
            'is_auto_price' => true,
        ]);
        $btcAsset->user_id = $user->id;
        $btcAsset->save();

        $bbcaAsset = new FinAsset([
            'type' => 'stock',
            'name' => 'Bank Central Asia',
            'symbol' => 'BBCA',
            'quantity' => 100,
            'avg_buy_price' => 9500,
            'current_price' => 9000,
            'currency' => 'IDR',
            'is_auto_price' => true,
        ]);
        $bbcaAsset->user_id = $user->id;
        $bbcaAsset->save();

        // Malicious SSRF / path-traversal symbol should be rejected safely without HTTP call
        $maliciousAsset = new FinAsset([
            'type' => 'stock',
            'name' => 'Suspicious Ticker',
            'symbol' => '../../evil?foo=1',
            'quantity' => 1,
            'avg_buy_price' => 1000,
            'current_price' => 1000,
            'currency' => 'IDR',
            'is_auto_price' => true,
        ]);
        $maliciousAsset->user_id = $user->id;
        $maliciousAsset->save();

        /** @var FinancePricingService $pricing */
        $pricing = app(FinancePricingService::class);

        $firstSync = $pricing->syncUserAssets($user, false);
        $this->assertSame(2, $firstSync['synced']);
        $this->assertSame(1, $firstSync['failed']);
        $this->assertSame(16500.0, (float) $firstSync['usd_idr_rate']);

        $btcAsset->refresh();
        $bbcaAsset->refresh();
        $this->assertSame(100000.0, (float) $btcAsset->current_price);
        $this->assertSame(10200.0, (float) $bbcaAsset->current_price);

        // Verify USD -> IDR valuation & P&L math:
        // 0.5 BTC @ 100,000 USD * 16,500 = 825,000,000 IDR; cost basis = 0.5 * 80,000 * 16,500 = 660,000,000 IDR
        $valuation = $pricing->calculateAssetValuation($btcAsset, 16500.0);
        $this->assertSame(1650000000.0, $valuation['unit_price_idr']);
        $this->assertSame(825000000.0, $valuation['total_value_idr']);
        $this->assertSame(660000000.0, $valuation['cost_basis_idr']);
        $this->assertSame(165000000.0, $valuation['unrealized_pnl_idr']);
        $this->assertSame(25.0, $valuation['unrealized_pnl_pct']);

        // Second sync (non-forced) MUST use cache and NOT make additional HTTP calls
        $secondSync = $pricing->syncUserAssets($user, false);
        $this->assertSame(2, $secondSync['synced']);
        Http::assertSentCount(9);

        // When external APIs fail (HTTP 500) on forced refresh, fallback cleanly preserves DB prices
        $shouldFail = true;

        $failedSync = $pricing->syncUserAssets($user, true);
        $this->assertSame(0, $failedSync['synced']);
        $this->assertSame(3, $failedSync['failed']);
        $this->assertTrue($failedSync['fallback_used']);
        $this->assertSame(16500.0, (float) $failedSync['usd_idr_rate']);

        $btcAsset->refresh();
        $bbcaAsset->refresh();
        $this->assertSame(100000.0, (float) $btcAsset->current_price);
        $this->assertSame(10200.0, (float) $bbcaAsset->current_price);
    }

    public function test_usd_idr_prefers_twelvedata_when_configured_and_falls_back_to_yahoo(): void
    {
        Cache::flush();
        config(['services.twelvedata.key' => 'test-td-key']);

        $tdFails = false;
        Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$tdFails) {
            $url = $request->url();
            if (str_contains($url, 'api.twelvedata.com/exchange_rate')) {
                return $tdFails
                    ? Http::response(['status' => 'error'], 429)
                    : Http::response(['symbol' => 'USD/IDR', 'rate' => 16350.5], 200);
            }

            if (str_contains($url, 'query1.finance.yahoo.com/v8/finance/chart/USDIDR=X')) {
                return Http::response([
                    'chart' => [
                        'result' => [
                            ['meta' => ['regularMarketPrice' => 16410.0]],
                        ],
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });

        /** @var FinancePricingService $pricing */
        $pricing = app(FinancePricingService::class);
        $this->assertSame(16350.5, $pricing->getUsdIdrRate(true));

        $tdFails = true;
        $this->assertSame(16410.0, $pricing->getUsdIdrRate(true));
    }

    public function test_auto_sync_runs_on_finance_index_and_handles_gold_and_fawaz_cdn_fallback(): void
    {
        Cache::flush();

        Http::fake(function (\Illuminate\Http\Client\Request $request) {
            $url = $request->url();

            if (str_contains($url, 'query1.finance.yahoo.com/v8/finance/chart/USDIDR=X')) {
                return Http::response([
                    'chart' => ['result' => [['meta' => ['regularMarketPrice' => 18000.0, 'currency' => 'IDR']]]],
                ], 200);
            }

            // Yahoo BTC-USD fails -> Fawazahmed0 CDN supplies BTC & XAU!
            if (str_contains($url, 'cdn.jsdelivr.net/npm/@fawazahmed0/currency-api')) {
                return Http::response([
                    'date' => '2026-12-10',
                    'usd' => [
                        'idr' => 18000.0,
                        'btc' => 0.00002, // 1 / 0.00002 = 50,000 USD
                        'xau' => 0.00025, // 1 / 0.00025 = 4,000 USD/oz -> / 31.1034768 * 18000 = ~2,314,853.75 IDR/g
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });

        $user = User::factory()->anggota()->create();
        $this->setupAndVerifyPin($user, '123456');

        // Placeholder '-' in coingecko_id must fall back to symbol 'BTC'
        $btcAsset = new FinAsset([
            'type' => 'crypto',
            'name' => 'Bitcoin Placeholder',
            'symbol' => 'BTC',
            'coingecko_id' => '-',
            'quantity' => 1,
            'avg_buy_price' => 45000,
            'current_price' => 45000,
            'currency' => 'USD',
            'is_auto_price' => true,
        ]);
        $btcAsset->user_id = $user->id;
        $btcAsset->save();

        // XAU entered even under type 'crypto' should auto-sync as spot gold per gram in IDR
        $xauAsset = new FinAsset([
            'type' => 'crypto',
            'name' => 'Emas XAU',
            'symbol' => 'XAU',
            'quantity' => 10,
            'avg_buy_price' => 2000000,
            'current_price' => 2000000,
            'currency' => 'IDR',
            'is_auto_price' => true,
        ]);
        $xauAsset->user_id = $user->id;
        $xauAsset->save();

        $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertSee('18.000');

        $btcAsset->refresh();
        $xauAsset->refresh();

        $this->assertSame(50000.0, (float) $btcAsset->current_price);
        $this->assertEqualsWithDelta((4000.0 / 31.1034768) * 18000.0, (float) $xauAsset->current_price, 1.0);
        $this->assertNotNull($btcAsset->last_synced_at);
        $this->assertNotNull($xauAsset->last_synced_at);
    }

    public function test_sidebar_renders_discreet_finance_toggle_button_and_hides_nav_item_outside_finance_routes(): void
    {
        $user = User::factory()->anggota()->create();

        // Outside /finance*, #toggleFinanceMenuBtn is present and #sidebarFinanceNavItem is hidden by default
        $homeResponse = $this->actingAs($user)
            ->get(route('laporan.index'))
            ->assertOk();

        $homeHtml = $homeResponse->getContent();
        $this->assertMatchesRegularExpression('/id="toggleFinanceMenuBtn"/', $homeHtml);
        $this->assertMatchesRegularExpression('/id="sidebarFinanceNavItem"[^>]*class="hidden\b/s', $homeHtml);

        // Inside /finance*, #sidebarFinanceNavItem is visible (no 'hidden' class)
        $this->setupAndVerifyPin($user, '123456');

        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $finResponse = $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk();

        $finHtml = $finResponse->getContent();
        $this->assertMatchesRegularExpression('/id="toggleFinanceMenuBtn"/', $finHtml);
        $this->assertDoesNotMatchRegularExpression('/id="sidebarFinanceNavItem"[^>]*class="hidden\b/s', $finHtml);
    }

    public function test_debt_payment_and_asset_transfer_transactions_sync_and_reverse_atomically_with_idor_protection(): void
    {
        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $userB = User::factory()->anggota()->create();
        $foreignLiability = new FinLiability([
            'name' => 'Utang User B',
            'total_amount' => 5000000,
            'remaining_amount' => 5000000,
        ]);
        $foreignLiability->user_id = $userB->id;
        $foreignLiability->save();

        $foreignAsset = new FinAsset([
            'type' => 'gold',
            'name' => 'Emas User B',
            'symbol' => 'XAU',
            'quantity' => 5,
            'avg_buy_price' => 2000000,
            'current_price' => 2000000,
            'currency' => 'IDR',
            'is_auto_price' => false,
        ]);
        $foreignAsset->user_id = $userB->id;
        $foreignAsset->save();

        $userA = User::factory()->anggota()->create();
        $this->setupAndVerifyPin($userA, '123456');

        $bank = new FinAccount([
            'name' => 'Bank Mandiri',
            'type' => 'bank',
            'currency' => 'IDR',
            'current_balance' => 10000000,
        ]);
        $bank->user_id = $userA->id;
        $bank->save();

        $debt = new FinLiability([
            'name' => 'Cicilan Laptop',
            'total_amount' => 6000000,
            'remaining_amount' => 4000000,
        ]);
        $debt->user_id = $userA->id;
        $debt->save();

        $gold = new FinAsset([
            'type' => 'gold',
            'name' => 'Emas Antam',
            'symbol' => 'XAU',
            'quantity' => 2,
            'avg_buy_price' => 2000000,
            'current_price' => 2500000,
            'currency' => 'IDR',
            'is_auto_price' => false,
        ]);
        $gold->user_id = $userA->id;
        $gold->save();

        // 1. IDOR: User A cannot pay User B's liability or transfer to User B's asset
        $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'debt_payment',
            'account_id' => $bank->id,
            'liability_id' => $foreignLiability->id,
            'amount' => 500000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(422);

        $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'asset_buy',
            'account_id' => $bank->id,
            'asset_id' => $foreignAsset->id,
            'amount' => 500000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(422);

        // 2. Debt payment: 1,500,000 from Bank Mandiri -> Cicilan Laptop (8.5M bank, 2.5M remaining)
        $debtTxRes = $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'debt_payment',
            'account_id' => $bank->id,
            'liability_id' => $debt->id,
            'amount' => 1500000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(201);
        $debtTxId = $debtTxRes->json('transaction.id');

        $bank->refresh();
        $debt->refresh();
        $this->assertSame(8500000.0, (float) $bank->current_balance);
        $this->assertSame(2500000.0, (float) $debt->remaining_amount);

        // 3. Asset buy (Akun -> Aset): 5,000,000 into Emas Antam @ 2,500,000/unit = +2 units (total 4 units)
        $buyTxRes = $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'asset_buy',
            'account_id' => $bank->id,
            'asset_id' => $gold->id,
            'amount' => 5000000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(201);
        $buyTxId = $buyTxRes->json('transaction.id');

        $bank->refresh();
        $gold->refresh();
        $this->assertSame(3500000.0, (float) $bank->current_balance);
        $this->assertSame(4.0, (float) $gold->quantity);
        $this->assertSame(2250000.0, (float) $gold->avg_buy_price);

        // 4. Asset sell (Aset -> Akun): 2,500,000 (1 unit) back into Bank Mandiri (6.0M bank, 3 units gold)
        $sellTxRes = $this->actingAs($userA)->postJson(route('finance.transactions.store'), [
            'type' => 'asset_sell',
            'account_id' => $bank->id,
            'asset_id' => $gold->id,
            'amount' => 2500000,
            'asset_quantity' => 1,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(201);
        $sellTxId = $sellTxRes->json('transaction.id');

        $bank->refresh();
        $gold->refresh();
        $this->assertSame(6000000.0, (float) $bank->current_balance);
        $this->assertSame(3.0, (float) $gold->quantity);

        // 5. Reversals restore exact balances, asset quantity, and remaining debt
        $this->actingAs($userA)->deleteJson(route('finance.transactions.destroy', $sellTxId))->assertOk();
        $this->actingAs($userA)->deleteJson(route('finance.transactions.destroy', $buyTxId))->assertOk();
        $this->actingAs($userA)->deleteJson(route('finance.transactions.destroy', $debtTxId))->assertOk();

        $bank->refresh();
        $debt->refresh();
        $gold->refresh();
        $this->assertSame(10000000.0, (float) $bank->current_balance);
        $this->assertSame(4000000.0, (float) $debt->remaining_amount);
        $this->assertSame(2.0, (float) $gold->quantity);
    }

    public function test_finance_ai_consultant_chat_is_pin_protected_isolated_and_supports_ollama_and_local_fallback(): void
    {
        $userA = User::factory()->anggota()->create();
        $userB = User::factory()->anggota()->create();

        // Before PIN verification, chat endpoints reject with 423 Locked
        $this->actingAs($userA)
            ->postJson(route('finance.chat'), ['message' => 'Gimana keuanganku?'])
            ->assertStatus(423);

        $this->actingAs($userA)
            ->deleteJson(route('finance.chat.clear'))
            ->assertStatus(423);

        $this->setupAndVerifyPin($userA, '123456');

        // User A uses local advisor when Ollama is offline/local driver
        config(['ai.driver' => 'local']);

        $debt = new FinLiability([
            'name' => 'Pinjaman Rahasia User A',
            'total_amount' => 100000000,
            'remaining_amount' => 80000000,
        ]);
        $debt->user_id = $userA->id;
        $debt->save();

        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        // General debt question returns strategy without forcing personal debt dump
        $generalDebtRes = $this->actingAs($userA)
            ->postJson(route('finance.chat'), ['message' => 'Mending lunasin utang dulu atau nabung?'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('assistant_message.source', 'local');
        $this->assertStringContainsString('Snowball', (string) $generalDebtRes->json('assistant_message.content'));
        $this->assertStringNotContainsString('Pinjaman Rahasia User A', (string) $generalDebtRes->json('assistant_message.content'));

        // Explicit personal record question includes user's own Private F&P liability
        $localRes = $this->actingAs($userA)
            ->postJson(route('finance.chat'), ['message' => 'Mending lunasin utangku di catatan Private F&P dulu atau nabung?'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('assistant_message.source', 'local');

        $this->assertStringContainsString('Pinjaman Rahasia User A', (string) $localRes->json('assistant_message.content'));

        // Ollama mock response works seamlessly when driver is auto
        config(['ai.driver' => 'auto']);
        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => ['content' => 'Mulai sisihkan minimal 20% pas gajian ya!'],
            ], 200),
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
        ]);

        $this->actingAs($userA)
            ->postJson(route('finance.chat'), ['message' => 'Tips atur gaji dong'])
            ->assertOk()
            ->assertJsonPath('assistant_message.source', 'ollama')
            ->assertJsonPath('assistant_message.content', 'Mulai sisihkan minimal 20% pas gajian ya!');

        // User B logs in separately and sees zero of User A's chat messages
        $this->post('/logout');
        $this->setupAndVerifyPin($userB, '654321');
        config(['ai.driver' => 'local']);

        $this->actingAs($userB)
            ->get(route('finance.index'))
            ->assertOk()
            ->assertDontSee('Pinjaman Rahasia User A')
            ->assertDontSee('Mulai sisihkan minimal 20% pas gajian ya!');

        // Clearing chat for User B does not delete User A's chat history
        $this->actingAs($userB)->deleteJson(route('finance.chat.clear'))->assertOk();
        $this->assertDatabaseHas('fin_chat_messages', ['user_id' => $userA->id]);
    }

    public function test_pie_chart_tabungan_option_timezone_wib_and_laporan_ai_toggle_rendered(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $user = User::factory()->anggota()->create();
        $this->setupAndVerifyPin($user, '123456');

        $finHtml = $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("type: 'pie'", $finHtml);
        $this->assertStringNotContainsString("type: 'doughnut'", $finHtml);
        $this->assertStringContainsString('<option value="Tabungan">', $finHtml);
        $this->assertStringContainsString('Bayar Utang', $finHtml);
        $this->assertStringContainsString('Akun -&gt; Aset', $finHtml);
        $this->assertStringContainsString('Aset -&gt; Akun', $finHtml);
        $this->assertStringContainsString('Konsultan AI Keuangan', $finHtml);

        $createHtml = $this->actingAs($user)
            ->get(route('laporan.create'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('id="btnToggleAiPanel"', $createHtml);
        $this->assertStringContainsString('Sembunyikan', $createHtml);
        $this->assertStringNotContainsString('Ketik minimal 4 huruf aja', $createHtml);
        $this->assertStringContainsString('id="aiPanelIcon" class="inline-flex items-center justify-center w-9 h-9 rounded-full', $createHtml);
        $this->assertMatchesRegularExpression('/id="openMobileSidebar"[^>]*rounded-full/', $createHtml);
        $this->assertMatchesRegularExpression('/id="toggleSidebarCollapse"[^>]*rounded-full/', $createHtml);
        $this->assertMatchesRegularExpression('/id="userMenuBtn".*?<span[^>]*rounded-full/s', $finHtml);

        // Broad personal finance questions (friends borrowing / freelance / target calc) get warm natural guidance without forcing personal cash KPIs
        config(['ai.driver' => 'local']);
        $houseReply = $this->actingAs($user)
            ->postJson(route('finance.chat'), ['message' => 'Mending KPR rumah dulu atau ngontrak sambil kumpulin DP?'])
            ->assertOk()
            ->json('assistant_message.content');
        $this->assertStringContainsString('KPR vs ngontrak', (string) $houseReply);
        $this->assertStringNotContainsString('Net Worth:', (string) $houseReply);

        $friendReply = $this->actingAs($user)
            ->postJson(route('finance.chat'), ['message' => 'Gimana nolak halus kalau temen sering pinjem duit?'])
            ->assertOk()
            ->json('assistant_message.content');
        $this->assertStringContainsString('uang ikhlas', (string) $friendReply);
        $this->assertStringNotContainsString('sebagian kas kamu', (string) $friendReply);

        $targetReply = $this->actingAs($user)
            ->postJson(route('finance.chat'), ['message' => 'Target nabung 12 juta dalam 6 bulan perlu berapa?'])
            ->assertOk()
            ->json('assistant_message.content');
        $this->assertStringContainsString('Rp 2.000.000', (string) $targetReply);
        $this->assertStringNotContainsString('sebagian kas kamu', (string) $targetReply);
    }

    public function test_finance_scripts_render_valid_chart_init_interactive_handlers_and_whitelisted_return_tab(): void
    {
        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $user = User::factory()->anggota()->create();
        $this->setupAndVerifyPin($user, '123456');

        $finHtml = $this->actingAs($user)
            ->get(route('finance.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("const allocCanvas = document.getElementById('finAllocationChart');", $finHtml);
        $this->assertStringContainsString('allocationChart?.destroy();', $finHtml);
        $this->assertStringContainsString("document.getElementById('btnJumpToAdvisor')?.addEventListener('click'", $finHtml);
        $this->assertStringContainsString("document.getElementById('finChatForm')", $finHtml);
        $this->assertStringContainsString("document.getElementById('finPrivacyToggle')", $finHtml);

        // Valid return_tab preserves active tab across form redirects
        $this->actingAs($user)
            ->post(route('finance.accounts.store'), [
                'name' => 'BCA Tabungan',
                'type' => 'bank',
                'currency' => 'IDR',
                'current_balance' => 1500000,
                'return_tab' => 'accounts',
            ])
            ->assertRedirect(route('finance.index', ['tab' => 'accounts']));

        // Untrusted/invalid return_tab is ignored safely
        $this->actingAs($user)
            ->delete(route('finance.chat.clear'), [
                'return_tab' => 'https://evil.example',
            ])
            ->assertRedirect(route('finance.index'));
    }

    public function test_multi_liability_debt_payment_overpayment_guard_oversell_guard_and_exact_reversals(): void
    {
        Http::fake([
            'https://query1.finance.yahoo.com/*' => Http::response([
                'chart' => ['result' => [['meta' => ['regularMarketPrice' => 16000.0, 'currency' => 'IDR']]]],
            ], 200),
            'https://open.er-api.com/*' => Http::response(['rates' => ['IDR' => 16000]], 200),
        ]);

        $otherUser = User::factory()->anggota()->create();
        $otherDebt = new FinLiability([
            'name' => 'Utang User Lain',
            'total_amount' => 1000000,
            'remaining_amount' => 500000,
        ]);
        $otherDebt->user_id = $otherUser->id;
        $otherDebt->save();

        $user = User::factory()->anggota()->create();
        $this->setupAndVerifyPin($user, '123456');

        $bank = new FinAccount([
            'name' => 'BCA Utama',
            'type' => 'bank',
            'currency' => 'IDR',
            'current_balance' => 5000000,
        ]);
        $bank->user_id = $user->id;
        $bank->save();

        $debtA = new FinLiability([
            'name' => 'Utang Kartu A',
            'total_amount' => 1000000,
            'remaining_amount' => 500000,
        ]);
        $debtA->user_id = $user->id;
        $debtA->save();

        $debtB = new FinLiability([
            'name' => 'Cicilan B',
            'total_amount' => 800000,
            'remaining_amount' => 400000,
        ]);
        $debtB->user_id = $user->id;
        $debtB->save();

        $gold = new FinAsset([
            'type' => 'gold',
            'name' => 'Emas',
            'symbol' => 'XAU',
            'quantity' => 2,
            'avg_buy_price' => 2000000,
            'current_price' => 2500000,
            'currency' => 'IDR',
            'is_auto_price' => false,
        ]);
        $gold->user_id = $user->id;
        $gold->save();

        // 1. Overpayment (700k > 500k remaining on Debt A) MUST be rejected with validation error
        $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'debt_payment',
            'account_id' => $bank->id,
            'liability_ids' => [$debtA->id],
            'amount' => 700000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $bank->refresh();
        $debtA->refresh();
        $this->assertSame(5000000.0, (float) $bank->current_balance);
        $this->assertSame(500000.0, (float) $debtA->remaining_amount);

        // 2. IDOR inside liability_ids[] is rejected cleanly
        $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'debt_payment',
            'account_id' => $bank->id,
            'liability_ids' => [$debtA->id, $otherDebt->id],
            'amount' => 600000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(422);

        // 3. Multi-liability custom partial payment: 700k across Debt A (500k) + Debt B (400k)
        $multiRes = $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'debt_payment',
            'account_id' => $bank->id,
            'liability_ids' => [$debtA->id, $debtB->id],
            'amount' => 700000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(201);
        $multiTxId = $multiRes->json('transaction.id');

        $bank->refresh();
        $debtA->refresh();
        $debtB->refresh();
        $this->assertSame(4300000.0, (float) $bank->current_balance);
        $this->assertSame(0.0, (float) $debtA->remaining_amount);
        $this->assertSame(200000.0, (float) $debtB->remaining_amount);

        // Deleting multi-liability payment restores exact balances and each debt's exact remaining_amount
        $this->actingAs($user)->deleteJson(route('finance.transactions.destroy', $multiTxId))->assertOk();
        $bank->refresh();
        $debtA->refresh();
        $debtB->refresh();
        $this->assertSame(5000000.0, (float) $bank->current_balance);
        $this->assertSame(500000.0, (float) $debtA->remaining_amount);
        $this->assertSame(400000.0, (float) $debtB->remaining_amount);

        // 4. Over-sell guard prevents selling more units than owned
        $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'asset_sell',
            'account_id' => $bank->id,
            'asset_id' => $gold->id,
            'amount' => 7500000,
            'asset_quantity' => 3,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['asset_quantity']);

        // 5. Asset buy + delete accurately reverses weighted avg_buy_price and quantity
        $buyRes = $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'asset_buy',
            'account_id' => $bank->id,
            'asset_id' => $gold->id,
            'amount' => 5000000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(201);
        $gold->refresh();
        $this->assertSame(4.0, (float) $gold->quantity);
        $this->assertSame(2250000.0, (float) $gold->avg_buy_price);

        $this->actingAs($user)->deleteJson(route('finance.transactions.destroy', $buyRes->json('transaction.id')))->assertOk();
        $gold->refresh();
        $this->assertSame(2.0, (float) $gold->quantity);
        $this->assertSame(2000000.0, (float) $gold->avg_buy_price);

        // 6. Creating a liability with remaining_amount > total_amount is rejected cleanly
        $this->actingAs($user)->postJson(route('finance.liabilities.store'), [
            'name' => 'Utang Invalid',
            'total_amount' => 500000,
            'remaining_amount' => 700000,
        ])->assertStatus(422)->assertJsonValidationErrors(['remaining_amount']);

        // 7. Monthly installment mode per item distributes exact installment amounts across multiple debts & reverses cleanly
        $debtInstA = new FinLiability([
            'name' => 'Sopipey',
            'total_amount' => 1000000,
            'remaining_amount' => 750000,
            'monthly_installment' => 250000,
        ]);
        $debtInstA->user_id = $user->id;
        $debtInstA->save();

        $debtInstB = new FinLiability([
            'name' => 'Cicilan Motor',
            'total_amount' => 1200000,
            'remaining_amount' => 400000,
            'monthly_installment' => 150000,
        ]);
        $debtInstB->user_id = $user->id;
        $debtInstB->save();

        $instRes = $this->actingAs($user)->postJson(route('finance.transactions.store'), [
            'type' => 'debt_payment',
            'account_id' => $bank->id,
            'liability_ids' => [$debtInstA->id, $debtInstB->id],
            'liability_modes' => [
                $debtInstA->id => 'installment',
                $debtInstB->id => 'installment',
            ],
            'amount' => 400000,
            'transaction_date' => now()->toDateString(),
        ])->assertStatus(201);

        $debtInstA->refresh();
        $debtInstB->refresh();
        $this->assertSame(500000.0, (float) $debtInstA->remaining_amount);
        $this->assertSame(250000.0, (float) $debtInstB->remaining_amount);

        $this->actingAs($user)->deleteJson(route('finance.transactions.destroy', $instRes->json('transaction.id')))->assertOk();
        $debtInstA->refresh();
        $debtInstB->refresh();
        $this->assertSame(750000.0, (float) $debtInstA->remaining_amount);
        $this->assertSame(400000.0, (float) $debtInstB->remaining_amount);
    }

    private function setupAndVerifyPin(User $user, string $pin): void
    {
        $this->actingAs($user)
            ->post(route('finance.pin.setup'), [
                'pin' => $pin,
                'pin_confirmation' => $pin,
            ])
            ->assertRedirect(route('finance.index'));
    }
}
