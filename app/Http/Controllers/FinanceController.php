<?php

namespace App\Http\Controllers;

use App\Models\FinAccount;
use App\Models\FinAsset;
use App\Models\FinChatMessage;
use App\Models\FinLiability;
use App\Models\FinSetting;
use App\Models\FinTransaction;
use App\Models\User;
use App\Services\FinanceAiConsultantService;
use App\Services\FinancePricingService;
use App\Services\FinanceRecapService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly FinancePricingService $pricingService,
        private readonly FinanceRecapService $recapService,
        private readonly FinanceAiConsultantService $aiConsultant,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $now = now();

        $recapMonth = (int) $request->integer('recap_month', $now->month);
        if ($recapMonth < 1 || $recapMonth > 12) {
            $recapMonth = $now->month;
        }

        $recapYear = (int) $request->integer('recap_year', $now->year);
        if ($recapYear < 2000 || $recapYear > 2100) {
            $recapYear = $now->year;
        }

        $txType = (string) $request->input('tx_type', '');
        $txAccountId = (int) $request->integer('tx_account_id', 0);

        // Auto-sync live prices on page open (uses fast cache TTL so reloads stay instantaneous)
        $this->pricingService->syncUserAssets($user, false);

        $dashboard = $this->recapService->buildDashboardData($user, $recapMonth, $recapYear);

        $txQuery = FinTransaction::forUser($user)
            ->with([
                'account:id,name,currency',
                'toAccount:id,name,currency',
                'liability:id,name',
                'asset:id,name,symbol,currency',
            ])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');

        if (in_array($txType, FinTransaction::TYPES, true)) {
            $txQuery->where('type', $txType);
        }

        if ($txAccountId > 0) {
            $txQuery->where(function ($q) use ($txAccountId): void {
                $q->where('account_id', $txAccountId)
                    ->orWhere('to_account_id', $txAccountId);
            });
        }

        $transactions = $txQuery->limit(100)->get();
        $chatMessages = FinChatMessage::forUser($user)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        return view('finance.index', array_merge($dashboard, [
            'transactions' => $transactions,
            'chatMessages' => $chatMessages,
            'filters' => [
                'recap_month' => $recapMonth,
                'recap_year' => $recapYear,
                'tx_type' => $txType,
                'tx_account_id' => $txAccountId > 0 ? $txAccountId : '',
            ],
            'bulanOptions' => config('opstik.bulan', []),
            'tahunOptions' => range($now->year, $now->year - 5),
        ]));
    }

    public function updateSettings(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'base_currency' => ['required', Rule::in(['IDR', 'USD'])],
            'monthly_budget_target' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
        ]);

        $setting = FinSetting::query()->firstOrNew(['user_id' => $user->id]);
        $setting->user_id = $user->id;
        $setting->base_currency = strtoupper($validated['base_currency']);
        $setting->monthly_budget_target = round((float) $validated['monthly_budget_target'], 2);
        $setting->save();

        return $this->respondSuccess(
            $request,
            'Pengaturan Private F&P udah disimpan ya.',
            ['setting' => $setting]
        );
    }

    public function storeAccount(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateAccount($request);

        $account = new FinAccount([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'currency' => strtoupper($validated['currency'] ?? 'IDR'),
            'current_balance' => round((float) $validated['current_balance'], 2),
            'institution' => $validated['institution'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);
        $account->user_id = $user->id;
        $account->save();

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Akun \"{$account->name}\" berhasil ditambahin nih!",
            ['account' => $account],
            201
        );
    }

    public function updateAccount(Request $request, FinAccount $account): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($account, $user);

        $validated = $this->validateAccount($request);

        $account->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'currency' => strtoupper($validated['currency'] ?? $account->currency ?? 'IDR'),
            'current_balance' => round((float) $validated['current_balance'], 2),
            'institution' => $validated['institution'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Akun \"{$account->name}\" udah di-update ya.",
            ['account' => $account]
        );
    }

    public function destroyAccount(Request $request, FinAccount $account): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($account, $user);

        $name = $account->name;
        DB::transaction(function () use ($account, $user): void {
            FinTransaction::query()
                ->where('user_id', $user->id)
                ->where('account_id', $account->id)
                ->delete();

            FinTransaction::query()
                ->where('user_id', $user->id)
                ->where('to_account_id', $account->id)
                ->update(['to_account_id' => null]);

            FinAsset::query()
                ->where('user_id', $user->id)
                ->where('account_id', $account->id)
                ->update(['account_id' => null]);

            $account->delete();
        });

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Akun \"{$name}\" udah dihapus ya."
        );
    }

    public function storeTransaction(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'type' => ['required', Rule::in(FinTransaction::TYPES)],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('fin_accounts', 'id')->where('user_id', $user->id),
            ],
            'to_account_id' => [
                'nullable',
                'integer',
                Rule::exists('fin_accounts', 'id')->where('user_id', $user->id),
                'required_if:type,transfer',
                'different:account_id',
            ],
            'liability_id' => [
                'nullable',
                'integer',
                Rule::exists('fin_liabilities', 'id')->where('user_id', $user->id),
            ],
            'liability_ids' => ['nullable', 'array', 'max:50'],
            'liability_ids.*' => [
                'integer',
                Rule::exists('fin_liabilities', 'id')->where('user_id', $user->id),
            ],
            'liability_modes' => ['nullable', 'array'],
            'liability_modes.*' => ['string', Rule::in(['installment', 'full'])],
            'asset_id' => [
                'nullable',
                'integer',
                Rule::exists('fin_assets', 'id')->where('user_id', $user->id),
                'required_if:type,asset_buy,asset_sell',
            ],
            'asset_quantity' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'category' => ['required_if:type,income,expense', 'nullable', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $amount = round((float) $validated['amount'], 2);
        $type = $validated['type'];

        $selectedLiabilityIds = [];
        if ($type === 'debt_payment') {
            $rawIds = [];
            if (! empty($validated['liability_ids']) && is_array($validated['liability_ids'])) {
                $rawIds = $validated['liability_ids'];
            }
            if (! empty($validated['liability_id'])) {
                $rawIds[] = $validated['liability_id'];
            }
            $selectedLiabilityIds = array_values(array_unique(array_filter(
                array_map(static fn ($id): int => (int) $id, $rawIds),
                static fn (int $id): bool => $id > 0
            )));

            if ($selectedLiabilityIds === []) {
                throw ValidationException::withMessages([
                    'liability_ids' => ['Pilih minimal satu item utang/kewajiban yang ingin dibayar.'],
                ]);
            }
        }

        $category = trim((string) ($validated['category'] ?? ''));
        if ($category === '') {
            $category = match ($type) {
                'transfer' => 'Transfer Antar Akun',
                'debt_payment' => 'Pembayaran Utang',
                'asset_buy' => 'Transfer Akun ke Aset',
                'asset_sell' => 'Pencairan Aset ke Akun',
                default => 'Lainnya',
            };
        }

        $transaction = DB::transaction(function () use ($user, $validated, $type, $category, $amount, $selectedLiabilityIds): FinTransaction {
            $account = FinAccount::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($validated['account_id']);
            $this->authorizeOwnership($account, $user);

            $toAccount = null;
            $primaryLiabilityId = null;
            $debtAllocations = null;
            $asset = null;
            $recordedAssetQty = null;

            if ($type === 'transfer') {
                $toAccount = FinAccount::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->findOrFail($validated['to_account_id']);
                $this->authorizeOwnership($toAccount, $user);
            } elseif ($type === 'debt_payment') {
                $selectedLiabilities = [];
                $totalRemainingIdr = 0.0;

                foreach ($selectedLiabilityIds as $liabilityId) {
                    $lib = FinLiability::query()
                        ->where('user_id', $user->id)
                        ->lockForUpdate()
                        ->findOrFail($liabilityId);
                    $this->authorizeOwnership($lib, $user);

                    if ((float) $lib->remaining_amount <= 0) {
                        throw ValidationException::withMessages([
                            'liability_ids' => ["Kewajiban \"{$lib->name}\" sudah lunas (sisa Rp 0), hapus dari pilihan pembayaran ya."],
                        ]);
                    }

                    $selectedLiabilities[] = $lib;
                    $totalRemainingIdr = round($totalRemainingIdr + (float) $lib->remaining_amount, 2);
                }

                $paidIdr = $this->convertAmountBetweenCurrencies(
                    $amount,
                    (string) $account->currency,
                    'IDR'
                );

                if ($paidIdr > ($totalRemainingIdr + 0.01)) {
                    $fmtPaid = 'Rp '.number_format($paidIdr, 0, ',', '.');
                    $fmtRemaining = 'Rp '.number_format($totalRemainingIdr, 0, ',', '.');
                    throw ValidationException::withMessages([
                        'amount' => ["Nominal pembayaran ({$fmtPaid}) melebihi total sisa utang yang dipilih ({$fmtRemaining}). Kurangi nominalnya atau pilih utang lain."],
                    ]);
                }

                $account->current_balance = round((float) $account->current_balance - $amount, 2);
                $account->save();

                $liabilityModes = is_array($validated['liability_modes'] ?? null) ? $validated['liability_modes'] : [];
                $itemCaps = [];
                $sumItemCaps = 0.0;
                foreach ($selectedLiabilities as $lib) {
                    $libRemaining = round((float) $lib->remaining_amount, 2);
                    $mode = (string) ($liabilityModes[$lib->id] ?? 'full');
                    $monthlyInstallment = round((float) ($lib->monthly_installment ?? 0), 2);
                    $cap = ($mode === 'installment' && $monthlyInstallment > 0)
                        ? min($libRemaining, $monthlyInstallment)
                        : $libRemaining;
                    $itemCaps[$lib->id] = $cap;
                    $sumItemCaps = round($sumItemCaps + $cap, 2);
                }

                $remainingToAllocate = min($paidIdr, $totalRemainingIdr);
                $appliedById = [];

                // Pass 1: Allocate according to each liability's chosen mode (installment or full remaining)
                foreach ($selectedLiabilities as $lib) {
                    if ($remainingToAllocate <= 0.0) {
                        break;
                    }
                    $payHere = min($itemCaps[$lib->id], round($remainingToAllocate, 2));
                    if ($payHere <= 0.0) {
                        continue;
                    }
                    $appliedById[$lib->id] = $payHere;
                    $remainingToAllocate = max(0.0, round($remainingToAllocate - $payHere, 2));
                }

                // Pass 2: If custom amount exceeds installment sum (still <= totalRemainingIdr), apply remainder toward principal
                if ($remainingToAllocate > 0.009) {
                    foreach ($selectedLiabilities as $lib) {
                        if ($remainingToAllocate <= 0.0) {
                            break;
                        }
                        $libRemaining = round((float) $lib->remaining_amount, 2);
                        $already = $appliedById[$lib->id] ?? 0.0;
                        $extraRoom = max(0.0, round($libRemaining - $already, 2));
                        if ($extraRoom <= 0.0) {
                            continue;
                        }
                        $extraPay = min($extraRoom, round($remainingToAllocate, 2));
                        $appliedById[$lib->id] = round($already + $extraPay, 2);
                        $remainingToAllocate = max(0.0, round($remainingToAllocate - $extraPay, 2));
                    }
                }

                $debtAllocations = [];
                foreach ($selectedLiabilities as $lib) {
                    $payHere = round($appliedById[$lib->id] ?? 0.0, 2);
                    if ($payHere <= 0.0) {
                        continue;
                    }

                    $lib->remaining_amount = max(0.0, round((float) $lib->remaining_amount - $payHere, 2));
                    $lib->save();

                    $debtAllocations[] = [
                        'liability_id' => $lib->id,
                        'name' => $lib->name,
                        'applied_idr' => $payHere,
                    ];
                }

                $primaryLiabilityId = $debtAllocations[0]['liability_id'] ?? $selectedLiabilities[0]->id;
            } elseif (in_array($type, ['asset_buy', 'asset_sell'], true)) {
                $asset = FinAsset::query()
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->findOrFail($validated['asset_id']);
                $this->authorizeOwnership($asset, $user);
            }

            if ($type === 'income') {
                $account->current_balance = round((float) $account->current_balance + $amount, 2);
                $account->save();
            } elseif ($type === 'expense') {
                $account->current_balance = round((float) $account->current_balance - $amount, 2);
                $account->save();
            } elseif ($type === 'transfer' && $toAccount !== null) {
                $account->current_balance = round((float) $account->current_balance - $amount, 2);
                $account->save();

                $credited = $this->convertAmountBetweenCurrencies(
                    $amount,
                    (string) $account->currency,
                    (string) $toAccount->currency
                );
                $toAccount->current_balance = round((float) $toAccount->current_balance + $credited, 2);
                $toAccount->save();
            } elseif (in_array($type, ['asset_buy', 'asset_sell'], true) && $asset !== null) {
                $amountInAssetCurrency = $this->convertAmountBetweenCurrencies(
                    $amount,
                    (string) $account->currency,
                    (string) ($asset->currency ?: 'IDR')
                );

                $explicitQty = isset($validated['asset_quantity']) && (float) $validated['asset_quantity'] > 0
                    ? round((float) $validated['asset_quantity'], 8)
                    : null;

                if ($explicitQty !== null) {
                    $recordedAssetQty = $explicitQty;
                } elseif ((float) $asset->current_price > 0) {
                    $recordedAssetQty = round($amountInAssetCurrency / (float) $asset->current_price, 8);
                } else {
                    throw ValidationException::withMessages([
                        'asset_quantity' => ['Isi jumlah unit aset yang ditransfer karena harga aset saat ini masih 0.'],
                    ]);
                }

                if ($type === 'asset_sell' && $recordedAssetQty > ((float) $asset->quantity + 0.00000001)) {
                    $fmtOwned = rtrim(rtrim(number_format((float) $asset->quantity, 8, ',', '.'), '0'), ',') ?: '0';
                    throw ValidationException::withMessages([
                        'asset_quantity' => ["Jumlah unit aset yang dicairkan melebihi kepemilikan saat ini (tersedia {$fmtOwned})."],
                    ]);
                }

                if ($type === 'asset_buy') {
                    $account->current_balance = round((float) $account->current_balance - $amount, 2);
                    $account->save();

                    $oldQty = max(0.0, (float) $asset->quantity);
                    $newQty = round($oldQty + $recordedAssetQty, 8);
                    $oldCost = $oldQty * (float) $asset->avg_buy_price;
                    if ($newQty > 0) {
                        $asset->avg_buy_price = round(($oldCost + $amountInAssetCurrency) / $newQty, 4);
                    }
                    $asset->quantity = $newQty;
                    $asset->save();
                } else {
                    $account->current_balance = round((float) $account->current_balance + $amount, 2);
                    $account->save();

                    $asset->quantity = max(0.0, round((float) $asset->quantity - $recordedAssetQty, 8));
                    $asset->save();
                }
            }

            $tx = new FinTransaction([
                'account_id' => $account->id,
                'to_account_id' => $toAccount?->id,
                'liability_id' => $primaryLiabilityId,
                'debt_allocations' => $debtAllocations,
                'asset_id' => $asset?->id,
                'type' => $type,
                'category' => $category,
                'amount' => $amount,
                'asset_quantity' => $recordedAssetQty,
                'transaction_date' => $validated['transaction_date'],
                'notes' => $validated['notes'] ?? null,
            ]);
            $tx->user_id = $user->id;
            $tx->save();

            return $tx;
        });

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            'Transaksi udah dicatat & saldo otomatis sinkron!',
            ['transaction' => $transaction->load([
                'account:id,name,currency',
                'toAccount:id,name,currency',
                'liability:id,name',
                'asset:id,name,symbol,currency',
            ])],
            201
        );
    }

    public function destroyTransaction(Request $request, FinTransaction $transaction): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($transaction, $user);

        DB::transaction(function () use ($transaction, $user): void {
            $amount = round((float) $transaction->amount, 2);
            $account = FinAccount::query()->lockForUpdate()->find($transaction->account_id);

            if ($account !== null && (int) $account->user_id === (int) $user->id) {
                if ($transaction->type === 'income') {
                    $account->current_balance = round((float) $account->current_balance - $amount, 2);
                    $account->save();
                } elseif (in_array($transaction->type, ['expense', 'transfer', 'debt_payment', 'asset_buy'], true)) {
                    $account->current_balance = round((float) $account->current_balance + $amount, 2);
                    $account->save();

                    if ($transaction->type === 'transfer' && $transaction->to_account_id !== null) {
                        $toAccount = FinAccount::query()->lockForUpdate()->find($transaction->to_account_id);
                        if ($toAccount !== null && (int) $toAccount->user_id === (int) $user->id) {
                            $debited = $this->convertAmountBetweenCurrencies(
                                $amount,
                                (string) $account->currency,
                                (string) $toAccount->currency
                            );
                            $toAccount->current_balance = round((float) $toAccount->current_balance - $debited, 2);
                            $toAccount->save();
                        }
                    } elseif ($transaction->type === 'debt_payment') {
                        $allocations = is_array($transaction->debt_allocations) && $transaction->debt_allocations !== []
                            ? $transaction->debt_allocations
                            : ($transaction->liability_id !== null
                                ? [[
                                    'liability_id' => $transaction->liability_id,
                                    'applied_idr' => $this->convertAmountBetweenCurrencies(
                                        $amount,
                                        (string) $account->currency,
                                        'IDR'
                                    ),
                                ]]
                                : []);

                        foreach ($allocations as $entry) {
                            $libId = (int) ($entry['liability_id'] ?? 0);
                            $appliedIdr = round((float) ($entry['applied_idr'] ?? 0), 2);
                            if ($libId <= 0 || $appliedIdr <= 0) {
                                continue;
                            }

                            $liability = FinLiability::query()->lockForUpdate()->find($libId);
                            if ($liability !== null && (int) $liability->user_id === (int) $user->id) {
                                $restoredRemaining = round((float) $liability->remaining_amount + $appliedIdr, 2);
                                if ((float) $liability->total_amount > 0) {
                                    $restoredRemaining = min((float) $liability->total_amount, $restoredRemaining);
                                }
                                $liability->remaining_amount = $restoredRemaining;
                                $liability->save();
                            }
                        }
                    } elseif ($transaction->type === 'asset_buy' && $transaction->asset_id !== null && (float) ($transaction->asset_quantity ?? 0) > 0) {
                        $asset = FinAsset::query()->lockForUpdate()->find($transaction->asset_id);
                        if ($asset !== null && (int) $asset->user_id === (int) $user->id) {
                            $boughtQty = (float) $transaction->asset_quantity;
                            $currentTotalCost = (float) $asset->quantity * (float) $asset->avg_buy_price;
                            $amountInAssetCurrency = $this->convertAmountBetweenCurrencies(
                                $amount,
                                (string) $account->currency,
                                (string) ($asset->currency ?: 'IDR')
                            );
                            $restoredQty = max(0.0, round((float) $asset->quantity - $boughtQty, 8));
                            $asset->avg_buy_price = $restoredQty > 0
                                ? max(0.0, round(($currentTotalCost - $amountInAssetCurrency) / $restoredQty, 4))
                                : 0.0;
                            $asset->quantity = $restoredQty;
                            $asset->save();
                        }
                    }
                } elseif ($transaction->type === 'asset_sell') {
                    $account->current_balance = round((float) $account->current_balance - $amount, 2);
                    $account->save();

                    if ($transaction->asset_id !== null && (float) ($transaction->asset_quantity ?? 0) > 0) {
                        $asset = FinAsset::query()->lockForUpdate()->find($transaction->asset_id);
                        if ($asset !== null && (int) $asset->user_id === (int) $user->id) {
                            $asset->quantity = round((float) $asset->quantity + (float) $transaction->asset_quantity, 8);
                            $asset->save();
                        }
                    }
                }
            }

            $transaction->delete();
        });

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            'Transaksi dihapus & saldo akun/aset/utang udah disesuaikan balik.'
        );
    }

    public function storeAsset(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateAsset($request, $user);

        if (! empty($validated['account_id'])) {
            $account = FinAccount::query()
                ->where('user_id', $user->id)
                ->findOrFail($validated['account_id']);
            $this->authorizeOwnership($account, $user);
        }

        $symbol = isset($validated['symbol']) && trim((string) $validated['symbol']) !== ''
            ? strtoupper(trim((string) $validated['symbol']))
            : null;
        $coingeckoId = isset($validated['coingecko_id']) && trim((string) $validated['coingecko_id']) !== ''
            ? strtolower(trim((string) $validated['coingecko_id']))
            : null;

        $asset = new FinAsset([
            'account_id' => $validated['account_id'] ?? null,
            'type' => $validated['type'],
            'name' => $validated['name'],
            'symbol' => $symbol,
            'coingecko_id' => $coingeckoId,
            'quantity' => (float) $validated['quantity'],
            'avg_buy_price' => (float) $validated['avg_buy_price'],
            'current_price' => (float) $validated['current_price'],
            'currency' => strtoupper($validated['currency'] ?? 'IDR'),
            'is_auto_price' => $request->boolean('is_auto_price'),
        ]);
        $asset->user_id = $user->id;
        $asset->save();

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Aset \"{$asset->name}\" berhasil ditambahkan ke portofolio!",
            ['asset' => $asset],
            201
        );
    }

    public function updateAsset(Request $request, FinAsset $asset): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($asset, $user);

        $validated = $this->validateAsset($request, $user);

        if (! empty($validated['account_id'])) {
            $account = FinAccount::query()
                ->where('user_id', $user->id)
                ->findOrFail($validated['account_id']);
            $this->authorizeOwnership($account, $user);
        }

        $symbol = isset($validated['symbol']) && trim((string) $validated['symbol']) !== ''
            ? strtoupper(trim((string) $validated['symbol']))
            : null;
        $coingeckoId = isset($validated['coingecko_id']) && trim((string) $validated['coingecko_id']) !== ''
            ? strtolower(trim((string) $validated['coingecko_id']))
            : null;

        $asset->update([
            'account_id' => $validated['account_id'] ?? null,
            'type' => $validated['type'],
            'name' => $validated['name'],
            'symbol' => $symbol,
            'coingecko_id' => $coingeckoId,
            'quantity' => (float) $validated['quantity'],
            'avg_buy_price' => (float) $validated['avg_buy_price'],
            'current_price' => (float) $validated['current_price'],
            'currency' => strtoupper($validated['currency'] ?? $asset->currency ?? 'IDR'),
            'is_auto_price' => $request->boolean('is_auto_price'),
        ]);

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Aset \"{$asset->name}\" udah diperbarui ya.",
            ['asset' => $asset]
        );
    }

    public function destroyAsset(Request $request, FinAsset $asset): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($asset, $user);

        $name = $asset->name;
        DB::transaction(function () use ($asset, $user): void {
            FinTransaction::query()
                ->where('user_id', $user->id)
                ->where('asset_id', $asset->id)
                ->update(['asset_id' => null]);

            $asset->delete();
        });

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Aset \"{$name}\" udah dihapus dari portofolio."
        );
    }

    public function storeLiability(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $this->validateLiability($request);

        $liability = new FinLiability([
            'name' => $validated['name'],
            'lender' => $validated['lender'] ?? null,
            'total_amount' => round((float) $validated['total_amount'], 2),
            'remaining_amount' => round((float) $validated['remaining_amount'], 2),
            'monthly_installment' => isset($validated['monthly_installment'])
                ? round((float) $validated['monthly_installment'], 2)
                : null,
            'due_date' => $validated['due_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);
        $liability->user_id = $user->id;
        $liability->save();

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Kewajiban \"{$liability->name}\" udah dicatat ya.",
            ['liability' => $liability],
            201
        );
    }

    public function updateLiability(Request $request, FinLiability $liability): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($liability, $user);

        $validated = $this->validateLiability($request);

        $liability->update([
            'name' => $validated['name'],
            'lender' => $validated['lender'] ?? null,
            'total_amount' => round((float) $validated['total_amount'], 2),
            'remaining_amount' => round((float) $validated['remaining_amount'], 2),
            'monthly_installment' => isset($validated['monthly_installment'])
                ? round((float) $validated['monthly_installment'], 2)
                : null,
            'due_date' => $validated['due_date'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Kewajiban \"{$liability->name}\" udah di-update ya.",
            ['liability' => $liability]
        );
    }

    public function destroyLiability(Request $request, FinLiability $liability): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwnership($liability, $user);

        $name = $liability->name;
        DB::transaction(function () use ($liability, $user): void {
            FinTransaction::query()
                ->where('user_id', $user->id)
                ->where('liability_id', $liability->id)
                ->update(['liability_id' => null]);

            $liability->delete();
        });

        $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Kewajiban \"{$name}\" udah dihapus ya."
        );
    }

    public function chatAi(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        $question = trim((string) $validated['message']);
        if ($question === '') {
            throw ValidationException::withMessages([
                'message' => ['Pertanyaan atau pesan ke AI nggak boleh kosong ya.'],
            ]);
        }

        $history = FinChatMessage::forUser($user)
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        $result = $this->aiConsultant->reply($user, $question, $history);

        $userMsg = new FinChatMessage([
            'role' => 'user',
            'content' => $question,
            'source' => null,
        ]);
        $userMsg->user_id = $user->id;
        $userMsg->save();

        $assistantMsg = new FinChatMessage([
            'role' => 'assistant',
            'content' => $result['reply'],
            'source' => $result['source'],
        ]);
        $assistantMsg->user_id = $user->id;
        $assistantMsg->save();

        return response()->json([
            'success' => true,
            'user_message' => [
                'id' => $userMsg->id,
                'role' => $userMsg->role,
                'content' => $userMsg->content,
                'time' => $userMsg->created_at?->timezone(config('app.timezone'))->format('H:i') ?? now()->format('H:i'),
            ],
            'assistant_message' => [
                'id' => $assistantMsg->id,
                'role' => $assistantMsg->role,
                'content' => $assistantMsg->content,
                'source' => $assistantMsg->source,
                'time' => $assistantMsg->created_at?->timezone(config('app.timezone'))->format('H:i') ?? now()->format('H:i'),
            ],
        ]);
    }

    public function clearChatAi(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        FinChatMessage::forUser($user)->delete();

        return $this->respondSuccess(
            $request,
            'Riwayat obrolan konsultan AI udah dibersihin.'
        );
    }

    public function syncPrices(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $result = $this->pricingService->syncUserAssets($user, true);
        $this->recapService->captureMonthlySnapshot($user);

        $formattedRate = 'Rp '.number_format((float) $result['usd_idr_rate'], 0, ',', '.');
        $message = "Sinkronisasi harga selesai: {$result['synced']} aset diperbarui (Kurs USD/IDR: {$formattedRate})";
        if ($result['failed'] > 0) {
            $message .= ", {$result['failed']} pakai harga terakhir (fallback aman).";
        } else {
            $message .= '.';
        }

        return $this->respondSuccess($request, $message, ['sync' => $result]);
    }

    public function storeSnapshot(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $snapshot = $this->recapService->captureMonthlySnapshot($user);

        return $this->respondSuccess(
            $request,
            "Snapshot Net Worth bulan {$snapshot->month}/{$snapshot->year} berhasil disimpan!",
            ['snapshot' => $snapshot]
        );
    }

    private function authorizeOwnership(Model $model, User $user): void
    {
        if ((int) $model->getAttribute('user_id') !== (int) $user->id) {
            abort(403, 'Akses ditolak: data ini bukan milik akun kamu.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAccount(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(FinAccount::TYPES)],
            'currency' => ['nullable', Rule::in(['IDR', 'USD'])],
            'current_balance' => ['required', 'numeric', 'min:-999999999999999', 'max:999999999999999'],
            'institution' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAsset(Request $request, User $user): array
    {
        return $request->validate([
            'account_id' => [
                'nullable',
                'integer',
                Rule::exists('fin_accounts', 'id')->where('user_id', $user->id),
            ],
            'type' => ['required', Rule::in(FinAsset::TYPES)],
            'name' => ['required', 'string', 'max:150'],
            'symbol' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9.\-=]+$/'],
            'coingecko_id' => ['nullable', 'string', 'max:100', 'regex:/^[a-zA-Z0-9\-]+$/'],
            'quantity' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'avg_buy_price' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'current_price' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'currency' => ['nullable', Rule::in(['IDR', 'USD'])],
            'is_auto_price' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLiability(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'lender' => ['nullable', 'string', 'max:120'],
            'total_amount' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'remaining_amount' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'monthly_installment' => ['nullable', 'numeric', 'min:0', 'max:999999999999999'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((float) $validated['remaining_amount'] > ((float) $validated['total_amount'] + 0.01)) {
            throw ValidationException::withMessages([
                'remaining_amount' => ['Sisa utang nggak boleh lebih besar dari total awal kewajiban.'],
            ]);
        }

        return $validated;
    }

    private function convertAmountBetweenCurrencies(float $amount, string $fromCurrency, string $toCurrency): float
    {
        $from = strtoupper(trim($fromCurrency ?: 'IDR'));
        $to = strtoupper(trim($toCurrency ?: 'IDR'));

        if ($from === $to) {
            return round($amount, 2);
        }

        $usdIdr = $this->pricingService->getUsdIdrRate();

        if ($from === 'USD' && $to === 'IDR') {
            return round($amount * $usdIdr, 2);
        }

        if ($from === 'IDR' && $to === 'USD') {
            return round($amount / $usdIdr, 2);
        }

        return round($amount, 2);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function respondSuccess(
        Request $request,
        string $message,
        array $payload = [],
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'success' => true,
                'message' => $message,
            ], $payload), $status);
        }

        $returnTab = (string) $request->input('return_tab', '');
        $validTabs = ['transactions', 'accounts', 'assets', 'liabilities', 'recap', 'advisor'];
        $routeParams = in_array($returnTab, $validTabs, true) ? ['tab' => $returnTab] : [];

        return redirect()
            ->route('finance.index', $routeParams)
            ->with('success', $message);
    }
}
