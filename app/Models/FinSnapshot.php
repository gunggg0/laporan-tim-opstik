<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinSnapshot extends Model
{
    protected $table = 'fin_snapshots';

    protected $fillable = [
        'recorded_at',
        'year',
        'month',
        'total_assets',
        'total_liabilities',
        'net_worth',
        'total_income',
        'total_expense',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'recorded_at' => 'date',
            'year' => 'integer',
            'month' => 'integer',
            'total_assets' => 'float',
            'total_liabilities' => 'float',
            'net_worth' => 'float',
            'total_income' => 'float',
            'total_expense' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser(Builder $query, User|int $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }
}
