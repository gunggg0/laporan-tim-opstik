<?php

namespace Database\Factories;

use App\Models\Agenda;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Agenda>
 */
class AgendaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tanggal = fake()->dateTimeBetween('now', '+14 days')->format('Y-m-d');

        return [
            'user_id' => User::factory()->pimpinan(),
            'title' => fake()->randomElement([
                'Rapat Koordinasi Operasional TIK',
                'Dukungan Hybrid Event Kementerian',
                'Maintenance Switch & Access Point',
                'Assesment Jaringan Ruang Rapat',
            ]),
            'tanggal_mulai' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'lokasi' => fake()->randomElement(config('opstik.lokasi', ['Mersela', 'Salemba', 'Luar Gedung'])),
            'lokasi_detail' => 'Aula Gedung Utama',
            'jenis_rhk' => fake()->randomElement(config('opstik.jenis_rhk', ['Supporting', 'Troubleshooting', 'Relayout Jaringan'])),
            'pic' => fake()->name(),
            'tim' => ['Agung Triono', 'Hartono'],
            'uraian' => "Persiapan perangkat jaringan dan Zoom meeting\nPendampingan teknis selama acara",
            'perkiraan_waktu' => '09:00 - 12:00',
            'evidence' => [],
            'bukti_permintaan' => null,
        ];
    }
}
