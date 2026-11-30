<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Agenda;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OpstikSeeder extends Seeder
{
    /**
     * Seed canonical Opstik accounts, sample team/private reports, agendas, and logs.
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['username' => 'wargaopstik2025'],
            [
                'name' => 'Admin Opstik',
                'full_name' => 'Admin Opstik',
                'email' => 'admin@opstik.local',
                'role' => 'admin',
                'password' => Hash::make('ciumkakiguadulu7x'),
            ]
        );

        $kapus = User::firstOrCreate(
            ['username' => 'kapus'],
            [
                'name' => 'Pak Kapus',
                'full_name' => 'Pak Kapus',
                'email' => 'kapus@opstik.local',
                'role' => 'pimpinan',
                'password' => Hash::make('kapus123'),
            ]
        );

        $agung = User::firstOrCreate(
            ['username' => 'agung'],
            [
                'name' => 'Agung Triono',
                'full_name' => 'Agung Triono',
                'email' => 'agung@opstik.local',
                'role' => 'anggota',
                'password' => Hash::make('opstik123'),
            ]
        );

        $faisal = User::firstOrCreate(
            ['username' => 'faisal'],
            [
                'name' => 'Faisal Hidayat',
                'full_name' => 'Faisal Hidayat',
                'email' => 'faisal@opstik.local',
                'role' => 'anggota',
                'password' => Hash::make('opstik123'),
            ]
        );

        if (Laporan::count() === 0) {
            $today = now();

            $teamReports = [
                [
                    'user_id' => $agung->id,
                    'visibility' => 'team',
                    'nama_pekerjaan' => 'Dukungan Hybrid Rapat Pimpinan Nasional',
                    'tanggal_mulai' => $today->copy()->subDays(1)->toDateString(),
                    'tanggal_selesai' => $today->copy()->subDays(1)->toDateString(),
                    'lokasi' => 'Mersela',
                    'lokasi_detail' => 'Ruang Rapat Utama Lt. 3',
                    'pic' => 'Ibu Ratna (Bagian Umum)',
                    'jenis_rhk' => 'Supporting',
                    'jenis_pekerjaan' => ['Admin Zoom', 'Supporting Hybrid'],
                    'uraian' => "Menyiapkan perangkat laptop host dan akun Zoom Pro\nMengatur routing audio mixer ke sistem ruang rapat\nMelakukan monitoring kestabilan jaringan selama rapat berlangsung",
                    'tim' => ['Agung Triono', 'Nisrina Ismuliati'],
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $faisal->id,
                    'visibility' => 'team',
                    'nama_pekerjaan' => 'Troubleshooting Koneksi LAN dan Access Point Lt. 4',
                    'tanggal_mulai' => $today->copy()->subDays(3)->toDateString(),
                    'tanggal_selesai' => $today->copy()->subDays(3)->toDateString(),
                    'lokasi' => 'Salemba',
                    'lokasi_detail' => 'Gedung B Lantai 4 Sayap Timur',
                    'pic' => 'Pak Hendra',
                    'jenis_rhk' => 'Troubleshooting',
                    'jenis_pekerjaan' => ['Troubleshooting Jaringan dan Perangkat TIK'],
                    'uraian' => "Melakukan pengecekan kabel UTP dan patch panel di rak server lantai 4\nMengganti konektor RJ45 yang mengalami packet loss\nMenguji kecepatan koneksi dan roaming WiFi setelah perbaikan",
                    'tim' => ['Faisal Hidayat', 'Hardianzah'],
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $admin->id,
                    'visibility' => 'team',
                    'nama_pekerjaan' => 'Assesment dan Relayout Jaringan Ruang Kerja Baru',
                    'tanggal_mulai' => $today->copy()->subDays(6)->toDateString(),
                    'tanggal_selesai' => $today->copy()->subDays(5)->toDateString(),
                    'lokasi' => 'Mersela',
                    'lokasi_detail' => 'Sayap Barat Lantai 2',
                    'pic' => 'Pak Budi Santoso',
                    'jenis_rhk' => 'Relayout Jaringan',
                    'jenis_pekerjaan' => ['Assesment dan Relayout Jaringan', 'Support jaringan(hanya pasang jaringan)'],
                    'uraian' => "Melakukan survei titik port LAN dan kebutuhan switch distribusi\nMenarik jalur kabel Cat6 dan merapikan ducting meja kerja\nMelakukan labeling port pada patch panel dan pengujian konektivitas",
                    'tim' => ['Hartono', 'Hirda Muhar Fiyanto', 'Muhammad Mahdi'],
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $agung->id,
                    'visibility' => 'team',
                    'nama_pekerjaan' => 'Live Streaming YouTube Seminar Kebijakan TIK',
                    'tanggal_mulai' => $today->copy()->subMonthNoOverflow()->startOfMonth()->addDays(10)->toDateString(),
                    'tanggal_selesai' => $today->copy()->subMonthNoOverflow()->startOfMonth()->addDays(10)->toDateString(),
                    'lokasi' => 'Luar Gedung',
                    'lokasi_detail' => 'Hotel Bidakara Ruang Birawa',
                    'pic' => 'Ibu Maya (Humas)',
                    'jenis_rhk' => 'Supporting',
                    'jenis_pekerjaan' => ['Admin Youtube', 'Admin Zoom', 'Supporting Hybrid'],
                    'uraian' => "Melakukan instalasi encoder OBS dan capture card HDMI\nMenghubungkan siaran Zoom ke kanal YouTube resmi instansi\nMemastikan audio dan bitrate streaming stabil hingga acara selesai",
                    'tim' => ['Agung Triono', 'Farhan Izzatur Rizqi'],
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $faisal->id,
                    'visibility' => 'team',
                    'nama_pekerjaan' => 'Pemasangan Jaringan Temporer Posko Layanan Publik',
                    'tanggal_mulai' => $today->copy()->subMonthsNoOverflow(2)->startOfMonth()->addDays(14)->toDateString(),
                    'tanggal_selesai' => $today->copy()->subMonthsNoOverflow(2)->startOfMonth()->addDays(14)->toDateString(),
                    'lokasi' => 'Luar Gedung',
                    'lokasi_detail' => 'Lapangan Parkir Timur',
                    'pic' => 'Pak Ridwan',
                    'jenis_rhk' => 'Supporting',
                    'jenis_pekerjaan' => ['Support jaringan(hanya pasang jaringan)'],
                    'uraian' => "Menarik kabel fiber dan memasang router mikrotik untuk booth layanan\nMengkonfigurasi SSID khusus petugas layanan\nMemastikan seluruh perangkat komputer klien terhubung ke jaringan",
                    'tim' => ['Faisal Hidayat', 'Muhammad Mahdi'],
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $admin->id,
                    'visibility' => 'team',
                    'nama_pekerjaan' => 'Perbaikan Konektivitas Video Conference Ruang Pimpinan',
                    'tanggal_mulai' => $today->copy()->toDateString(),
                    'tanggal_selesai' => $today->copy()->toDateString(),
                    'lokasi' => 'Salemba',
                    'lokasi_detail' => 'Ruang Pimpinan Lt. 5',
                    'pic' => 'Sekretaris Pimpinan',
                    'jenis_rhk' => 'Troubleshooting',
                    'jenis_pekerjaan' => ['Troubleshooting Jaringan dan Perangkat TIK', 'Admin Zoom'],
                    'uraian' => "Memeriksa konfigurasi kamera PTZ dan mikrofon konferensi\nMelakukan pembaruan firmware perangkat codec dan pengujian panggilan\nMemastikan koneksi backup LAN aktif sebagai failover",
                    'tim' => ['Hardianzah', 'Nisrina Ismuliati'],
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
            ];

            $createdReports = [];
            foreach ($teamReports as $data) {
                $createdReports[] = Laporan::create($data);
            }

            // Private reports owned by specific users (strictly isolated per user)
            Laporan::create([
                'user_id' => $agung->id,
                'visibility' => 'private',
                'nama_pekerjaan' => 'Catatan Pribadi Konfigurasi VLAN Switch Core',
                'tanggal_mulai' => $today->copy()->subDays(2)->toDateString(),
                'tanggal_selesai' => $today->copy()->subDays(2)->toDateString(),
                'lokasi' => 'Mersela',
                'lokasi_detail' => 'Ruang Server Utama',
                'pic' => 'Agung Triono',
                'jenis_rhk' => null,
                'jenis_pekerjaan' => ['Troubleshooting Jaringan dan Perangkat TIK'],
                'uraian' => "Mencatat pemetaan port trunk antar switch distribusi\nMelakukan backup konfigurasi running-config ke arsip pribadi",
                'tim' => ['Agung Triono'],
                'evidence' => [],
                'bukti_permintaan' => null,
            ]);

            Laporan::create([
                'user_id' => $faisal->id,
                'visibility' => 'private',
                'nama_pekerjaan' => 'Draft Evaluasi Bandwidth Bulanan Salemba',
                'tanggal_mulai' => $today->copy()->subDays(1)->toDateString(),
                'tanggal_selesai' => $today->copy()->subDays(1)->toDateString(),
                'lokasi' => 'Salemba',
                'lokasi_detail' => 'NOC Salemba',
                'pic' => 'Faisal Hidayat',
                'jenis_rhk' => 'Troubleshooting',
                'jenis_pekerjaan' => ['Troubleshooting Jaringan dan Perangkat TIK'],
                'uraian' => "Rekapitulasi grafik utilisasi link ISP utama dan cadangan\nMenyiapkan catatan usulan penambahan bandwidth jam sibuk",
                'tim' => ['Faisal Hidayat'],
                'evidence' => [],
                'bukti_permintaan' => null,
            ]);

            if (ActivityLog::count() === 0) {
                ActivityLog::create([
                    'user_id' => $agung->id,
                    'username' => $agung->username,
                    'aktivitas' => 'Menambahkan laporan: ' . $createdReports[0]->nama_pekerjaan,
                    'laporan_id' => $createdReports[0]->id,
                    'created_at' => $today->copy()->subDays(1),
                ]);
                ActivityLog::create([
                    'user_id' => $faisal->id,
                    'username' => $faisal->username,
                    'aktivitas' => 'Menambahkan laporan: ' . $createdReports[1]->nama_pekerjaan,
                    'laporan_id' => $createdReports[1]->id,
                    'created_at' => $today->copy()->subDays(2),
                ]);
                ActivityLog::create([
                    'user_id' => $admin->id,
                    'username' => $admin->username,
                    'aktivitas' => 'Memperbarui laporan: ' . $createdReports[5]->nama_pekerjaan,
                    'laporan_id' => $createdReports[5]->id,
                    'created_at' => $today->copy()->subHours(3),
                ]);
            }
        }

        if (Agenda::count() === 0) {
            $today = now();

            $agendas = [
                [
                    'user_id' => $kapus->id,
                    'title' => 'Rapat Evaluasi Mingguan Tim Opstik',
                    'tanggal_mulai' => $today->toDateString(),
                    'tanggal_selesai' => $today->toDateString(),
                    'lokasi' => 'Mersela',
                    'lokasi_detail' => 'Ruang Rapat Lantai 2',
                    'jenis_rhk' => 'Supporting',
                    'pic' => 'Pak Kapus',
                    'tim' => ['Agung Triono', 'Faisal Hidayat', 'Hartono'],
                    'uraian' => "Review capaian pekerjaan minggu berjalan\nPenjadwalan tim dukungan hybrid minggu depan",
                    'perkiraan_waktu' => '09:00 - 11:00',
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $admin->id,
                    'title' => 'Dukungan Hybrid Sosialisasi Sistem Informasi',
                    'tanggal_mulai' => $today->toDateString(),
                    'tanggal_selesai' => $today->toDateString(),
                    'lokasi' => 'Salemba',
                    'lokasi_detail' => 'Aula Utama Gedung A',
                    'jenis_rhk' => 'Supporting',
                    'pic' => 'Ibu Sinta',
                    'tim' => ['Farhan Izzatur Rizqi', 'Nisrina Ismuliati'],
                    'uraian' => "Setup akun Zoom Webinar dan live YouTube\nCek audio podium dan layar proyektor",
                    'perkiraan_waktu' => '13:30 - 16:00',
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $kapus->id,
                    'title' => 'Maintenance Berkala Switch & Access Point',
                    'tanggal_mulai' => $today->copy()->addDays(2)->toDateString(),
                    'tanggal_selesai' => $today->copy()->addDays(2)->toDateString(),
                    'lokasi' => 'Mersela',
                    'lokasi_detail' => 'Seluruh Lantai Gedung Utama',
                    'jenis_rhk' => 'Troubleshooting',
                    'pic' => 'Hardianzah',
                    'tim' => ['Hardianzah', 'Hirda Muhar Fiyanto'],
                    'uraian' => "Pengecekan status port PoE switch\nRestart terjadwal AP yang mengalami high latency",
                    'perkiraan_waktu' => '08:00 - 11:30',
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
                [
                    'user_id' => $admin->id,
                    'title' => 'Survei Relayout Jaringan Gedung Arsip',
                    'tanggal_mulai' => $today->copy()->addDays(5)->toDateString(),
                    'tanggal_selesai' => $today->copy()->addDays(6)->toDateString(),
                    'lokasi' => 'Luar Gedung',
                    'lokasi_detail' => 'Gedung Arsip Terpadu',
                    'jenis_rhk' => 'Relayout Jaringan',
                    'pic' => 'Pak Hendro',
                    'tim' => ['Hartono', 'Muhammad Mahdi'],
                    'uraian' => "Pengukuran panjang jalur kabel UTP dan kebutuhan rackmount\nPembuatan topologi usulan",
                    'perkiraan_waktu' => '10:00 - 15:00',
                    'evidence' => [],
                    'bukti_permintaan' => null,
                ],
            ];

            foreach ($agendas as $agendaData) {
                Agenda::create($agendaData);
            }
        }
    }
}
