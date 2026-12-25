<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinTransaction extends Model
{
    public const TYPES = ['income', 'expense', 'transfer', 'debt_payment', 'asset_buy', 'asset_sell'];

    protected $table = 'fin_transactions';

    protected $fillable = [
        'account_id',
        'to_account_id',
        'liability_id',
        'debt_allocations',
        'asset_id',
        'type',
        'category',
        'amount',
        'asset_quantity',
        'transaction_date',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'account_id' => 'integer',
            'to_account_id' => 'integer',
            'liability_id' => 'integer',
            'debt_allocations' => 'array',
            'asset_id' => 'integer',
            'amount' => 'float',
            'asset_quantity' => 'float',
            'transaction_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinAccount::class, 'account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(FinAccount::class, 'to_account_id');
    }

    public function liability(): BelongsTo
    {
        return $this->belongsTo(FinLiability::class, 'liability_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(FinAsset::class, 'asset_id');
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }
}
