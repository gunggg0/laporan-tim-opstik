<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class GoogleDriveMediaService
{
    private const HTTP_TIMEOUT_SECONDS = 15;

    private const MAX_REDIRECTS = 4;

    private const MAX_API_PAGES = 50;

    private const ID_PATTERN = '/^[A-Za-z0-9_-]{10,120}$/';

    /**
     * Exact allowed Google hosts for Drive/Sheets/Download requests.
     *
     * @var list<string>
     */
    private const ALLOWED_EXACT_HOSTS = [
        'drive.google.com',
        'docs.google.com',
        'www.googleapis.com',
        'drive.usercontent.google.com',
        'googleusercontent.com',
    ];

    /**
     * Image extensions recognized when Drive reports generic octet-stream MIME.
     *
     * @var list<string>
     */
    private const IMAGE_EXTENSIONS = [
        'jpg', 'jpeg', 'jfif', 'pjpeg', 'pjp', 'png', 'apng', 'gif', 'webp',
        'bmp', 'dib', 'svg', 'tif', 'tiff', 'avif', 'heic', 'heif', 'ico', 'cur', 'xbm',
    ];

    public function __construct(
        private readonly ReportUploadService $uploader,
    ) {}

    /**
     * Parse a Google Drive file or folder URL into `['type' => 'file'|'folder', 'id' => string]`.
     *
     * @return array{type: 'file'|'folder', id: string}
     *
     * @throws InvalidArgumentException
     */
    public function parseDriveUrl(string $url): array
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            throw new InvalidArgumentException('URL Google Drive tidak boleh kosong.');
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Format URL Google Drive tidak valid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (! in_array($scheme, ['https', 'http'], true) || ! in_array($host, ['drive.google.com', 'docs.google.com'], true)) {
            throw new InvalidArgumentException('URL harus berasal dari drive.google.com atau docs.google.com.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('URL Google Drive tidak valid.');
        }

        $path = (string) ($parts['path'] ?? '');
        $query = [];
        if (isset($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        if (preg_match('#^/spreadsheets/(?:u/\d+/)?d/#', $path) === 1) {
            throw new InvalidArgumentException('URL tersebut adalah Google Spreadsheet, bukan link file atau folder gambar Google Drive.');
        }

        $type = null;
        $id = null;

        // Folder URLs: /drive/folders/{ID}, /drive/u/0/folders/{ID}, /drive/mobile/folders/{ID}
        if (preg_match('#^/drive/(?:u/\d+/|mobile/)?folders/([^/?\#]+)#', $path, $matches) === 1) {
            $type = 'folder';
            $id = $matches[1];
        } elseif (preg_match('#^/folderview/?$#', $path) === 1 && isset($query['id']) && is_string($query['id'])) {
            $type = 'folder';
            $id = $query['id'];
        } elseif (preg_match('#^/file/(?:u/\d+/)?d/([^/?\#]+)#', $path, $matches) === 1) {
            $type = 'file';
            $id = $matches[1];
        } elseif (preg_match('#^/(?:open|uc)/?$#', $path) === 1 && isset($query['id']) && is_string($query['id'])) {
            $type = 'file';
            $id = $query['id'];
        }

        if ($type === null || ! is_string($id) || preg_match(self::ID_PATTERN, $id) !== 1) {
            throw new InvalidArgumentException('ID file/folder Google Drive tidak valid atau tidak ditemukan pada URL.');
        }

        return [
            'type' => $type,
            'id' => $id,
        ];
    }

    /**
     * Strict SSRF host + resolved IP validation for Google Drive / Sheets / Download hosts.
     */
    public function isDriveHost(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return false;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['https', 'http'], true)) {
            return false;
        }

        if (isset($parts['port']) && ! in_array((int) $parts['port'], [80, 443], true)) {
            return false;
        }

        $host = strtolower(rtrim((string) ($parts['host'] ?? ''), '.'));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        if (! $this->isAllowedGoogleHostname($host)) {
            return false;
        }

        return $this->resolvesOnlyToPublicIps($host);
    }

    /**
     * Download all valid image files from a Google Drive file or folder URL.
     *
     * @return list<string> Stored relative paths on `ReportUploadService::DISK`
     */
    public function fetchImagesFromUrl(string $url, mixed $targetDate = null): array
    {
        $parsed = $this->parseDriveUrl($url);

        if ($parsed['type'] === 'file') {
            return [$this->fetchSingleFile($parsed['id'], $targetDate)];
        }

        return $this->fetchFolderImages($parsed['id'], $targetDate);
    }

    /**
     * Batch-cached image fetcher: downloads a Drive URL once per batch and duplicates
     * local files for subsequent rows sharing the same URL so every report owns independent files.
     *
     * @param  array<string, list<string>>  $batchCache
     * @return list<string>
     */
    public function fetchImagesCachedForBatch(string $url, mixed $targetDate, array &$batchCache): array
    {
        $normalizedUrl = trim($url);
        $parsed = $this->parseDriveUrl($normalizedUrl);
        $canonicalKey = $parsed['type'].':'.$parsed['id'];

        $cachedPaths = $batchCache[$normalizedUrl] ?? $batchCache[$canonicalKey] ?? null;
        if (is_array($cachedPaths) && $cachedPaths !== []) {
            $duplicated = [];
            try {
                foreach ($cachedPaths as $sourcePath) {
                    $duplicated[] = $this->uploader->duplicateStoredImage((string) $sourcePath, 'evidence', $targetDate);
                }

                return $duplicated;
            } catch (Throwable) {
                $this->uploader->deleteFiles($duplicated);
            }
        }

        $freshPaths = $this->fetchImagesFromUrl($normalizedUrl, $targetDate);
        $batchCache[$normalizedUrl] = $freshPaths;
        $batchCache[$canonicalKey] = $freshPaths;

        return $freshPaths;
    }

    /**
     * Fetch a public Google Spreadsheet as CSV string.
     */
    public function fetchGoogleSheetCsv(string $url): string
    {
        $trimmed = trim($url);
        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Format URL Google Spreadsheet tidak valid.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if (! in_array($scheme, ['https', 'http'], true) || $host !== 'docs.google.com') {
            throw new InvalidArgumentException('URL Spreadsheet harus berasal dari docs.google.com/spreadsheets/d/...');
        }

        if (preg_match('#^/spreadsheets/(?:u/\d+/)?d/([A-Za-z0-9_-]{10,120})(?:/|$)#', $path, $matches) !== 1) {
            throw new InvalidArgumentException('ID Google Spreadsheet tidak valid atau tidak ditemukan pada URL.');
        }

        $sheetId = $matches[1];
        $gid = $this->extractSheetGid($parts);

        $exportUrl = "https://docs.google.com/spreadsheets/d/{$sheetId}/export?format=csv";
        if ($gid !== null) {
            $exportUrl .= '&gid='.$gid;
        }

        $response = $this->safeGet($exportUrl);
        $status = $response->status();

        if (in_array($status, [401, 403], true)) {
            throw new RuntimeException('Google Spreadsheet tidak dapat diakses publik (pastikan Anyone with the link).');
        }
        if ($status === 404) {
            throw new RuntimeException('Google Spreadsheet tidak ditemukan.');
        }
        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengunduh Google Spreadsheet (HTTP {$status}).");
        }

        $body = $response->body();
        $contentType = strtolower((string) $response->header('Content-Type'));
        if ($this->isHtmlLoginOrErrorPage($body, $contentType)) {
            throw new RuntimeException('Google Spreadsheet tidak dapat diakses publik (pastikan Anyone with the link).');
        }

        if (trim($body) === '') {
            throw new RuntimeException('Google Spreadsheet kosong atau tidak memiliki data CSV.');
        }

        return $body;
    }

    private function fetchSingleFile(string $fileId, mixed $targetDate): string
    {
        $downloadUrl = "https://drive.google.com/uc?export=download&id={$fileId}";
        $cookies = [];
        $response = $this->safeGet($downloadUrl, [], [], $cookies);

        $this->assertDriveDownloadHttpSuccess($response);

        $body = $response->body();
        $contentType = strtolower((string) $response->header('Content-Type'));

        if ($this->isHtmlResponse($body, $contentType)) {
            if ($this->isGoogleLoginOrAccessDeniedHtml($body)) {
                throw new RuntimeException('Link Google Drive tidak dapat diakses publik (pastikan Anyone with the link)');
            }

            $confirmTarget = $this->extractVirusScanConfirmTarget($body, $fileId, $cookies);
            if ($confirmTarget === null) {
                throw new RuntimeException('Link Google Drive tidak dapat diakses publik (pastikan Anyone with the link)');
            }

            $response = $this->safeGet($confirmTarget['url'], $confirmTarget['query'], [], $cookies);
            $this->assertDriveDownloadHttpSuccess($response);

            $body = $response->body();
            $contentType = strtolower((string) $response->header('Content-Type'));

            if ($this->isHtmlResponse($body, $contentType)) {
                if ($this->isGoogleLoginOrAccessDeniedHtml($body)) {
                    throw new RuntimeException('Link Google Drive tidak dapat diakses publik (pastikan Anyone with the link)');
                }

                throw new RuntimeException('File Google Drive tidak menghasilkan gambar yang valid (pastikan link mengarah ke file gambar dan bersifat publik).');
            }
        }

        $filename = $this->extractFilenameFromContentDisposition((string) $response->header('Content-Disposition'));
        $extOrMime = $contentType !== '' ? $contentType : (string) pathinfo((string) $filename, PATHINFO_EXTENSION);

        return $this->uploader->storeRawImageContent($body, $extOrMime, 'evidence', $targetDate, $filename);
    }

    /**
     * @return list<string>
     */
    private function fetchFolderImages(string $folderId, mixed $targetDate): array
    {
        $apiKey = trim((string) config('services.google_drive.key', ''));
        if ($apiKey === '') {
            throw new RuntimeException('GOOGLE_DRIVE_API_KEY belum dikonfigurasi di .env untuk membaca folder Google Drive');
        }

        $allItems = $this->listFolderItems($folderId, $apiKey);

        // OPSI A STRICT SUBFOLDER RULE: abort immediately if ANY subfolder exists inside the folder
        foreach ($allItems as $item) {
            $mimeType = strtolower((string) ($item['mimeType'] ?? ''));
            if ($mimeType === 'application/vnd.google-apps.folder') {
                $folderName = (string) ($item['name'] ?? 'Subfolder');
                throw new RuntimeException('Folder Google Drive mengandung subfolder ("'.$folderName.'"), baris laporan dilewati sesuai kebijakan');
            }
        }

        $imageItems = [];
        $nonImageNames = [];

        foreach ($allItems as $item) {
            $itemId = (string) ($item['id'] ?? '');
            $itemName = (string) ($item['name'] ?? 'file');
            $mimeType = strtolower((string) ($item['mimeType'] ?? ''));

            if ($itemId === '' || preg_match(self::ID_PATTERN, $itemId) !== 1) {
                continue;
            }

            if ($this->isDriveFolderImageCandidate($itemName, $mimeType)) {
                $imageItems[] = [
                    'id' => $itemId,
                    'name' => $itemName,
                    'mimeType' => $mimeType,
                ];
            } else {
                $nonImageNames[] = $itemName;
            }
        }

        if ($imageItems === []) {
            if ($nonImageNames !== []) {
                $sample = implode(', ', array_slice($nonImageNames, 0, 3));
                throw new RuntimeException("Folder Google Drive tidak memiliki file gambar valid (berisi file non-gambar: {$sample}).");
            }

            throw new RuntimeException('Folder Google Drive kosong atau tidak memiliki file gambar.');
        }

        $storedPaths = [];
        try {
            foreach ($imageItems as $item) {
                $mediaUrl = "https://www.googleapis.com/drive/v3/files/{$item['id']}";
                $response = $this->safeGet($mediaUrl, [
                    'alt' => 'media',
                    'supportsAllDrives' => 'true',
                    'key' => $apiKey,
                ]);

                if (in_array($response->status(), [401, 403], true)) {
                    throw new RuntimeException('Link Google Drive tidak dapat diakses publik (pastikan Anyone with the link)');
                }
                if (! $response->successful()) {
                    throw new RuntimeException("Gagal mengunduh gambar \"{$item['name']}\" dari Google Drive (HTTP {$response->status()}).");
                }

                $contentType = strtolower((string) $response->header('Content-Type'));
                $extOrMime = $contentType !== '' && $contentType !== 'application/octet-stream'
                    ? $contentType
                    : ($item['mimeType'] !== '' ? $item['mimeType'] : (string) pathinfo($item['name'], PATHINFO_EXTENSION));

                $storedPaths[] = $this->uploader->storeRawImageContent(
                    $response->body(),
                    $extOrMime,
                    'evidence',
                    $targetDate,
                    $item['name']
                );
            }
        } catch (Throwable $e) {
            if ($storedPaths !== []) {
                $this->uploader->deleteFiles($storedPaths);
            }
            throw $e;
        }

        return $storedPaths;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function listFolderItems(string $folderId, string $apiKey): array
    {
        $items = [];
        $pageToken = null;
        $pageCount = 0;

        do {
            $pageCount++;
            if ($pageCount > self::MAX_API_PAGES) {
                throw new RuntimeException('Folder Google Drive melebihi batas halaman API maksimum.');
            }

            $query = [
                'q' => "'{$folderId}' in parents and trashed = false",
                'fields' => 'nextPageToken,files(id,name,mimeType,size)',
                'pageSize' => 1000,
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
                'key' => $apiKey,
            ];

            if ($pageToken !== null && $pageToken !== '') {
                $query['pageToken'] = $pageToken;
            }

            $response = $this->safeGet('https://www.googleapis.com/drive/v3/files', $query);

            if (! $response->successful()) {
                $errorReason = strtolower((string) data_get($response->json(), 'error.errors.0.reason', ''));
                $errorMessage = (string) data_get($response->json(), 'error.message', '');

                if (str_contains(strtolower($errorMessage), 'api key') || $errorReason === 'keyinvalid') {
                    throw new RuntimeException('GOOGLE_DRIVE_API_KEY tidak valid atau dibatasi pada Google Cloud Console.');
                }

                if (in_array($response->status(), [401, 403, 404], true)) {
                    throw new RuntimeException('Folder Google Drive tidak dapat diakses publik (pastikan Anyone with the link) atau ID folder tidak ditemukan.');
                }

                throw new RuntimeException("Gagal membaca daftar isi folder Google Drive (HTTP {$response->status()}).");
            }

            $json = $response->json();
            $files = is_array($json['files'] ?? null) ? $json['files'] : [];
            foreach ($files as $file) {
                if (is_array($file)) {
                    $items[] = $file;
                }
            }

            $next = $json['nextPageToken'] ?? null;
            $pageToken = is_string($next) && $next !== '' ? $next : null;
        } while ($pageToken !== null);

        return $items;
    }

    private function isDriveFolderImageCandidate(string $name, string $mimeType): bool
    {
        if (str_starts_with($mimeType, 'application/vnd.google-apps.')) {
            return false;
        }

        if (str_starts_with($mimeType, 'image/')) {
            return true;
        }

        if ($mimeType === '' || $mimeType === 'application/octet-stream') {
            $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));

            return in_array($ext, self::IMAGE_EXTENSIONS, true);
        }

        return false;
    }

    /**
     * Perform an SSRF-safe GET request, manually following up to 4 redirects and
     * re-validating every redirect target host + resolved IP before requesting.
     *
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $cookies
     */
    private function safeGet(string $url, array $query = [], array $headers = [], array &$cookies = []): Response
    {
        $currentUrl = $this->appendQuery($url, $query);

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            if (! $this->isDriveHost($currentUrl)) {
                $redirectHost = strtolower((string) (parse_url($currentUrl, PHP_URL_HOST) ?? ''));
                if ($hop > 0 && $redirectHost === 'accounts.google.com') {
                    throw new RuntimeException('Link Google Drive tidak dapat diakses publik (pastikan Anyone with the link)');
                }

                throw new RuntimeException('Target URL/redirect Google Drive ditolak oleh kebijakan keamanan SSRF.');
            }

            $requestHeaders = array_merge([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) PortalOpsTIK/1.0',
            ], $headers);

            if ($cookies !== []) {
                $pairs = [];
                foreach ($cookies as $k => $v) {
                    $pairs[] = "{$k}={$v}";
                }
                $requestHeaders['Cookie'] = implode('; ', $pairs);
            }

            try {
                $response = $this->httpClient()
                    ->withHeaders($requestHeaders)
                    ->withOptions(['allow_redirects' => false])
                    ->get($currentUrl);
            } catch (Throwable) {
                throw new RuntimeException('Gagal terhubung ke server Google Drive. Periksa koneksi lalu coba lagi.');
            }

            $this->collectCookies($response, $cookies);

            $status = $response->status();
            if (! in_array($status, [301, 302, 303, 307, 308], true)) {
                return $response;
            }

            $location = trim((string) $response->header('Location'));
            if ($location === '') {
                return $response;
            }

            if ($hop === self::MAX_REDIRECTS) {
                throw new RuntimeException('Terlalu banyak pengalihan (redirect) dari Google Drive.');
            }

            $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
        }

        throw new RuntimeException('Gagal mengunduh dari Google Drive setelah batas redirect tercapai.');
    }

    private function httpClient(): PendingRequest
    {
        $client = Http::timeout(self::HTTP_TIMEOUT_SECONDS);

        $caPath = $this->resolveCaBundlePath();
        if ($caPath !== null) {
            $client = $client->withOptions(['verify' => $caPath]);
        }

        return $client;
    }

    private function resolveCaBundlePath(): ?string
    {
        foreach (['curl.cainfo', 'openssl.cafile'] as $iniKey) {
            $val = trim((string) ini_get($iniKey));
            if ($val !== '' && is_file($val) && is_readable($val)) {
                return null;
            }
        }

        $certLocations = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : [];
        $defaultCertFile = (string) ($certLocations['default_cert_file'] ?? '');
        if ($defaultCertFile !== '' && is_file($defaultCertFile) && is_readable($defaultCertFile)) {
            return null;
        }

        $candidates = [
            'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
            'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
            'C:\\Windows\\System32\\curl-ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function isAllowedGoogleHostname(string $host): bool
    {
        if (in_array($host, self::ALLOWED_EXACT_HOSTS, true)) {
            return true;
        }

        return str_ends_with($host, '.googleusercontent.com')
            && strlen($host) > strlen('.googleusercontent.com')
            && preg_match('/^[a-z0-9.-]+$/', $host) === 1;
    }

    private function resolvesOnlyToPublicIps(string $host): bool
    {
        $ips = [];

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    $ip = $record['ip'] ?? $record['ipv6'] ?? null;
                    if (is_string($ip) && $ip !== '') {
                        $ips[] = $ip;
                    }
                }
            }
        }

        if ($ips === [] && function_exists('gethostbynamel')) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                $ips = array_merge($ips, $v4);
            }
        }

        $ips = array_values(array_unique($ips));
        if ($ips === []) {
            return false;
        }

        foreach ($ips as $ip) {
            $isPublic = filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );

            if ($isPublic === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function appendQuery(string $url, array $query): string
    {
        if ($query === []) {
            return $url;
        }

        $separator = str_contains($url, '?') ? '&' : '?';

        return $url.$separator.http_build_query($query);
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
            return $location;
        }

        $baseParts = parse_url($baseUrl);
        if (! is_array($baseParts) || ! isset($baseParts['scheme'], $baseParts['host'])) {
            return $location;
        }

        $origin = $baseParts['scheme'].'://'.$baseParts['host'];
        if (str_starts_with($location, '//')) {
            return $baseParts['scheme'].':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        return $origin.'/'.ltrim($location, '/');
    }

    /**
     * @param  array<string, string>  $cookies
     */
    private function collectCookies(Response $response, array &$cookies): void
    {
        $rawHeaders = $response->headers()['Set-Cookie'] ?? $response->headers()['set-cookie'] ?? [];
        if (! is_array($rawHeaders)) {
            $rawHeaders = [$rawHeaders];
        }

        foreach ($rawHeaders as $headerLine) {
            if (! is_string($headerLine)) {
                continue;
            }
            $pair = explode(';', $headerLine, 2)[0];
            if (str_contains($pair, '=')) {
                [$name, $val] = explode('=', $pair, 2);
                $name = trim($name);
                if ($name !== '') {
                    $cookies[$name] = trim($val);
                }
            }
        }
    }

    private function assertDriveDownloadHttpSuccess(Response $response): void
    {
        $status = $response->status();

        if (in_array($status, [401, 403], true)) {
            throw new RuntimeException('Link Google Drive tidak dapat diakses publik (pastikan Anyone with the link)');
        }
        if ($status === 404) {
            throw new RuntimeException('File Google Drive tidak ditemukan atau sudah dihapus.');
        }
        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengunduh file Google Drive (HTTP {$status}).");
        }
    }

    private function isHtmlResponse(string $body, string $contentType): bool
    {
        if (str_contains($contentType, 'text/html')) {
            return true;
        }

        $sample = ltrim(substr($body, 0, 1024));

        return preg_match('/^(?:<!DOCTYPE\s+html|<html\b)/i', $sample) === 1;
    }

    private function isHtmlLoginOrErrorPage(string $body, string $contentType): bool
    {
        if (! $this->isHtmlResponse($body, $contentType)) {
            return false;
        }

        return true;
    }

    private function isGoogleLoginOrAccessDeniedHtml(string $body): bool
    {
        $needles = [
            'accounts.google.com/ServiceLogin',
            'accounts.google.com/v3/signin',
            'Sign in - Google Accounts',
            'You need access',
            'Request access',
            'Minta akses',
            'Perlu akses',
            'Login - Akun Google',
        ];

        foreach ($needles as $needle) {
            if (stripos($body, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract Google Drive large-file virus-scan confirmation form or confirm token.
     *
     * @param  array<string, string>  $cookies
     * @return array{url: string, query: array<string, string>}|null
     */
    private function extractVirusScanConfirmTarget(string $html, string $fileId, array $cookies): ?array
    {
        // Modern Google Drive usercontent confirmation form
        if (preg_match('/<form[^>]*action=["\']([^"\']*drive\.usercontent\.google\.com\/download[^"\']*)["\'][^>]*>(.*?)<\/form>/is', $html, $formMatch) === 1) {
            $action = html_entity_decode($formMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $formBody = $formMatch[2];
            $query = [];

            if (preg_match_all('/<input\b[^>]*>/is', $formBody, $inputMatches)) {
                foreach ($inputMatches[0] as $inputTag) {
                    if (preg_match('/\btype=["\']?submit["\']?/i', $inputTag) === 1) {
                        continue;
                    }
                    if (preg_match('/\bname=["\']([^"\']+)["\']/i', $inputTag, $nMatch) === 1
                        && preg_match('/\bvalue=["\']([^"\']*)["\']/i', $inputTag, $vMatch) === 1) {
                        $query[$nMatch[1]] = html_entity_decode($vMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    }
                }
            }

            if ($query !== []) {
                return [
                    'url' => $action,
                    'query' => $query,
                ];
            }
        }

        // Legacy confirm= token in href or cookie download_warning_*
        foreach ($cookies as $cookieName => $cookieValue) {
            if (str_starts_with($cookieName, 'download_warning') && $cookieValue !== '') {
                return [
                    'url' => 'https://drive.google.com/uc',
                    'query' => [
                        'export' => 'download',
                        'confirm' => $cookieValue,
                        'id' => $fileId,
                    ],
                ];
            }
        }

        if (preg_match('/confirm=([A-Za-z0-9_-]{1,64})/', $html, $confirmMatch) === 1) {
            return [
                'url' => 'https://drive.google.com/uc',
                'query' => [
                    'export' => 'download',
                    'confirm' => $confirmMatch[1],
                    'id' => $fileId,
                ],
            ];
        }

        return null;
    }

    private function extractFilenameFromContentDisposition(string $header): ?string
    {
        if ($header === '') {
            return null;
        }

        if (preg_match("/filename\*\s*=\s*UTF-8''([^;\r\n]+)/i", $header, $match) === 1) {
            return rawurldecode(trim($match[1], " \t\"'"));
        }

        if (preg_match('/filename\s*=\s*"([^"]+)"/i', $header, $match) === 1) {
            return $match[1];
        }

        if (preg_match('/filename\s*=\s*([^;\r\n]+)/i', $header, $match) === 1) {
            return trim($match[1], " \t\"'");
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $urlParts
     */
    private function extractSheetGid(array $urlParts): ?string
    {
        if (isset($urlParts['query']) && is_string($urlParts['query'])) {
            parse_str($urlParts['query'], $query);
            if (isset($query['gid']) && is_scalar($query['gid']) && preg_match('/^\d+$/', (string) $query['gid']) === 1) {
                return (string) $query['gid'];
            }
        }

        if (isset($urlParts['fragment']) && is_string($urlParts['fragment'])) {
            parse_str($urlParts['fragment'], $frag);
            if (isset($frag['gid']) && is_scalar($frag['gid']) && preg_match('/^\d+$/', (string) $frag['gid']) === 1) {
                return (string) $frag['gid'];
            }
        }

        return null;
    }
}
