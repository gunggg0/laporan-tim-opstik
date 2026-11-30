<?php

namespace Tests\Unit;

use App\Services\WordExportService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class WordExportServiceTest extends TestCase
{
    public function test_formats_indonesian_single_and_range_dates(): void
    {
        $service = new WordExportService();

        $this->assertSame('15 Maret 2026', $service->formatIndonesianDate('2026-03-15'));
        $this->assertSame('15 Maret 2026', $service->formatIndonesianDate('2026-03-15', '2026-03-15'));
        $this->assertSame(
            '15 Maret 2026 - 17 Maret 2026',
            $service->formatIndonesianDate('2026-03-15', '2026-03-17')
        );
        $this->assertSame('-', $service->formatIndonesianDate(null));
    }

    public function test_builds_valid_docx_in_standard_and_full_modes_with_null_rhk_and_missing_image_fallback(): void
    {
        Storage::fake('public');

        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );
        Storage::disk('public')->put('evidence/2026/04/10/sample.png', $pngBinary);

        $service = new WordExportService();
        $reports = [
            (object) [
                'nama_pekerjaan' => 'Relayout Switch Lantai 3',
                'tanggal_mulai' => '2026-04-10',
                'tanggal_selesai' => '2026-04-10',
                'lokasi' => 'Mersela',
                'lokasi_detail' => 'Ruang Server Lt. 3',
                'jenis_rhk' => null,
                'uraian' => "Menarik kabel UTP baru\n- Menguji port switch",
                'evidence' => [
                    'evidence/2026/04/10/sample.png',
                    'evidence/2026/04/10/missing.png',
                ],
            ],
        ];

        foreach ([WordExportService::LAYOUT_STANDARD, WordExportService::LAYOUT_FULL] as $layout) {
            $docxPath = $service->saveToTempFile($reports, $layout);

            $this->assertFileExists($docxPath);

            $zip = new ZipArchive();
            $opened = $zip->open($docxPath);
            $this->assertSame(true, $opened);

            $xml = $zip->getFromName('word/document.xml');
            $this->assertIsString($xml);
            $this->assertStringContainsString('Relayout Switch Lantai 3', $xml);
            $this->assertStringContainsString('10 April 2026', $xml);
            $this->assertStringContainsString('- Menarik kabel UTP baru', $xml);
            $this->assertStringContainsString('- Menguji port switch', $xml);
            $this->assertStringContainsString('[Gambar tidak ditemukan]', $xml);
            $this->assertStringNotContainsString('Jenis RHK:', $xml);

            if ($layout === WordExportService::LAYOUT_FULL) {
                $this->assertStringContainsString('Mersela - Ruang Server Lt. 3', $xml);
            } else {
                $this->assertStringContainsString('Detail Lokasi:', $xml);
                $this->assertStringContainsString('Ruang Server Lt. 3', $xml);
            }

            $zip->close();
            @unlink($docxPath);
        }
    }

    public function test_builds_empty_dataset_docx_gracefully(): void
    {
        $service = new WordExportService();
        $docxPath = $service->saveToTempFile([], WordExportService::LAYOUT_STANDARD);

        $zip = new ZipArchive();
        $this->assertSame(true, $zip->open($docxPath));
        $xml = $zip->getFromName('word/document.xml');
        $this->assertIsString($xml);
        $this->assertStringContainsString('Tidak ada data laporan untuk diunduh.', $xml);
        $zip->close();
        @unlink($docxPath);
    }
}
