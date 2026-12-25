<?php

namespace App\Models;

use App\Casts\LegacyListCast;
use Database\Factories\LaporanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    /** @use HasFactory<LaporanFactory> */
    use HasFactory;

    protected $table = 'laporan';

    protected $fillable = [
        'user_id',
        'visibility',
        'nama_pekerjaan',
        'tanggal_mulai',
        'tanggal_selesai',
        'lokasi',
        'lokasi_detail',
        'pic',
        'jenis_rhk',
        'jenis_pekerjaan',
        'uraian',
        'tim',
        'evidence',
        'bukti_permintaan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'jenis_pekerjaan' => LegacyListCast::class,
            'tim' => LegacyListCast::class,
            'evidence' => LegacyListCast::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->where('visibility', 'team')
                ->orWhere(function (Builder $priv) use ($user): void {
                    $priv->where('visibility', 'private')
                        ->where('user_id', $user->id);
                });
        });
    }

    public function scopeTeam(Builder $query): Builder
    {
        return $query->where('visibility', 'team');
    }

    public function scopePrivateFor(Builder $query, User $user): Builder
    {
        return $query->where('visibility', 'private')
            ->where('user_id', $user->id);
    }

    public function isPrivate(): bool
    {
        return $this->visibility === 'private';
    }

    public function isTeam(): bool
    {
        return $this->visibility === 'team';
    }

    public function fullLocation(): string
    {
        if ($this->lokasi_detail !== null && $this->lokasi_detail !== '') {
            return "{$this->lokasi} - {$this->lokasi_detail}";
        }

        return (string) $this->lokasi;
    }

    public function formattedDate(): string
    {
        if (! $this->tanggal_mulai) {
            return '';
        }

        $bulanMap = config('opstik.bulan', [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ]);

        $day = $this->tanggal_mulai->format('d');
        $month = $bulanMap[(int) $this->tanggal_mulai->format('n')] ?? $this->tanggal_mulai->format('F');
        $year = $this->tanggal_mulai->format('Y');

        return "{$day} {$month} {$year}";
    }

    /**
     * Split multi-line uraian text into clean non-empty lines.
     *
     * @return list<string>
     */
    public function uraianLines(): array
    {
        if ($this->uraian === null || $this->uraian === '') {
            return [];
        }

        $normalized = str_replace(['\\r\\n', '\\n', '\\r', "\r\n", "\r"], "\n", $this->uraian);
        $lines = array_map('trim', explode("\n", $normalized));

        return array_values(array_filter($lines, fn (string $line): bool => $line !== ''));
    }
}
