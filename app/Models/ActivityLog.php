<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $table = 'log_aktivitas';

    protected $fillable = [
        'user_id',
        'username',
        'aktivitas',
        'laporan_id',
        'is_private',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'laporan_id' => 'integer',
            'is_private' => 'boolean',
            'tanggal' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->where('is_private', false)
                ->orWhere(function (Builder $priv) use ($user): void {
                    $priv->where('is_private', true)
                        ->where('user_id', $user->id);
                });
        });
    }

    public function scopeRecentDays(Builder $query, int $days = 7): Builder
    {
        $cutoff = now()->subDays($days);

        if (Schema::hasColumn($this->getTable(), 'tanggal')) {
            return $query->whereRaw('COALESCE(created_at, tanggal) >= ?', [$cutoff])
                ->orderByRaw('COALESCE(created_at, tanggal) DESC')
                ->orderByDesc('id');
        }

        return $query->where('created_at', '>=', $cutoff)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function scopeLatestHistory(Builder $query): Builder
    {
        if (Schema::hasColumn($this->getTable(), 'tanggal')) {
            return $query->orderByRaw('COALESCE(created_at, tanggal) DESC')
                ->orderByDesc('id');
        }

        return $query->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function effectiveTimestamp(): ?CarbonInterface
    {
        return $this->created_at ?? $this->tanggal;
    }

    public static function record(?User $user, string $aktivitas, ?int $laporanId = null, bool $isPrivate = false): self
    {
        return self::create([
            'user_id' => $user?->id,
            'username' => $user?->username ?? 'system',
            'aktivitas' => $aktivitas,
            'laporan_id' => $laporanId,
            'is_private' => $isPrivate,
            'created_at' => now(),
        ]);
    }
}
