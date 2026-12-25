<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiAndSortingRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_laporan_index_sorting_orders_tanggal_terbaru_and_tanggal_terlama_correctly(): void
    {
        $anggota = User::factory()->anggota()->create();

        $oldest = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'LAPORAN_SORT_TERLAMA',
            'tanggal_mulai' => '2026-01-05',
            'tanggal_selesai' => '2026-01-05',
        ]);

        $middle = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'LAPORAN_SORT_TENGAH',
            'tanggal_mulai' => '2026-06-15',
            'tanggal_selesai' => '2026-06-15',
        ]);

        $newest = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'LAPORAN_SORT_TERBARU',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-11-20',
        ]);

        // Default & explicit tanggal_terbaru: newest first
        foreach (['/', '/?sort_by=tanggal_terbaru'] as $url) {
            $res = $this->actingAs($anggota)
                ->get($url)
                ->assertOk()
                ->assertViewHas('laporans', fn ($laporans): bool => $laporans->pluck('id')->values()->all() === [
                    $newest->id,
                    $middle->id,
                    $oldest->id,
                ]);

            $html = $res->getContent();
            $posNewest = strpos($html, 'LAPORAN_SORT_TERBARU');
            $posMiddle = strpos($html, 'LAPORAN_SORT_TENGAH');
            $posOldest = strpos($html, 'LAPORAN_SORT_TERLAMA');
            $this->assertNotFalse($posNewest);
            $this->assertNotFalse($posMiddle);
            $this->assertNotFalse($posOldest);
            $this->assertLessThan($posMiddle, $posNewest);
            $this->assertLessThan($posOldest, $posMiddle);
        }

        // Explicit tanggal_terlama: oldest first
        $oldestRes = $this->actingAs($anggota)
            ->get('/?sort_by=tanggal_terlama')
            ->assertOk()
            ->assertViewHas('laporans', fn ($laporans): bool => $laporans->pluck('id')->values()->all() === [
                $oldest->id,
                $middle->id,
                $newest->id,
            ]);

        $oldestHtml = $oldestRes->getContent();
        $posOldest = strpos($oldestHtml, 'LAPORAN_SORT_TERLAMA');
        $posMiddle = strpos($oldestHtml, 'LAPORAN_SORT_TENGAH');
        $posNewest = strpos($oldestHtml, 'LAPORAN_SORT_TERBARU');
        $this->assertNotFalse($posOldest);
        $this->assertNotFalse($posMiddle);
        $this->assertNotFalse($posNewest);
        $this->assertLessThan($posMiddle, $posOldest);
        $this->assertLessThan($posNewest, $posMiddle);
    }

    public function test_index_renders_buttons_sort_options_footer_credits_sidebar_rbac_and_no_hashtag_ids(): void
    {
        $admin = User::factory()->admin()->create();
        $anggota = User::factory()->anggota()->create();
        $pimpinan = User::factory()->pimpinan()->create();

        $first = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Pekerjaan UI Check Pertama',
        ]);
        $second = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Pekerjaan UI Check Kedua',
        ]);

        // Anggota (Member) view of /
        $anggotaResponse = $this->actingAs($anggota)->get('/')->assertOk();
        $anggotaResponse
            ->assertSee('Daftar Laporan')
            ->assertSee('Laporan Tim Opstik')
            ->assertDontSee('Planetarium Lounge')
            ->assertDontSee('Kelola laporan Tim Opstik dan catatan kerja Private')
            ->assertSee('Download Word Terpilih')
            ->assertSee('Download Word (Sesuai Filter)')
            ->assertSee('Tanggal Terbaru')
            ->assertSee('Tanggal Terlama')
            ->assertSeeText('Made with 💦 by gungslinger & mahd!k')
            ->assertSeeText('© 2025 Team OpsTIK - PUSDATIN')
            ->assertSeeText('v 2.3.12.07')
            ->assertDontSee('v 2.1.11.5')
            ->assertSee('Syarat & Ketentuan')
            ->assertSee('Hak Cipta')
            ->assertSee('FAQ')
            ->assertSee('Dashboard')
            ->assertSee('Hapus Terpilih')
            ->assertDontSee('Kelola Anggota');

        $this->assertNoVisibleReportHashtags($anggotaResponse->getContent(), [$first->id, $second->id]);

        // Pimpinan view of / also hides Kelola Anggota
        $this->actingAs($pimpinan)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Kelola Anggota');

        // Admin view of / shows Kelola Anggota in sidebar + top buttons + footer
        $adminResponse = $this->actingAs($admin)->get('/')->assertOk();
        $adminResponse
            ->assertSee('Kelola Anggota')
            ->assertSee('Download Word Terpilih')
            ->assertSee('Download Word (Sesuai Filter)')
            ->assertSeeText('Made with 💦 by gungslinger & mahd!k')
            ->assertSeeText('© 2025 Team OpsTIK - PUSDATIN')
            ->assertSeeText('v 2.3.12.07');

        $this->assertNoVisibleReportHashtags($adminResponse->getContent(), [$first->id, $second->id]);
    }

    public function test_users_page_renders_for_admin_and_create_form_matches_updated_labels(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_ui_test']);
        $anggota = User::factory()->anggota()->create(['username' => 'anggota_ui_test']);

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertSee('Kelola Anggota')
            ->assertSee('Member')
            ->assertDontSee('Kelola Pengguna')
            ->assertSee('Tambah User')
            ->assertSee('Edit User & Role')
            ->assertSee('admin_ui_test')
            ->assertSee('anggota_ui_test');

        $this->actingAs($anggota)
            ->get('/laporan/create')
            ->assertOk()
            ->assertSee('Buat Rekomendasi AI')
            ->assertSee('Refresh Ide Lain')
            ->assertSee('Supporting Jaringan dan Perangkat TIK')
            ->assertSee('Bukti Tiket/Surat/Instruksi/Pesan Permintaan')
            ->assertSee('ZIP, dan EXE ditolak')
            ->assertSee('Pilih Visibilitas Laporan')
            ->assertSee('pas sama tugas dirimu, nih.')
            ->assertSee('seret gambarnya ke sini')
            ->assertSee('Belum ada file yang dipilih')
            ->assertDontSee('Pilih Visibilitas Laporan, Yuk!')
            ->assertDontSee('seret gambarnya ke sini, yuk')
            ->assertDontSee('Belum ada file yang dipilih nih')
            ->assertDontSee('Formulir Pelaporan OpsTIK')
            ->assertDontSee('Klasifikasi Laporan')
            ->assertDontSee('Bagian Pertama')
            ->assertDontSee('Bagian Kedua')
            ->assertDontSee('Bagian Ketiga')
            ->assertDontSee('Menentukan isolasi akses')
            ->assertDontSee('sesuai konteks OpsTIK')
            ->assertDontSee('>Default<', false)
            ->assertDontSee('>Terisolasi<', false);
    }

    public function test_login_page_and_dashboard_charts_match_updated_ui(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeText('Portal OpsTIK')
            ->assertSeeText('Nggak Pake Ribet.')
            ->assertSeeText('Made with 💦 by gungslinger & mahd!k')
            ->assertSeeText('v 2.3.12.07')
            ->assertDontSee('Yuk Login Dulu')
            ->assertDontSee('Nggak Pakai Ribet')
            ->assertDontSee('Command Center Pelaporan')
            ->assertDontSee('Operasional Teknologi Informasi & Komunikasi');

        $anggota = User::factory()->anggota()->create();

        $this->actingAs($anggota)
            ->get('/dashboard')
            ->assertOk()
            ->assertSeeText('Portal OpsTIK')
            ->assertDontSee('Audit trail operasional sistem OpsTIK')
            ->assertDontSee('Ringkasan metrik laporan tim')
            ->assertDontSee('Aktivitas bulan berjalan')
            ->assertDontSee('Terisolasi khusus akun Anda')
            ->assertDontSee('Database operasional Tim Opstik')
            ->assertDontSee('Sesuai cakupan akses Anda')
            ->assertSeeHtmlInOrder([
                "document.getElementById('lokasiChart')",
                "type: 'doughnut'",
                "document.getElementById('rhkChart')",
                "type: 'polarArea'",
            ]);

        $this->actingAs($anggota)
            ->get('/kalender')
            ->assertOk()
            ->assertDontSee('Jadwal agenda operasional terintegrasi')
            ->assertDontSee('Klik tanggal untuk detail harian')
            ->assertSeeHtml('border-dashed border-[#D6CEE0]')
            ->assertSeeHtml('id="agenda_evidence"')
            ->assertSeeHtml('id="agenda_bukti"');
    }

    public function test_preview_and_history_pages_do_not_display_report_hashtag_ids(): void
    {
        $anggota = User::factory()->anggota()->create();

        $first = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Preview Tanpa Hashtag Satu',
        ]);
        $second = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Preview Tanpa Hashtag Dua',
        ]);

        $previewSingle = $this->actingAs($anggota)
            ->get("/laporan/preview?id={$first->id}")
            ->assertOk()
            ->assertSee('Preview Tanpa Hashtag Satu');
        $this->assertNoVisibleReportHashtags($previewSingle->getContent(), [$first->id, $second->id]);

        $previewMultiple = $this->actingAs($anggota)
            ->get("/laporan/preview?ids={$first->id},{$second->id}")
            ->assertOk()
            ->assertSee('Preview Tanpa Hashtag Satu')
            ->assertSee('Preview Tanpa Hashtag Dua');
        $this->assertNoVisibleReportHashtags($previewMultiple->getContent(), [$first->id, $second->id]);

        $historyRes = $this->actingAs($anggota)
            ->get('/history')
            ->assertOk()
            ->assertDontSee('Telusuri riwayat laporan tim')
            ->assertSee('Belum ada evidence-nya nih', false)
            ->assertSee('Preview Tanpa Hashtag Satu')
            ->assertSee('Preview Tanpa Hashtag Dua');
        $this->assertNoVisibleReportHashtags($historyRes->getContent(), [$first->id, $second->id]);

        Laporan::factory()->private()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'Private Calendar Color Test',
            'tanggal_mulai' => '2026-12-02',
            'tanggal_selesai' => '2026-12-02',
        ]);

        $eventsRes = $this->actingAs($anggota)
            ->getJson('/kalender/events?start=2026-12-01&end=2026-12-31')
            ->assertOk();

        $events = collect($eventsRes->json());
        $privateEv = $events->firstWhere('title', 'Private Calendar Color Test');
        $this->assertNotNull($privateEv);
        $this->assertSame('#DE672F', $privateEv['backgroundColor']);
        $this->assertSame('#FFFFFF', $privateEv['textColor']);
        $this->assertContains('opstik-fc-private', $privateEv['classNames']);
    }

    public function test_index_and_history_paginate_10_reports_per_page(): void
    {
        $anggota = User::factory()->anggota()->create();

        Laporan::factory()->team()->count(12)->create([
            'user_id' => $anggota->id,
        ]);

        // Index page 1: 10 items, perPage 10
        $this->actingAs($anggota)
            ->get('/')
            ->assertOk()
            ->assertViewHas('laporans', fn ($paginator): bool => $paginator->perPage() === 10
                && $paginator->count() === 10
                && $paginator->total() === 12);

        // Index page 2: remaining 2 items
        $this->actingAs($anggota)
            ->get('/?page=2')
            ->assertOk()
            ->assertViewHas('laporans', fn ($paginator): bool => $paginator->perPage() === 10
                && $paginator->count() === 2
                && $paginator->total() === 12);

        // History page 1: 10 items, perPage 10
        $this->actingAs($anggota)
            ->get('/history')
            ->assertOk()
            ->assertViewHas('laporans', fn ($paginator): bool => $paginator->perPage() === 10
                && $paginator->count() === 10
                && $paginator->total() === 12);

        // History page 2: remaining 2 items
        $this->actingAs($anggota)
            ->get('/history?page=2')
            ->assertOk()
            ->assertViewHas('laporans', fn ($paginator): bool => $paginator->perPage() === 10
                && $paginator->count() === 2
                && $paginator->total() === 12);
    }

    /**
     * Strip <script>, <style>, and HTML tags to verify no visible "#1", "#2", or "ID #..." report hashtags exist.
     *
     * @param  list<int>  $reportIds
     */
    private function assertNoVisibleReportHashtags(string $html, array $reportIds): void
    {
        $withoutScripts = preg_replace('/<script\b[^>]*>.*?<\/script>/is', ' ', $html) ?? $html;
        $withoutStyles = preg_replace('/<style\b[^>]*>.*?<\/style>/is', ' ', $withoutScripts) ?? $withoutScripts;
        $visibleText = html_entity_decode(strip_tags($withoutStyles), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertDoesNotMatchRegularExpression('/#\d+\b/', $visibleText);

        foreach ($reportIds as $id) {
            $this->assertStringNotContainsString('#' . $id, $visibleText);
            $this->assertStringNotContainsString('ID #' . $id, $visibleText);
        }
    }
}
