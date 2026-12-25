<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class WordExportService
{
    public const LAYOUT_STANDARD = 'standard';

    public const LAYOUT_FULL = 'full';

    /**
     * Indonesian month names indexed 1..12.
     *
     * @var array<int, string>
     */
    private const INDONESIAN_MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Temporary converted image files created during export that must be unlinked after save.
     *
     * @var list<string>
     */
    private array $temporaryImages = [];

    /**
     * Build a PhpWord document matching the legacy Opstik report layout (`standard` or `full`).
     *
     * @param  iterable<int, mixed>  $laporans
     */
    public function buildDocument(iterable $laporans, string $layout = self::LAYOUT_STANDARD): PhpWord
    {
        Settings::setOutputEscapingEnabled(true);

        $normalizedLayout = $layout === self::LAYOUT_FULL ? self::LAYOUT_FULL : self::LAYOUT_STANDARD;

        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Trebuchet MS');
        $phpWord->setDefaultFontSize(10);

        $section = $phpWord->addSection();
        $boldStyle = ['bold' => true];
        $tableStyle = $normalizedLayout === self::LAYOUT_FULL
            ? ['borderSize' => 6, 'borderColor' => '000000', 'cellMargin' => 80]
            : ['borderSize' => 7, 'borderColor' => '000000', 'cellMargin' => 90];

        $index = 0;

        foreach ($laporans as $laporan) {
            $index++;
            $table = $section->addTable($tableStyle);
            $table->addRow();

            $col1Width = $normalizedLayout === self::LAYOUT_FULL ? 400 : 500;
            $col2Width = $normalizedLayout === self::LAYOUT_FULL ? 9200 : 9700;

            $cellNumber = $table->addCell($col1Width);
            $cellNumber->addText("{$index}.", $boldStyle);

            $cellContent = $table->addCell($col2Width);
            $this->populateReportCell($cellContent, $laporan, $normalizedLayout, $boldStyle);

            $section->addTextBreak(1);
        }

        if ($index === 0) {
            $section->addText('Tidak ada data laporan untuk diunduh.');
        }

        return $phpWord;
    }

    /**
     * Generate the `.docx` file on disk in a temporary path and return that path.
     *
     * @param  iterable<int, mixed>  $laporans
     */
    public function saveToTempFile(iterable $laporans, string $layout = self::LAYOUT_STANDARD): string
    {
        $this->temporaryImages = [];

        try {
            $phpWord = $this->buildDocument($laporans, $layout);
            $baseTemp = tempnam(sys_get_temp_dir(), 'opstik_word_');
            if ($baseTemp === false) {
                throw new \RuntimeException('Unable to allocate temporary file for Word export.');
            }

            $docxPath = $baseTemp.'.docx';
            @rename($baseTemp, $docxPath);

            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($docxPath);

            return $docxPath;
        } finally {
            $this->cleanupTemporaryImages();
        }
    }

    /**
     * Return a Laravel BinaryFileResponse streaming the generated `.docx` and deleting temp file after send.
     *
     * @param  iterable<int, mixed>  $laporans
     */
    public function downloadResponse(
        iterable $laporans,
        string $layout = self::LAYOUT_STANDARD,
        ?string $filename = null
    ): BinaryFileResponse {
        $docxPath = $this->saveToTempFile($laporans, $layout);
        $resolvedFilename = $filename ?? $this->downloadFilename($layout);

        return response()->download($docxPath, $resolvedFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Legacy-compatible download filename.
     */
    public function downloadFilename(string $layout = self::LAYOUT_STANDARD): string
    {
        if ($layout === self::LAYOUT_FULL) {
            return 'Laporan_Opstik_'.now()->format('Y-m-d').'.docx';
        }

        return 'Laporan_Opstik_'.now()->format('Ymd_His').'.docx';
    }

    /**
     * Format a date (or date range) using Indonesian month names (`Januari..Desember`).
     */
    public function formatIndonesianDate(mixed $date, mixed $endDate = null): string
    {
        $startFormatted = $this->formatSingleIndonesianDate($date);
        if ($startFormatted === '-') {
            return '-';
        }

        $endFormatted = $endDate !== null && $endDate !== ''
            ? $this->formatSingleIndonesianDate($endDate)
            : '-';

        if ($endFormatted !== '-' && $endFormatted !== $startFormatted) {
            return "{$startFormatted} - {$endFormatted}";
        }

        return $startFormatted;
    }

    /**
     * Resolve an evidence image path across public disk (`storage/app/public/...`), legacy `uploads/`, or absolute paths.
     */
    public function resolveImagePath(string $path): ?string
    {
        $trimmed = str_replace('\\', '/', trim($path));
        if ($trimmed === '' || str_contains($trimmed, '..')) {
            return null;
        }

        $relative = $this->stripStoragePrefixes($trimmed);

        $candidates = [
            Storage::disk('public')->path($relative),
            storage_path('app/public/'.$relative),
            public_path('storage/'.$relative),
            public_path($relative),
            public_path('uploads/'.basename($relative)),
            base_path($trimmed),
        ];

        // Support already-absolute paths if they point to an existing readable file.
        if (str_starts_with($trimmed, '/') || preg_match('/^[A-Za-z]:\//', $trimmed) === 1) {
            array_unshift($candidates, $trimmed);
        }

        foreach (array_unique($candidates) as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  array<string, bool>  $boldStyle
     */
    private function populateReportCell(Cell $cell, mixed $laporan, string $layout, array $boldStyle): void
    {
        $namaPekerjaan = $this->cleanText((string) $this->readField($laporan, 'nama_pekerjaan', ''));
        $tanggalMulai = $this->readField($laporan, 'tanggal_mulai');
        $tanggalSelesai = $this->readField($laporan, 'tanggal_selesai');
        $lokasi = $this->cleanText((string) $this->readField($laporan, 'lokasi', ''));
        $lokasiDetail = $this->cleanText((string) $this->readField($laporan, 'lokasi_detail', ''));
        $jenisRhk = $this->cleanText((string) $this->readField($laporan, 'jenis_rhk', ''));
        $uraian = (string) $this->readField($laporan, 'uraian', '');
        $evidenceRaw = $this->readField($laporan, 'evidence');

        $cell->addText('Nama Pekerjaan:', $boldStyle);
        $cell->addText($namaPekerjaan !== '' ? $namaPekerjaan : '-');

        $cell->addText('Tanggal:', $boldStyle);
        $cell->addText($this->formatIndonesianDate($tanggalMulai, $tanggalSelesai));

        if ($layout === self::LAYOUT_FULL) {
            $combinedLocation = $lokasiDetail !== ''
                ? ($lokasi !== '' ? "{$lokasi} - {$lokasiDetail}" : $lokasiDetail)
                : ($lokasi !== '' ? $lokasi : '-');

            $cell->addText('Lokasi:', $boldStyle);
            $cell->addText($combinedLocation);
        } else {
            $cell->addText('Lokasi:', $boldStyle);
            $cell->addText($lokasi !== '' ? $lokasi : '-');

            if ($lokasiDetail !== '') {
                $cell->addText('Detail Lokasi:', $boldStyle);
                $cell->addText($lokasiDetail);
            }
        }

        // Private reports may have null jenis_rhk; omit gracefully when empty.
        if ($jenisRhk !== '') {
            $cell->addText('Jenis RHK:', $boldStyle);
            $cell->addText($jenisRhk);
        }

        $cell->addText('Uraian Pekerjaan:', $boldStyle);
        $uraianLines = $this->parseUraianLines($uraian);
        if ($uraianLines === []) {
            $cell->addText('-');
        } else {
            foreach ($uraianLines as $line) {
                $cell->addText('- '.$line);
            }
        }

        $evidencePaths = $this->parseEvidencePaths($evidenceRaw);
        if ($evidencePaths !== []) {
            $cell->addText('Foto Kegiatan:', $boldStyle);

            if ($layout === self::LAYOUT_FULL) {
                foreach ($evidencePaths as $path) {
                    $this->appendImageOrFallback($cell, $path, 400);
                }
            } else {
                $nestedTable = $cell->addTable([
                    'borderSize' => 0,
                    'borderColor' => 'FFFFFF',
                    'cellMargin' => 0,
                ]);

                foreach (array_chunk($evidencePaths, 2) as $pair) {
                    $nestedTable->addRow();
                    foreach ($pair as $path) {
                        $nestedCell = $nestedTable->addCell(4600);
                        $this->appendImageOrFallback($nestedCell, $path, 200);
                    }
                    if (count($pair) === 1) {
                        $nestedTable->addCell(4600);
                    }
                }
            }
        }
    }

    private function appendImageOrFallback(Cell $cell, string $rawPath, int $width): void
    {
        $resolved = $this->resolveImagePath($rawPath);
        if ($resolved === null) {
            $cell->addText('[Gambar tidak ditemukan]');

            return;
        }

        $insertPath = $this->prepareImageForPhpWord($resolved);
        if ($insertPath === null) {
            $cell->addText('[Gambar tidak ditemukan]');

            return;
        }

        try {
            $cell->addImage($insertPath, [
                'width' => $width,
                'alignment' => Jc::CENTER,
            ]);
        } catch (Throwable) {
            $cell->addText('[Gambar tidak ditemukan]');
        }
    }

    /**
     * Validate image readability and convert non-PHPWord-native formats (WebP, AVIF, HEIC, SVG, etc.) to temporary PNG.
     */
    private function prepareImageForPhpWord(string $path): ?string
    {
        $imageInfo = @getimagesize($path);
        $mime = '';
        if (is_array($imageInfo)) {
            $mime = strtolower((string) ($imageInfo['mime'] ?? ''));
        } elseif (function_exists('mime_content_type')) {
            $mime = strtolower((string) (@mime_content_type($path) ?: ''));
        }

        // PHPWord Element\Image supports JPEG, PNG, GIF, BMP, TIFF natively.
        $supportedDirect = [
            'image/jpeg',
            'image/pjpeg',
            'image/png',
            'image/gif',
            'image/bmp',
            'image/x-ms-bmp',
            'image/tiff',
        ];

        if (in_array($mime, $supportedDirect, true) && is_array($imageInfo)) {
            return $path;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $tmpBase = tempnam(sys_get_temp_dir(), 'opstik_img_');
        if ($tmpBase === false) {
            return null;
        }
        $pngPath = $tmpBase.'.png';
        @rename($tmpBase, $pngPath);

        // 1. Try PHP GD (WebP, AVIF, BMP, XBM, or generic string)
        if (function_exists('imagepng')) {
            $resource = null;

            if (($mime === 'image/webp' || $ext === 'webp') && function_exists('imagecreatefromwebp')) {
                $resource = @imagecreatefromwebp($path);
            } elseif (($mime === 'image/avif' || $ext === 'avif') && function_exists('imagecreatefromavif')) {
                $resource = @imagecreatefromavif($path);
            } elseif (($mime === 'image/bmp' || $mime === 'image/x-ms-bmp' || $ext === 'bmp') && function_exists('imagecreatefrombmp')) {
                $resource = @imagecreatefrombmp($path);
            }

            if (! $resource && function_exists('imagecreatefromstring')) {
                $raw = @file_get_contents($path);
                if (is_string($raw) && $raw !== '') {
                    $resource = @imagecreatefromstring($raw);
                }
            }

            if ($resource instanceof \GdImage || is_resource($resource)) {
                imagealphablending($resource, false);
                imagesavealpha($resource, true);
                @imagepng($resource, $pngPath);
                imagedestroy($resource);

                if (is_file($pngPath) && filesize($pngPath) > 0) {
                    $this->temporaryImages[] = $pngPath;

                    return $pngPath;
                }
            }
        }

        // 2. Try PHP Imagick (supports HEIC, HEIF, AVIF, WebP, SVG, TIFF, ICO, etc.)
        if (class_exists(\Imagick::class)) {
            try {
                $imagick = new \Imagick($path);
                $imagick->setImageFormat('png');
                $imagick->writeImage($pngPath);
                $imagick->clear();
                $imagick->destroy();

                if (is_file($pngPath) && filesize($pngPath) > 0) {
                    $this->temporaryImages[] = $pngPath;

                    return $pngPath;
                }
            } catch (Throwable) {
                // Fall through to CLI converters
            }
        }

        // 3. Try CLI converters if installed on Ubuntu/Windows (ImageMagick `magick`, `dwebp`, `ffmpeg`)
        $argIn = escapeshellarg($path);
        $argOut = escapeshellarg($pngPath);
        $commands = [
            "magick {$argIn} {$argOut} 2>NUL",
            "dwebp {$argIn} -o {$argOut} 2>/dev/null",
            "ffmpeg -y -i {$argIn} {$argOut} 2>/dev/null",
        ];

        foreach ($commands as $cmd) {
            @exec($cmd, $out, $code);
            if ($code === 0 && is_file($pngPath) && filesize($pngPath) > 0) {
                $this->temporaryImages[] = $pngPath;

                return $pngPath;
            }
        }

        @unlink($pngPath);

        return null;
    }

    private function cleanupTemporaryImages(): void
    {
        foreach ($this->temporaryImages as $tmpFile) {
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
        $this->temporaryImages = [];
    }

    private function formatSingleIndonesianDate(mixed $date): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        try {
            $carbon = $date instanceof DateTimeInterface
                ? Carbon::instance($date)
                : Carbon::parse((string) $date);

            $monthName = self::INDONESIAN_MONTHS[$carbon->month] ?? $carbon->format('F');

            return $carbon->format('d').' '.$monthName.' '.$carbon->format('Y');
        } catch (Throwable) {
            return '-';
        }
    }

    /**
     * @return list<string>
     */
    private function parseUraianLines(string $uraian): array
    {
        $normalized = str_replace(["\\r\\n", "\\n", "\\r"], "\n", $uraian);
        $rawLines = preg_split('/\r\n|\r|\n/', $normalized) ?: [];

        $lines = [];
        foreach ($rawLines as $line) {
            $clean = $this->cleanText($line);
            $clean = preg_replace('/^-\s+/', '', $clean) ?? $clean;
            $clean = trim($clean);

            if ($clean !== '') {
                $lines[] = $clean;
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function parseEvidencePaths(mixed $evidence): array
    {
        if ($evidence === null || $evidence === '' || $evidence === []) {
            return [];
        }

        if (is_string($evidence)) {
            $trimmed = trim($evidence);
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                $items = is_array($decoded) ? $decoded : [];
            } else {
                $items = explode(',', $trimmed);
            }
        } elseif (is_array($evidence)) {
            $items = $evidence;
        } else {
            return [];
        }

        $paths = [];
        foreach ($items as $item) {
            $clean = trim((string) $item);
            if ($clean !== '') {
                $paths[] = $clean;
            }
        }

        return $paths;
    }

    private function readField(mixed $record, string $key, mixed $default = null): mixed
    {
        if (is_array($record)) {
            return $record[$key] ?? $default;
        }

        if (is_object($record)) {
            return $record->{$key} ?? $default;
        }

        return $default;
    }

    private function stripStoragePrefixes(string $path): string
    {
        $clean = ltrim($path, '/');

        foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
            if (str_starts_with($clean, $prefix)) {
                $clean = substr($clean, strlen($prefix));
            }
        }

        return ltrim($clean, '/');
    }

    private function cleanText(string $value): string
    {
        $withoutControl = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;

        return trim($withoutControl);
    }
}
