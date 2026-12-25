<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinAsset extends Model
{
    public const TYPES = ['crypto', 'stock', 'gold', 'property', 'other'];

    protected $table = 'fin_assets';

    protected $fillable = [
        'account_id',
        'type',
        'name',
        'symbol',
        'coingecko_id',
        'quantity',
        'avg_buy_price',
        'current_price',
        'currency',
        'is_auto_price',
        'last_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'account_id' => 'integer',
            'quantity' => 'float',
            'avg_buy_price' => 'float',
            'current_price' => 'float',
            'is_auto_price' => 'boolean',
            'last_synced_at' => 'datetime',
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

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }
}
