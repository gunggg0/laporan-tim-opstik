<?php

namespace Tests\Unit;

use App\Services\ReportUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportUploadServiceTest extends TestCase
{
    public function test_stores_large_images_without_size_cap_and_syncs_evidence_cleanly(): void
    {
        Storage::fake('public');

        $service = new ReportUploadService();

        $file1 = UploadedFile::fake()->create('photo1.jpg', 8500, 'image/jpeg');
        $file2 = UploadedFile::fake()->create('photo2.png', 12000, 'image/png');
        $file3 = UploadedFile::fake()->create('photo3.webp', 9500, 'image/webp');

        $stored = $service->storeEvidence([$file1, $file2], '2026-05-20');

        $this->assertCount(2, $stored);
        $this->assertStringStartsWith('evidence/2026/05/20/', $stored[0]);
        $this->assertStringStartsWith('evidence/2026/05/20/', $stored[1]);
        Storage::disk('public')->assertExists($stored[0]);
        Storage::disk('public')->assertExists($stored[1]);

        $synced = $service->syncEvidence($stored, [$stored[0]], [$file3], '2026-05-20');

        $this->assertCount(2, $synced);
        $this->assertSame($stored[0], $synced[0]);
        Storage::disk('public')->assertExists($stored[0]);
        Storage::disk('public')->assertMissing($stored[1]);
        Storage::disk('public')->assertExists($synced[1]);
    }

    public function test_prevents_path_traversal_on_delete(): void
    {
        Storage::fake('public');

        $service = new ReportUploadService();

        $this->assertFalse($service->deleteFile('../.env'));
        $this->assertFalse($service->deleteFile('..\\config\\app.php'));
    }

    public function test_resolve_public_url_returns_root_relative_path_independent_of_app_url(): void
    {
        config(['app.url' => 'http://custom-host.local:9999']);

        $this->assertSame(
            '/storage/evidence/2026/11/30/test.png',
            ReportUploadService::resolvePublicUrl('evidence/2026/11/30/test.png')
        );
        $this->assertSame(
            '/storage/evidence/2026/11/30/test.png',
            ReportUploadService::resolvePublicUrl('/storage/evidence/2026/11/30/test.png')
        );
        $this->assertSame(
            '/uploads/legacy.jpg',
            ReportUploadService::resolvePublicUrl('uploads/legacy.jpg')
        );
    }
}
