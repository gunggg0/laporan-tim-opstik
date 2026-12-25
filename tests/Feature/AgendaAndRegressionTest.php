<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Agenda;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgendaAndRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_with_zero_matching_rows_does_not_crash_pagination_and_supports_show_all(): void
    {
        $user = User::factory()->anggota()->create();

        $this->actingAs($user)
            ->get('/?search=TIDAK_ADA_LAPORAN_YANG_COCOK_XYZ')
            ->assertOk()
            ->assertViewHas('laporans', fn ($laporans): bool => $laporans->total() === 0);

        $this->actingAs($user)
            ->get('/?show=all&search=TIDAK_ADA_LAPORAN_YANG_COCOK_XYZ')
            ->assertOk()
            ->assertViewHas('laporans', fn ($laporans): bool => $laporans->total() === 0);
    }

    public function test_lokasi_filter_is_case_insensitive_in_index_and_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        Laporan::factory()->team()->create([
            'user_id' => $admin->id,
            'nama_pekerjaan' => 'Kegiatan Di Luar Gedung Test',
            'lokasi' => 'Luar Gedung',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get('/?lokasi=Luar+gedung')
            ->assertOk()
            ->assertSee('Kegiatan Di Luar Gedung Test');

        $this->actingAs($admin)
            ->get('/?lokasi=Luar+Gedung')
            ->assertOk()
            ->assertSee('Kegiatan Di Luar Gedung Test');

        $this->actingAs($admin)
            ->get('/dashboard?lokasi=Luar+gedung&tahun='.now()->year)
            ->assertOk()
            ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['filtered_total'] === 1);
    }

    public function test_kalender_events_return_plus_one_day_exclusive_end_dates_for_multiday_items(): void
    {
        $user = User::factory()->anggota()->create();

        $agenda = Agenda::factory()->create([
            'title' => 'Agenda Multi Hari Test',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-12',
            'perkiraan_waktu' => '08:30 - 16:00',
        ]);

        $laporan = Laporan::factory()->team()->create([
            'user_id' => $user->id,
            'nama_pekerjaan' => 'Laporan Multi Hari Test',
            'tanggal_mulai' => '2026-09-14',
            'tanggal_selesai' => '2026-09-15',
        ]);

        $events = $this->actingAs($user)
            ->getJson('/kalender/events?start=2026-09-01&end=2026-09-30')
            ->assertOk()
            ->json();

        $agendaEvent = collect($events)->firstWhere('id', 'agenda-'.$agenda->id);
        $this->assertNotNull($agendaEvent);
        $this->assertSame('2026-09-10', $agendaEvent['start']);
        $this->assertSame('2026-09-13', $agendaEvent['end']);

        $laporanEvent = collect($events)->firstWhere('id', 'laporan-'.$laporan->id);
        $this->assertNotNull($laporanEvent);
        $this->assertSame('2026-09-14', $laporanEvent['start']);
        $this->assertSame('2026-09-16', $laporanEvent['end']);
    }

    public function test_agenda_crud_works_for_admin_pimpinan_and_member(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $pimpinan = User::factory()->pimpinan()->create();
        $anggota = User::factory()->anggota()->create();

        $memberAgendaRes = $this->actingAs($anggota)
            ->postJson('/kalender/agendas', [
                'title' => 'Agenda Dibuat Member',
                'tanggal_mulai' => '2026-10-05',
                'start_time' => '08:00',
                'end_time' => '09:30',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $memberAgendaId = $memberAgendaRes->json('agenda.id');

        $this->actingAs($anggota)
            ->deleteJson("/kalender/agendas/{$memberAgendaId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $evidence = UploadedFile::fake()->create('agenda_foto.jpg', 5000, 'image/jpeg');

        $createRes = $this->actingAs($admin)
            ->post('/kalender/agendas', [
                'title' => 'Agenda Baru Admin',
                'tanggal_mulai' => '2026-10-05',
                'tanggal_selesai' => '2026-10-06',
                'lokasi' => 'Mersela',
                'lokasi_detail' => 'Ruang Rapat 1',
                'jenis_rhk' => 'Supporting',
                'pic' => 'Pak Admin',
                'start_time' => '09:00',
                'end_time' => '11:30',
                'uraian' => 'Menyiapkan Zoom dan audio',
                'evidence' => [$evidence],
            ], ['Accept' => 'application/json']);

        $createRes->assertOk()->assertJsonPath('success', true);
        $agendaId = $createRes->json('agenda.id');
        $agenda = Agenda::findOrFail($agendaId);

        $this->assertSame('09:00 - 11:30', $agenda->perkiraan_waktu);
        $this->assertCount(1, $agenda->evidence);
        $storedPath = $agenda->evidence[0];
        Storage::disk('public')->assertExists($storedPath);

        $this->actingAs($anggota)
            ->getJson("/kalender/agendas/{$agendaId}")
            ->assertOk()
            ->assertJsonPath('agenda.start_time', '09:00')
            ->assertJsonPath('agenda.end_time', '11:30');

        // Pimpinan can update and delete agenda
        $this->actingAs($pimpinan)
            ->postJson('/kalender/agendas', [
                'id' => $agendaId,
                'title' => 'Agenda Diupdate Pimpinan',
                'tanggal_mulai' => '2026-10-05',
                'start_time' => '10:00',
                'end_time' => '12:00',
            ])
            ->assertOk()
            ->assertJsonPath('agenda.title', 'Agenda Diupdate Pimpinan')
            ->assertJsonPath('agenda.perkiraan_waktu', '10:00 - 12:00');

        $this->actingAs($pimpinan)
            ->deleteJson("/kalender/agendas/{$agendaId}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('agenda', ['id' => $agendaId]);
        Storage::disk('public')->assertMissing($storedPath);
    }

    public function test_kalender_summary_returns_agendas_visible_laporans_and_monthly_stats(): void
    {
        $admin = User::factory()->admin()->create();

        Agenda::factory()->create([
            'title' => 'Agenda Summary Test',
            'tanggal_mulai' => '2026-11-15',
            'tanggal_selesai' => '2026-11-15',
        ]);

        Laporan::factory()->team()->create([
            'user_id' => $admin->id,
            'nama_pekerjaan' => 'Laporan Summary Test',
            'tanggal_mulai' => '2026-11-15',
            'tanggal_selesai' => '2026-11-15',
            'lokasi' => 'Salemba',
            'jenis_rhk' => 'Troubleshooting',
        ]);

        $this->actingAs($admin)
            ->getJson('/kalender/summary?date=2026-11-15')
            ->assertOk()
            ->assertJsonPath('date', '2026-11-15')
            ->assertJsonPath('stats.total_kegiatan', 1)
            ->assertJsonPath('stats.team_count', 1)
            ->assertJsonPath('agendas.0.title', 'Agenda Summary Test')
            ->assertJsonPath('laporans.0.title', 'Laporan Summary Test');
    }

    public function test_calendar_and_static_info_pages_render_cleanly(): void
    {
        $this->get('/login')->assertOk();

        $user = User::factory()->anggota()->create();

        $this->actingAs($user)->get('/kalender')->assertOk();
        $this->actingAs($user)->get('/agenda')->assertRedirect(route('agenda.index'));
        $this->actingAs($user)->get('/syarat-ketentuan')->assertOk();
        $this->actingAs($user)->get('/hak-cipta')->assertOk();
        $this->actingAs($user)->get('/faq')->assertOk();
    }

    public function test_legacy_database_rows_with_csv_fields_null_user_and_old_casing_work_in_place(): void
    {
        $guestPimpinan = User::factory()->create([
            'username' => 'kapus_legacy',
            'role' => 'guest',
        ]);

        $legacyId = \Illuminate\Support\Facades\DB::table('laporan')->insertGetId([
            'user_id' => null,
            'visibility' => 'team',
            'nama_pekerjaan' => 'Laporan Legacy Dari phpMyAdmin',
            'tanggal_mulai' => '2025-08-07',
            'tanggal_selesai' => null,
            'lokasi' => 'Mersela',
            'lokasi_detail' => 'Ruang Balkon lantai 2',
            'pic' => 'Pak Edi',
            'jenis_rhk' => 'Supporting',
            'jenis_pekerjaan' => 'Admin Zoom, Supporting hybrid, Assesment dan relayout jaringan',
            'uraian' => "Supporting Kamera\nSupporting Jaringan",
            'tim' => 'Agung Triono, Muhammad Mahdi',
            'evidence' => 'uploads/20250707_095539.jpg,uploads/IMG-20250707-WA0013.jpg',
            'bukti_permintaan' => 'uploads/Screenshot 2025-07-07 134414.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $legacyModel = Laporan::findOrFail($legacyId);
        $this->assertSame(['Admin Zoom', 'Supporting hybrid', 'Assesment dan relayout jaringan'], $legacyModel->jenis_pekerjaan);
        $this->assertSame(['Agung Triono', 'Muhammad Mahdi'], $legacyModel->tim);
        $this->assertSame(['uploads/20250707_095539.jpg', 'uploads/IMG-20250707-WA0013.jpg'], $legacyModel->evidence);

        $this->actingAs($guestPimpinan)
            ->get('/')
            ->assertOk()
            ->assertSee('Laporan Legacy Dari phpMyAdmin');

        $this->actingAs($guestPimpinan)
            ->get('/dashboard?tahun=2025')
            ->assertOk();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get("/laporan/{$legacyId}/edit")
            ->assertOk()
            ->assertSee('Supporting Hybrid')
            ->assertSee('Assesment dan Relayout Jaringan');

        $this->actingAs($admin)
            ->get("/laporan/preview?id={$legacyId}")
            ->assertOk()
            ->assertSee('uploads/20250707_095539.jpg');
    }

    public function test_activity_logs_keep_older_history_and_calendar_uses_root_relative_urls_across_port_or_domain_changes(): void
    {
        $user = User::factory()->anggota()->create();

        ActivityLog::create([
            'user_id' => $user->id,
            'username' => $user->username,
            'aktivitas' => 'Aktivitas Lama 45 Hari Lalu',
            'laporan_id' => null,
            'is_private' => false,
            'created_at' => now()->subDays(45),
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'username' => $user->username,
            'aktivitas' => 'Aktivitas Terbaru Hari Ini',
            'laporan_id' => null,
            'is_private' => false,
            'created_at' => now(),
        ]);

        $logsRes = $this->actingAs($user)
            ->getJson('/logs')
            ->assertOk()
            ->json('logs');

        $activities = collect($logsRes)->pluck('aktivitas')->all();
        $this->assertContains('Aktivitas Terbaru Hari Ini', $activities);
        $this->assertContains('Aktivitas Lama 45 Hari Lalu', $activities);

        $calendarHtml = $this->actingAs($user)
            ->withServerVariables([
                'HTTP_HOST' => '192.168.40.104:3000',
                'HTTP_X_FORWARDED_HOST' => 'lto.perpusnas.go.id',
                'HTTP_X_FORWARDED_PROTO' => 'https',
                'HTTP_X_FORWARDED_PORT' => '443',
            ])
            ->get('/kalender')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('const summaryUrl = "\/kalender\/summary";', $calendarHtml);
        $this->assertStringContainsString('const eventsUrl = "\/kalender\/events";', $calendarHtml);
        $this->assertStringContainsString('fetch("\/logs"', $calendarHtml);
        $this->assertStringNotContainsString('http:\/\/192.168.40.104:3000\/kalender\/events', $calendarHtml);
        $this->assertStringNotContainsString('http:\/\/192.168.40.104\/logs', $calendarHtml);
    }
}
