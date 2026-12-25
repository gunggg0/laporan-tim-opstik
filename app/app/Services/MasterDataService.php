<?php

namespace App\Services;

use App\Models\MasterDataItem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MasterDataService
{
    private const CACHE_PREFIX = 'opstik_master_options_v1_';

    /**
     * Metadata for each managed master data category.
     *
     * @return array<string, array{label: string, description: string, placeholder: string}>
     */
    public static function categoryMeta(): array
    {
        return [
            'lokasi' => [
                'label' => 'Lokasi',
                'description' => 'Pilihan gedung atau lokasi kerja yang muncul di form laporan dan filter.',
                'placeholder' => 'Contoh: Gedung B Lt. 4',
            ],
            'jenis_rhk' => [
                'label' => 'Jenis RHK',
                'description' => 'Kategori RHK untuk laporan Tim Opstik, Dashboard, dan Kalender.',
                'placeholder' => 'Contoh: Pengamanan Infrastruktur',
            ],
            'jenis_pekerjaan' => [
                'label' => 'Jenis Pekerjaan',
                'description' => 'Daftar checklist jenis pekerjaan saat bikin atau edit laporan.',
                'placeholder' => 'Contoh: Maintenance Server & Storage',
            ],
            'tim' => [
                'label' => 'Anggota Tim',
                'description' => 'Daftar nama anggota tim yang bisa dicentang ikut bertugas di laporan.',
                'placeholder' => 'Contoh: Budi Santoso',
            ],
        ];
    }

    /**
     * Get active option names for a master data category, ordered by sort_order & id.
     * Falls back to config("opstik.$category") when the table is missing or empty.
     *
     * @return list<string>
     */
    public static function options(string $category): array
    {
        if (! in_array($category, MasterDataItem::CATEGORIES, true)) {
            return self::configFallback($category);
        }

        if (! Schema::hasTable('opstik_master_items')) {
            return self::configFallback($category);
        }

        return Cache::remember(
            self::cacheKey($category),
            now()->addHours(12),
            function () use ($category): array {
                $hasAny = MasterDataItem::query()
                    ->category($category)
                    ->exists();

                if (! $hasAny) {
                    return self::configFallback($category);
                }

                return MasterDataItem::query()
                    ->category($category)
                    ->active()
                    ->ordered()
                    ->pluck('name')
                    ->map(fn (mixed $name): string => (string) $name)
                    ->values()
                    ->all();
            }
        );
    }

    public static function clearCache(?string $category = null): void
    {
        if ($category !== null && $category !== '') {
            Cache::forget(self::cacheKey($category));

            return;
        }

        foreach (MasterDataItem::CATEGORIES as $cat) {
            Cache::forget(self::cacheKey($cat));
        }
    }

    private static function cacheKey(string $category): string
    {
        return self::CACHE_PREFIX.$category;
    }

    /**
     * @return list<string>
     */
    private static function configFallback(string $category): array
    {
        $raw = config("opstik.{$category}", []);
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_map(fn (mixed $item): string => (string) $item, $raw));
    }
}
