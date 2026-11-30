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

        // Anggota view of /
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
            ->assertSee('gungslinger & mahd!k')
            ->assertSee('v 2.1.11.5')
            ->assertSee('Team OpsTIK - PUSDATIN')
            ->assertSee('Syarat & Ketentuan')
            ->assertSee('Hak Cipta')
            ->assertSee('FAQ')
            ->assertDontSee('Kelola Pengguna');

        $this->assertNoVisibleReportHashtags($anggotaResponse->getContent(), [$first->id, $second->id]);

        // Pimpinan view of / also hides Kelola Pengguna
        $this->actingAs($pimpinan)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Kelola Pengguna');

        // Admin view of / shows Kelola Pengguna in sidebar + top buttons + footer
        $adminResponse = $this->actingAs($admin)->get('/')->assertOk();
        $adminResponse
            ->assertSee('Kelola Pengguna')
            ->assertSee('Download Word Terpilih')
            ->assertSee('Download Word (Sesuai Filter)')
            ->assertSee('gungslinger & mahd!k');

        $this->assertNoVisibleReportHashtags($adminResponse->getContent(), [$first->id, $second->id]);
    }

    public function test_users_page_renders_for_admin_and_create_form_includes_ai_refresh_button(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_ui_test']);
        $anggota = User::factory()->anggota()->create(['username' => 'anggota_ui_test']);

        $this->actingAs($admin)
            ->get('/users')
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee('Tambah User')
            ->assertSee('Edit User & Role')
            ->assertSee('admin_ui_test')
            ->assertSee('anggota_ui_test');

        $this->actingAs($anggota)
            ->get('/laporan/create')
            ->assertOk()
            ->assertSee('Buat Rekomendasi AI')
            ->assertSee('Refresh Ide Lain');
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
            ->assertSee('Preview Tanpa Hashtag Satu')
            ->assertSee('Preview Tanpa Hashtag Dua');
        $this->assertNoVisibleReportHashtags($historyRes->getContent(), [$first->id, $second->id]);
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
