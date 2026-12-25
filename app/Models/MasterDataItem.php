<?php

namespace App\Models;

use App\Services\MasterDataService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MasterDataItem extends Model
{
    public const CATEGORIES = [
        'lokasi',
        'jenis_rhk',
        'jenis_pekerjaan',
        'tim',
    ];

    protected $table = 'opstik_master_items';

    protected $fillable = [
        'category',
        'name',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $item): void {
            MasterDataService::clearCache($item->category);
        });

        static::deleted(function (self $item): void {
            MasterDataService::clearCache($item->category);
        });
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
