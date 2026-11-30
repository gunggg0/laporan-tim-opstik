<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanCrudAndUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_report_allows_omitting_jenis_rhk_and_evidence_while_team_report_requires_jenis_rhk(): void
    {
        $anggota = User::factory()->anggota()->create();

        // Private without jenis_rhk & without evidence succeeds
        $this->actingAs($anggota)
            ->post('/laporan', [
                'visibility' => 'private',
                'nama_pekerjaan' => 'Catatan Private Tanpa RHK',
                'tanggal_mulai' => '2026-05-12',
                'lokasi' => 'Mersela',
                'jenis_rhk' => '',
                'uraian' => "Mencatat konfigurasi pribadi\nEvaluasi routing internal",
            ])
            ->assertRedirect(route('laporan.index'));

        $privateReport = Laporan::query()->where('nama_pekerjaan', 'Catatan Private Tanpa RHK')->firstOrFail();
        $this->assertNull($privateReport->jenis_rhk);
        $this->assertSame([], $privateReport->evidence);

        // Updating private report without jenis_rhk succeeds
        $this->actingAs($anggota)
            ->put("/laporan/{$privateReport->id}", [
                'visibility' => 'private',
                'nama_pekerjaan' => 'Catatan Private Updated',
                'tanggal_mulai' => '2026-05-12',
                'lokasi' => 'Mersela',
                'jenis_rhk' => null,
                'uraian' => 'Update tanpa RHK',
            ])
            ->assertRedirect(route('laporan.index'));

        $this->assertDatabaseHas('laporan', [
            'id' => $privateReport->id,
            'nama_pekerjaan' => 'Catatan Private Updated',
            'jenis_rhk' => null,
        ]);

        // Team report WITHOUT jenis_rhk fails validation
        $this->actingAs($anggota)
            ->from('/laporan/create')
            ->post('/laporan', [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Laporan Tim Tanpa RHK',
                'tanggal_mulai' => '2026-05-12',
                'lokasi' => 'Mersela',
                'jenis_rhk' => '',
                'uraian' => 'Harus gagal validasi',
            ])
            ->assertRedirect('/laporan/create')
            ->assertSessionHasErrors('jenis_rhk');

        $this->assertDatabaseMissing('laporan', ['nama_pekerjaan' => 'Laporan Tim Tanpa RHK']);

        // Team report WITH jenis_rhk succeeds, and updating it to omit jenis_rhk fails validation
        $this->actingAs($anggota)
            ->post('/laporan', [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Laporan Tim Valid',
                'tanggal_mulai' => '2026-05-12',
                'lokasi' => 'Mersela',
                'jenis_rhk' => 'Supporting',
                'uraian' => 'Valid tim report',
            ])
            ->assertRedirect(route('laporan.index'));

        $teamReport = Laporan::query()->where('nama_pekerjaan', 'Laporan Tim Valid')->firstOrFail();

        $this->actingAs($anggota)
            ->from("/laporan/{$teamReport->id}/edit")
            ->put("/laporan/{$teamReport->id}", [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Laporan Tim Valid',
                'tanggal_mulai' => '2026-05-12',
                'lokasi' => 'Mersela',
                'jenis_rhk' => '',
                'uraian' => 'Cannot drop RHK on team report',
            ])
            ->assertSessionHasErrors('jenis_rhk');
    }

    public function test_unlimited_image_uploads_and_keep_evidence_sync_on_update_and_delete(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        // Simulate large files (> 10MB) with zero KB cap rejection
        $img1 = UploadedFile::fake()->create('large_evidence_1.jpg', 12000, 'image/jpeg');
        $img2 = UploadedFile::fake()->create('large_evidence_2.png', 15000, 'image/png');
        $buktiPdf = UploadedFile::fake()->create('surat_permintaan.pdf', 11000, 'application/pdf');

        $this->actingAs($admin)
            ->post('/laporan', [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Upload Gambar Besar Tanpa Batas',
                'tanggal_mulai' => '2026-06-01',
                'lokasi' => 'Salemba',
                'lokasi_detail' => 'Aula Utama',
                'pic' => 'Bu Sari',
                'jenis_rhk' => 'Supporting',
                'jenis_pekerjaan' => ['Admin Zoom', 'Supporting Hybrid'],
                'uraian' => "Menyiapkan perangkat\nMonitoring acara",
                'tim' => ['Agung Triono', 'Nisrina Ismuliati'],
                'evidence' => [$img1, $img2],
                'bukti_permintaan' => $buktiPdf,
            ])
            ->assertRedirect(route('laporan.index'));

        $laporan = Laporan::query()->where('nama_pekerjaan', 'Upload Gambar Besar Tanpa Batas')->firstOrFail();
        $this->assertCount(2, $laporan->evidence);
        $this->assertNotNull($laporan->bukti_permintaan);

        [$firstPath, $secondPath] = $laporan->evidence;
        $firstBukti = $laporan->bukti_permintaan;

        Storage::disk('public')->assertExists($firstPath);
        Storage::disk('public')->assertExists($secondPath);
        Storage::disk('public')->assertExists($firstBukti);

        // Update with keep_evidence[] + evidence_sync=1 + new upload + remove_bukti_permintaan=1
        $img3 = UploadedFile::fake()->create('large_evidence_3.webp', 9000, 'image/webp');

        $this->actingAs($admin)
            ->put("/laporan/{$laporan->id}", [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Upload Gambar Besar Tanpa Batas',
                'tanggal_mulai' => '2026-06-01',
                'lokasi' => 'Salemba',
                'jenis_rhk' => 'Supporting',
                'uraian' => 'Updated evidence sync',
                'evidence_sync' => '1',
                'keep_evidence' => [$firstPath],
                'evidence' => [$img3],
                'remove_bukti_permintaan' => '1',
            ])
            ->assertRedirect(route('laporan.index'));

        $laporan->refresh();

        $this->assertCount(2, $laporan->evidence);
        $this->assertContains($firstPath, $laporan->evidence);
        $this->assertNotContains($secondPath, $laporan->evidence);
        $this->assertNull($laporan->bukti_permintaan);

        Storage::disk('public')->assertExists($firstPath);
        Storage::disk('public')->assertMissing($secondPath);
        Storage::disk('public')->assertMissing($firstBukti);

        $thirdPath = collect($laporan->evidence)->first(fn (string $p): bool => $p !== $firstPath);
        $this->assertNotNull($thirdPath);
        Storage::disk('public')->assertExists($thirdPath);

        // Deleting report removes remaining stored evidence files from disk
        $this->actingAs($admin)->delete("/laporan/{$laporan->id}")->assertRedirect(route('laporan.index'));

        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertMissing($thirdPath);
    }

    public function test_all_image_formats_pass_evidence_validation_while_pdf_and_docx_fail(): void
    {
        Storage::fake('public');

        $anggota = User::factory()->anggota()->create();

        $imageSpecs = [
            ['name' => 'sample.webp', 'mime' => 'image/webp'],
            ['name' => 'sample.avif', 'mime' => 'image/avif'],
            ['name' => 'sample.heic', 'mime' => 'image/heic'],
            ['name' => 'sample.svg', 'mime' => 'image/svg+xml'],
            ['name' => 'sample.tiff', 'mime' => 'image/tiff'],
            ['name' => 'sample.jfif', 'mime' => 'image/jpeg'],
            ['name' => 'sample.png', 'mime' => 'image/png'],
            ['name' => 'sample.jpg', 'mime' => 'image/jpeg'],
            ['name' => 'sample.gif', 'mime' => 'image/gif'],
            ['name' => 'sample.bmp', 'mime' => 'image/bmp'],
        ];

        $imageFiles = array_map(
            static fn (array $spec): UploadedFile => $spec['name'] === 'sample.svg'
                ? UploadedFile::fake()->createWithContent('sample.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>')
                : UploadedFile::fake()->create($spec['name'], 50, $spec['mime']),
            $imageSpecs
        );

        $this->actingAs($anggota)
            ->post('/laporan', [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Upload Semua Format Gambar',
                'tanggal_mulai' => '2026-11-30',
                'lokasi' => 'Mersela',
                'jenis_rhk' => 'Supporting',
                'uraian' => 'Menguji semua format gambar pada evidence',
                'evidence' => $imageFiles,
            ])
            ->assertRedirect(route('laporan.index'));

        $laporan = Laporan::query()->where('nama_pekerjaan', 'Upload Semua Format Gambar')->firstOrFail();
        $this->assertCount(count($imageSpecs), $laporan->evidence);

        foreach ($laporan->evidence as $storedPath) {
            Storage::disk('public')->assertExists($storedPath);
        }

        // Reject PDF on evidence[]
        $pdfFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($anggota)
            ->from('/laporan/create')
            ->post('/laporan', [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Upload Evidence PDF Ditolak',
                'tanggal_mulai' => '2026-11-30',
                'lokasi' => 'Mersela',
                'jenis_rhk' => 'Supporting',
                'uraian' => 'Harus gagal validasi PDF',
                'evidence' => [$pdfFile],
            ])
            ->assertRedirect('/laporan/create')
            ->assertSessionHasErrors('evidence.0');

        // Reject DOCX on evidence[]
        $docxFile = UploadedFile::fake()->create(
            'dokumen.docx',
            100,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
        $this->actingAs($anggota)
            ->from('/laporan/create')
            ->post('/laporan', [
                'visibility' => 'team',
                'nama_pekerjaan' => 'Upload Evidence DOCX Ditolak',
                'tanggal_mulai' => '2026-11-30',
                'lokasi' => 'Mersela',
                'jenis_rhk' => 'Supporting',
                'uraian' => 'Harus gagal validasi DOCX',
                'evidence' => [$docxFile],
            ])
            ->assertRedirect('/laporan/create')
            ->assertSessionHasErrors('evidence.0');

        $this->assertDatabaseMissing('laporan', ['nama_pekerjaan' => 'Upload Evidence PDF Ditolak']);
        $this->assertDatabaseMissing('laporan', ['nama_pekerjaan' => 'Upload Evidence DOCX Ditolak']);
    }
}
