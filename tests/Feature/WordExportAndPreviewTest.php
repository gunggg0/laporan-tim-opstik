<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

class WordExportAndPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_preserves_requested_order_renders_null_rhk_cleanly_and_uses_indonesian_dates(): void
    {
        $anggota = User::factory()->anggota()->create();

        $first = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'LAPORAN_PERTAMA_ORDER',
            'tanggal_mulai' => '2026-08-17',
            'tanggal_selesai' => '2026-08-17',
            'jenis_rhk' => 'Supporting',
        ]);

        $second = Laporan::factory()->private($anggota)->create([
            'nama_pekerjaan' => 'LAPORAN_KEDUA_NULL_RHK',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-05',
            'jenis_rhk' => null,
        ]);

        // Request in reverse order: second, then first
        $response = $this->actingAs($anggota)
            ->get("/laporan/preview?ids={$second->id},{$first->id}");

        $response->assertOk()
            ->assertSee('LAPORAN_KEDUA_NULL_RHK')
            ->assertSee('LAPORAN_PERTAMA_ORDER')
            ->assertSee('05 Desember 2026')
            ->assertSee('17 Agustus 2026')
            ->assertViewHas('laporans', function ($laporans) use ($second, $first): bool {
                return $laporans->pluck('id')->values()->all() === [$second->id, $first->id];
            });

        $content = $response->getContent();
        $posSecond = strpos($content, 'LAPORAN_KEDUA_NULL_RHK');
        $posFirst = strpos($content, 'LAPORAN_PERTAMA_ORDER');
        $this->assertNotFalse($posSecond);
        $this->assertNotFalse($posFirst);
        $this->assertLessThan($posFirst, $posSecond);
    }

    public function test_download_returns_valid_docx_in_both_standard_and_full_modes(): void
    {
        Storage::fake('public');

        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        Storage::disk('public')->put('evidence/2026/07/01/test-img.png', $pngBinary);

        $anggota = User::factory()->anggota()->create();

        $report = Laporan::factory()->team()->create([
            'user_id' => $anggota->id,
            'nama_pekerjaan' => 'EXPORT_WORD_VERIFICATION_TITLE',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-07-01',
            'lokasi' => 'Mersela',
            'lokasi_detail' => 'Ruang Studio Lt. 1',
            'jenis_rhk' => 'Relayout Jaringan',
            'uraian' => "Menata ulang kabel patch panel\nMenguji konektivitas uplink",
            'evidence' => ['evidence/2026/07/01/test-img.png'],
        ]);

        foreach (['standard', 'full'] as $mode) {
            $response = $this->actingAs($anggota)
                ->get("/laporan/download?id={$report->id}&mode={$mode}");

            $response->assertOk()
                ->assertHeader(
                    'content-type',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                );

            $baseResponse = $response->baseResponse;
            $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);

            $filePath = $baseResponse->getFile()->getPathname();
            $this->assertFileExists($filePath);

            $zip = new ZipArchive();
            $this->assertSame(true, $zip->open($filePath));

            $documentXml = $zip->getFromName('word/document.xml');
            $this->assertIsString($documentXml);
            $this->assertStringContainsString('EXPORT_WORD_VERIFICATION_TITLE', $documentXml);
            $this->assertStringContainsString('01 Juli 2026', $documentXml);
            $this->assertStringContainsString('- Menata ulang kabel patch panel', $documentXml);
            $this->assertStringContainsString('- Menguji konektivitas uplink', $documentXml);
            $this->assertStringContainsString('Relayout Jaringan', $documentXml);

            if ($mode === 'full') {
                $this->assertStringContainsString('Mersela - Ruang Studio Lt. 1', $documentXml);
            } else {
                $this->assertStringContainsString('Ruang Studio Lt. 1', $documentXml);
            }

            $zip->close();
            @unlink($filePath);
        }
    }
}
