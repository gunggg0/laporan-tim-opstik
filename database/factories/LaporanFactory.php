<?php

namespace Database\Factories;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Laporan>
 */
class LaporanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggalMulai = fake()->dateTimeBetween('-2 months', 'now');

        return [
            'user_id' => User::factory(),
            'visibility' => 'team',
            'nama_pekerjaan' => fake()->randomElement([
                'Dukungan Jaringan Rapat Koordinasi',
                'Troubleshooting Akses WiFi Lantai 2',
                'Supporting Hybrid Seminar Nasional',
                'Relayout Kabel LAN Ruang Studio',
            ]),
            'tanggal_mulai' => $tanggalMulai->format('Y-m-d'),
            'tanggal_selesai' => $tanggalMulai->format('Y-m-d'),
            'lokasi' => fake()->randomElement(config('opstik.lokasi', ['Mersela', 'Salemba', 'Luar Gedung'])),
            'lokasi_detail' => 'Ruang Rapat Utama Lt. 2',
            'pic' => fake()->name(),
            'jenis_rhk' => fake()->randomElement(config('opstik.jenis_rhk', ['Supporting', 'Troubleshooting', 'Relayout Jaringan'])),
            'jenis_pekerjaan' => ['Supporting Hybrid'],
            'uraian' => "Melakukan pengecekan perangkat jaringan dan koneksi internet\nMenyiapkan perangkat audio visual dan ruang meeting\nMelakukan monitoring selama kegiatan berlangsung",
            'tim' => ['Agung Triono', 'Faisal Hidayat'],
            'evidence' => [],
            'bukti_permintaan' => null,
        ];
    }

    public function team(): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => 'team',
        ]);
    }

    public function private(?User $owner = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $owner?->id ?? $attributes['user_id'],
            'visibility' => 'private',
            'jenis_rhk' => null,
        ]);
    }
}
