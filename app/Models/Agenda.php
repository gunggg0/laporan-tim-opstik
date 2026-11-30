<?php

namespace App\Models;

use App\Casts\LegacyListCast;
use Database\Factories\AgendaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agenda extends Model
{
    /** @use HasFactory<AgendaFactory> */
    use HasFactory;

    protected $table = 'agenda';

    protected $fillable = [
        'user_id',
        'title',
        'tanggal_mulai',
        'tanggal_selesai',
        'lokasi',
        'lokasi_detail',
        'jenis_rhk',
        'pic',
        'tim',
        'uraian',
        'perkiraan_waktu',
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
            'tim' => LegacyListCast::class,
            'evidence' => LegacyListCast::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
