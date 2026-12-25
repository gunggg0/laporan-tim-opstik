<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ReportUploadService
{
    public const DISK = 'public';

    /**
     * Allowed upload directory categories.
     *
     * @var list<string>
     */
    private const CATEGORIES = ['evidence', 'bukti', 'agenda'];

    /**
     * Allowed image extensions (supports all common & modern image formats, zero file-size limit).
     *
     * @var list<string>
     */
    private const IMAGE_EXTENSIONS = [
        'jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp', 'png', 'apng', 'gif', 'webp',
        'bmp', 'dib', 'svg', 'tif', 'tiff', 'avif', 'heic', 'heif', 'ico', 'cur', 'xbm',
    ];

    /**
     * Explicitly blocked document/archive/executable extensions for image-only uploads.
     *
     * @var list<string>
     */
    private const BLOCKED_DOCUMENT_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
        'rtf', 'txt', 'csv', 'json', 'xml', 'html', 'htm', 'php', 'js', 'css',
        'zip', 'rar', '7z', 'tar', 'gz', 'exe', 'msi', 'bat', 'sh', 'cmd',
    ];

    /**
     * Allowed document + image extensions for bukti_permintaan and agenda attachments.
     *
     * @var list<string>
     */
    private const ATTACHMENT_EXTENSIONS = [
        'jpg', 'jpeg', 'jfif', 'png', 'apng', 'gif', 'webp',
        'bmp', 'svg', 'tif', 'tiff', 'avif', 'heic', 'heif', 'ico', 'pdf',
    ];

    /**
     * Store a single uploaded file into `{category}/YYYY/MM/DD/{uuid}.{ext}` on the public disk.
     * Enforces extension/MIME safety with ZERO file-size cap.
     */
    public function storeFile(UploadedFile $file, string $category = 'evidence', mixed $date = null): string
    {
        if (! in_array($category, self::CATEGORIES, true)) {
            throw new InvalidArgumentException("Unsupported upload category [{$category}].");
        }

        if (! $file->isValid()) {
            throw new InvalidArgumentException('Uploaded file is invalid or failed during transfer.');
        }

        $extension = $this->resolveSafeExtension($file, $category);
        $dateFolder = $this->formatDateFolder($date);
        $directory = "{$category}/{$dateFolder}";
        $filename = Str::uuid()->toString().'.'.$extension;

        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);

        if ($storedPath === false) {
            throw new \RuntimeException("Failed to store uploaded file in [{$directory}].");
        }

        return $storedPath;
    }

    /**
     * Store multiple evidence images without any KB size cap.
     *
     * @param  array<int, UploadedFile|null>  $files
     * @return list<string>
     */
    public function storeEvidence(array $files, mixed $date = null, string $category = 'evidence'): array
    {
        $paths = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile && $file->isValid()) {
                $paths[] = $this->storeFile($file, $category, $date);
            }
        }

        return $paths;
    }

    /**
     * Store a single bukti permintaan file without any KB size cap.
     */
    public function storeBuktiPermintaan(UploadedFile $file, mixed $date = null, string $category = 'bukti'): string
    {
        return $this->storeFile($file, $category, $date);
    }

    /**
     * Replace (or append to) existing evidence files cleanly.
     * Deletes replaced old files from the public disk when `$replaceAll` is true.
     *
     * @param  array<int, string>|string|null  $existingPaths
     * @param  array<int, UploadedFile|null>  $newFiles
     * @return list<string>
     */
    public function replaceEvidence(
        array|string|null $existingPaths,
        array $newFiles,
        mixed $date = null,
        bool $replaceAll = true,
        string $category = 'evidence'
    ): array {
        $current = $this->normalizePaths($existingPaths);
        $validNewFiles = array_values(array_filter(
            $newFiles,
            static fn ($file): bool => $file instanceof UploadedFile && $file->isValid()
        ));

        if ($validNewFiles === []) {
            return $current;
        }

        $storedNew = $this->storeEvidence($validNewFiles, $date, $category);

        if ($replaceAll) {
            $this->deleteFiles($current);

            return $storedNew;
        }

        return array_values(array_unique(array_merge($current, $storedNew)));
    }

    /**
     * Synchronize evidence files on update: keep selected existing paths,
     * safely delete unselected existing paths, and append newly uploaded files.
     *
     * @param  array<int, string>|string|null  $existingPaths
     * @param  array<int, string>  $keepPaths
     * @param  array<int, UploadedFile|null>  $newFiles
     * @return list<string>
     */
    public function syncEvidence(
        array|string|null $existingPaths,
        array $keepPaths,
        array $newFiles,
        mixed $date = null,
        string $category = 'evidence'
    ): array {
        $current = $this->normalizePaths($existingPaths);
        $keepSet = array_flip($this->normalizePaths($keepPaths));

        $kept = [];
        $toDelete = [];

        foreach ($current as $path) {
            if (isset($keepSet[$path])) {
                $kept[] = $path;
            } else {
                $toDelete[] = $path;
            }
        }

        $this->deleteFiles($toDelete);
        $storedNew = $this->storeEvidence($newFiles, $date, $category);

        return array_values(array_unique(array_merge($kept, $storedNew)));
    }

    /**
     * Remove specific paths from an existing evidence list and delete them from disk.
     *
     * @param  array<int, string>|string|null  $existingPaths
     * @param  array<int, string>  $pathsToRemove
     * @return list<string>
     */
    public function removeSelectedEvidence(array|string|null $existingPaths, array $pathsToRemove): array
    {
        $current = $this->normalizePaths($existingPaths);
        $removeSet = array_flip($this->normalizePaths($pathsToRemove));

        $remaining = [];
        $deleted = [];

        foreach ($current as $path) {
            if (isset($removeSet[$path])) {
                $deleted[] = $path;
            } else {
                $remaining[] = $path;
            }
        }

        $this->deleteFiles($deleted);

        return $remaining;
    }

    /**
     * Replace a single bukti permintaan file and delete the previous one safely.
     */
    public function replaceBuktiPermintaan(
        ?string $existingPath,
        ?UploadedFile $newFile,
        mixed $date = null,
        string $category = 'bukti'
    ): ?string {
        if (! $newFile instanceof UploadedFile || ! $newFile->isValid()) {
            return $this->sanitizeStoredPath($existingPath);
        }

        $newPath = $this->storeBuktiPermintaan($newFile, $date, $category);
        $this->deleteFile($existingPath);

        return $newPath;
    }

    /**
     * Safely delete a single file from the public disk (ignores missing files & path traversal).
     */
    public function deleteFile(?string $path): bool
    {
        $normalized = $this->sanitizeStoredPath($path);
        if ($normalized === null) {
            return false;
        }

        if (str_starts_with($normalized, 'uploads/')) {
            $legacyPath = public_path($normalized);
            if (is_file($legacyPath)) {
                return @unlink($legacyPath);
            }
        }

        $disk = Storage::disk(self::DISK);
        if (! $disk->exists($normalized)) {
            return false;
        }

        return $disk->delete($normalized);
    }

    /**
     * Safely delete multiple files (supports array, JSON string, or comma-separated legacy string).
     */
    public function deleteFiles(array|string|null $paths): int
    {
        $deletedCount = 0;

        foreach ($this->normalizePaths($paths) as $path) {
            if ($this->deleteFile($path)) {
                $deletedCount++;
            }
        }

        return $deletedCount;
    }

    /**
     * Normalize stored path inputs (array, JSON array string, or comma-separated string).
     *
     * @return list<string>
     */
    public function normalizePaths(array|string|null $paths): array
    {
        if ($paths === null || $paths === '' || $paths === []) {
            return [];
        }

        if (is_string($paths)) {
            $trimmed = trim($paths);
            if (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                $items = is_array($decoded) ? $decoded : [];
            } else {
                $items = explode(',', $trimmed);
            }
        } else {
            $items = $paths;
        }

        $normalized = [];
        foreach ($items as $item) {
            $clean = $this->sanitizeStoredPath(is_string($item) ? $item : null);
            if ($clean !== null) {
                $normalized[] = $clean;
            }
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Resolve a root-relative public URL for a stored path (works across any host/port, supports both `storage/` and legacy `uploads/`).
     */
    public function publicUrl(?string $path): ?string
    {
        return self::resolvePublicUrl($path);
    }

    public static function resolvePublicUrl(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = str_replace('\\', '/', trim($path));
        if ($trimmed === '' || str_contains($trimmed, '..')) {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $clean = ltrim($trimmed, '/');
        if (str_starts_with($clean, 'uploads/')) {
            return '/'.$clean;
        }

        foreach (['storage/app/public/', 'public/storage/', 'storage/'] as $prefix) {
            if (str_starts_with($clean, $prefix)) {
                $clean = substr($clean, strlen($prefix));
            }
        }

        $clean = ltrim($clean, '/');
        if ($clean === '') {
            return null;
        }

        return '/storage/'.$clean;
    }

    public static function isAllowedImageUpload(mixed $file): bool
    {
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return false;
        }

        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        $guessedExt = strtolower((string) $file->guessExtension());
        $mime = strtolower((string) $file->getMimeType());
        $clientMime = strtolower((string) $file->getClientMimeType());

        if (in_array($clientExt, self::BLOCKED_DOCUMENT_EXTENSIONS, true)
            || in_array($guessedExt, self::BLOCKED_DOCUMENT_EXTENSIONS, true)) {
            return false;
        }

        if (str_starts_with($mime, 'image/')) {
            return true;
        }

        if (($mime === '' || $mime === 'application/octet-stream')
            && (in_array($clientExt, self::IMAGE_EXTENSIONS, true) || str_starts_with($clientMime, 'image/'))) {
            return true;
        }

        // SVG files are sometimes detected as text/plain or application/xml by fileinfo
        if (in_array($clientExt, ['svg', 'svgz'], true) && in_array($mime, ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml', 'text/html'], true)) {
            return true;
        }

        return false;
    }

    private function resolveSafeExtension(UploadedFile $file, string $category): string
    {
        if ($category === 'evidence' && ! self::isAllowedImageUpload($file)) {
            throw new InvalidArgumentException('File harus berupa gambar (PDF, Word, dan dokumen non-gambar tidak diperbolehkan).');
        }

        $allowed = $category === 'evidence'
            ? self::IMAGE_EXTENSIONS
            : self::ATTACHMENT_EXTENSIONS;

        $candidates = array_filter([
            strtolower((string) $file->guessExtension()),
            strtolower((string) $file->getClientOriginalExtension()),
        ]);

        foreach ($candidates as $ext) {
            $normalizedExt = $ext === 'jpeg' ? 'jpg' : $ext;
            if (in_array($normalizedExt, $allowed, true) || in_array($ext, $allowed, true)) {
                return $normalizedExt;
            }
        }

        $mime = strtolower((string) $file->getMimeType());
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/pjpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/apng' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/bmp' => 'bmp',
            'image/x-ms-bmp' => 'bmp',
            'image/svg+xml' => 'svg',
            'image/tiff' => 'tiff',
            'image/avif' => 'avif',
            'image/heic' => 'heic',
            'image/heif' => 'heif',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
            'application/pdf' => 'pdf',
        ];

        if (isset($mimeMap[$mime]) && ($category === 'evidence' || in_array($mimeMap[$mime], $allowed, true))) {
            return $mimeMap[$mime];
        }

        if ($category === 'evidence' && str_starts_with($mime, 'image/')) {
            $sub = preg_replace('/[^a-z0-9]/', '', explode(';', substr($mime, 6))[0]) ?: 'img';

            return $sub;
        }

        $allowedText = implode(', ', $allowed);
        throw new InvalidArgumentException("File type is not allowed for [{$category}]. Allowed types: {$allowedText}.");
    }

    private function formatDateFolder(mixed $date): string
    {
        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date)->format('Y/m/d');
        }

        if (is_string($date) && trim($date) !== '') {
            try {
                return Carbon::parse($date)->format('Y/m/d');
            } catch (Throwable) {
                // Fall back to today's date when input cannot be parsed
            }
        }

        return now()->format('Y/m/d');
    }

    private function sanitizeStoredPath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $normalized = str_replace('\\', '/', trim($path));
        if ($normalized === '' || str_contains($normalized, '..')) {
            return null;
        }

        $prefixes = [
            'storage/app/public/',
            'public/storage/',
            'storage/',
            '/',
        ];

        foreach ($prefixes as $prefix) {
            if (str_starts_with($normalized, $prefix)) {
                $normalized = substr($normalized, strlen($prefix));
            }
        }

        $normalized = ltrim($normalized, '/');

        return $normalized !== '' ? $normalized : null;
    }
}
