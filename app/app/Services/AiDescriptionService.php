<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AiDescriptionService
{
    private const STOPWORDS = [
        'dan', 'atau', 'di', 'ke', 'dari', 'untuk', 'pada', 'yang', 'dengan',
        'dalam', 'oleh', 'sebagai', 'atas', 'kegiatan', 'pekerjaan', 'pelaksanaan',
        'tim', 'opstik', 'tik', 'ruang', 'gedung', 'hari', 'ini', 'serta',
    ];

    /**
     * Domain definitions for Opstik IT/network/AV/hybrid/troubleshooting/relayout tasks.
     *
     * @var array<string, array{keywords: list<string>, label: string}>
     */
    private const DOMAINS = [
        'zoom' => [
            'label' => 'Admin Zoom & Video Conference',
            'keywords' => [
                'zoom', 'meeting', 'webinar', 'vicon', 'teleconference', 'vidcon',
                'breakout', 'host', 'co-host', 'cohost', 'spotlight', 'waiting',
                'virtual', 'daring', 'online', 'link', 'rapat',
            ],
        ],
        'youtube' => [
            'label' => 'Admin YouTube & Live Streaming',
            'keywords' => [
                'youtube', 'streaming', 'stream', 'live', 'obs', 'broadcast',
                'siaran', 'encoder', 'bitrate', 'rtmp', 'thumbnail', 'channel',
            ],
        ],
        'hybrid' => [
            'label' => 'Supporting Hybrid & Audio Visual',
            'keywords' => [
                'hybrid', 'audio', 'visual', 'av', 'sound', 'mixer', 'mic',
                'microphone', 'speaker', 'proyektor', 'projector', 'videotron',
                'tv', 'hdmi', 'kamera', 'camera', 'capture', 'seminar', 'acara',
                'upacara', 'sosialisasi', 'bimtek', 'workshop', 'aula',
            ],
        ],
        'network_install' => [
            'label' => 'Instalasi & Dukungan Jaringan',
            'keywords' => [
                'pasang', 'instalasi', 'tarik', 'kabel', 'lan', 'utp', 'rj45',
                'crimping', 'patch', 'cord', 'port', 'switch', 'router', 'wifi',
                'wi-fi', 'access', 'point', 'ap', 'jaringan', 'internet', 'mikrotik',
            ],
        ],
        'network_relayout' => [
            'label' => 'Assesment & Relayout Jaringan',
            'keywords' => [
                'relayout', 'assesment', 'assessment', 'survey', 'audit', 'penataan',
                'rack', 'rak', 'topologi', 'topology', 'mapping', 'pemetaan',
                'migrasi', 'infrastruktur', 'heatmap', 'bandwidth', 'pengecekan',
            ],
        ],
        'troubleshooting' => [
            'label' => 'Troubleshooting Jaringan & Perangkat TIK',
            'keywords' => [
                'troubleshooting', 'troubleshoot', 'perbaikan', 'perbaiki', 'gangguan',
                'error', 'kendala', 'rusak', 'lambat', 'putus', 'mati', 'lemot',
                'ip', 'dhcp', 'dns', 'ping', 'pc', 'komputer', 'laptop', 'printer',
                'scanner', 'cctv', 'software', 'aplikasi', 'driver', 'windows',
            ],
        ],
        'supporting' => [
            'label' => 'Supporting & Operasional TIK',
            'keywords' => [
                'support', 'supporting', 'pendampingan', 'standby', 'dukungan',
                'persiapan', 'pemeliharaan', 'maintenance', 'inventaris', 'setup',
                'konfigurasi', 'perangkat', 'koordinasi', 'dokumentasi',
            ],
        ],
    ];

    /**
     * Generate 4 distinct Indonesian task description suggestions (`uraian`) for a job title.
     *
     * @param  array{
     *     jenis_rhk?: string|null,
     *     jenis_pekerjaan?: array<int, string>|string|null,
     *     lokasi?: string|null,
     *     lokasi_detail?: string|null,
     *     user_id?: int|string|null,
     *     variant?: int|string|null,
     *     exclude_texts?: array<int, string>|null
     * }  $context
     * @return array{
     *     suggestions: array<int, array{title: string, summary: string, text: string}>,
     *     source: 'ollama'|'local'
     * }
     */
    public function suggest(string $namaPekerjaan, array $context = []): array
    {
        $normalizedContext = $this->normalizeContext($namaPekerjaan, $context);
        $targetCount = max(1, (int) config('ai.suggestions_count', 4));
        $driver = strtolower((string) config('ai.driver', 'auto'));

        if ($driver !== 'local') {
            $ollamaSuggestions = $this->requestOllama($normalizedContext, $targetCount);

            if ($ollamaSuggestions !== null && count($ollamaSuggestions) > 0) {
                if (count($ollamaSuggestions) < $targetCount) {
                    $localBackup = $this->buildLocalSuggestions($normalizedContext, $targetCount);
                    $ollamaSuggestions = $this->mergeUniqueSuggestions($ollamaSuggestions, $localBackup, $targetCount);
                }

                return [
                    'suggestions' => array_slice($ollamaSuggestions, 0, $targetCount),
                    'source' => 'ollama',
                ];
            }
        }

        return [
            'suggestions' => $this->buildLocalSuggestions($normalizedContext, $targetCount),
            'source' => 'local',
        ];
    }

    /**
     * Check whether the configured local Ollama daemon responds cleanly.
     */
    public function isOllamaAvailable(): bool
    {
        $baseUrl = rtrim((string) config('ai.ollama.url', 'http://127.0.0.1:11434'), '/');
        $connectTimeout = max(0.5, (float) config('ai.ollama.connect_timeout', 1.5));

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($connectTimeout)
                ->get("{$baseUrl}/api/tags");

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Normalize incoming context parameters into a clean internal structure.
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null,
     *     variant: int,
     *     exclude_texts: list<string>
     * }
     */
    private function normalizeContext(string $namaPekerjaan, array $context): array
    {
        $jenisPekerjaan = $context['jenis_pekerjaan'] ?? [];
        if (is_string($jenisPekerjaan)) {
            $jenisPekerjaan = array_values(array_filter(array_map('trim', explode(',', $jenisPekerjaan))));
        } elseif (is_array($jenisPekerjaan)) {
            $jenisPekerjaan = array_values(array_filter(array_map(
                static fn ($item): string => trim((string) $item),
                $jenisPekerjaan
            )));
        } else {
            $jenisPekerjaan = [];
        }

        $userId = isset($context['user_id']) && $context['user_id'] !== '' && is_numeric($context['user_id'])
            ? (int) $context['user_id']
            : null;

        $variant = max(0, (int) ($context['variant'] ?? 0));

        $excludeTexts = [];
        if (is_array($context['exclude_texts'] ?? null)) {
            foreach ($context['exclude_texts'] as $item) {
                if (! is_scalar($item)) {
                    continue;
                }
                $cleaned = $this->cleanMultilineDescription((string) $item);
                if ($cleaned !== '') {
                    $excludeTexts[] = $cleaned;
                }
            }
            $excludeTexts = array_values(array_unique($excludeTexts));
        }

        return [
            'nama_pekerjaan' => trim($namaPekerjaan),
            'jenis_rhk' => trim((string) ($context['jenis_rhk'] ?? '')),
            'jenis_pekerjaan' => $jenisPekerjaan,
            'lokasi' => trim((string) ($context['lokasi'] ?? '')),
            'lokasi_detail' => trim((string) ($context['lokasi_detail'] ?? '')),
            'user_id' => $userId,
            'variant' => $variant,
            'exclude_texts' => $excludeTexts,
        ];
    }

    /**
     * Call local Ollama /api/generate and parse 4 JSON suggestions.
     *
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null,
     *     variant: int,
     *     exclude_texts: list<string>
     * }  $context
     * @return array<int, array{title: string, summary: string, text: string}>|null
     */
    private function requestOllama(array $context, int $targetCount): ?array
    {
        $baseUrl = rtrim((string) config('ai.ollama.url', 'http://127.0.0.1:11434'), '/');
        $model = (string) config('ai.ollama.model', 'qwen2.5:3b');
        $timeout = max(1.0, (float) config('ai.ollama.timeout', 4.0));
        $connectTimeout = max(0.5, (float) config('ai.ollama.connect_timeout', 1.5));
        $temperature = (float) config('ai.ollama.temperature', 0.4);

        $variant = $context['variant'];
        $excludeTexts = $context['exclude_texts'];
        $isRefresh = $variant > 0 || $excludeTexts !== [];

        $options = [
            'temperature' => $isRefresh ? min(0.85, $temperature + 0.15) : $temperature,
        ];

        if ($isRefresh) {
            $options['seed'] = $variant + 101;
        }

        try {
            $response = Http::connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->acceptJson()
                ->post("{$baseUrl}/api/generate", [
                    'model' => $model,
                    'prompt' => $this->buildOllamaPrompt($context, $targetCount),
                    'format' => 'json',
                    'stream' => false,
                    'options' => $options,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $rawBody = $response->json('response');
            if (! is_string($rawBody) || trim($rawBody) === '') {
                return null;
            }

            $parsed = $this->parseOllamaPayload($rawBody, $targetCount);
            if ($parsed === null) {
                return null;
            }

            if ($excludeTexts !== []) {
                $excludedLookup = $this->buildExcludedLookup($excludeTexts);
                $filtered = array_values(array_filter(
                    $parsed,
                    fn (array $item): bool => ! isset($excludedLookup[mb_strtolower($this->cleanMultilineDescription($item['text']))])
                ));

                return $filtered !== [] ? $filtered : null;
            }

            return $parsed;
        } catch (Throwable $e) {
            Log::debug('AiDescriptionService: Ollama unavailable, falling back to local recommender.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null,
     *     variant: int,
     *     exclude_texts: list<string>
     * }  $context
     */
    private function buildOllamaPrompt(array $context, int $targetCount): string
    {
        $lokasi = $this->formatLocationPhrase($context);
        $jenisPekerjaanText = $context['jenis_pekerjaan'] !== []
            ? implode(', ', $context['jenis_pekerjaan'])
            : '-';
        $jenisRhk = $context['jenis_rhk'] !== '' ? $context['jenis_rhk'] : '-';
        $nama = $context['nama_pekerjaan'] !== '' ? $context['nama_pekerjaan'] : 'Dukungan Operasional TIK';

        $refreshSection = '';
        if ($context['variant'] > 0 || $context['exclude_texts'] !== []) {
            $variationNumber = $context['variant'] + 1;
            $refreshSection = "\n\nInstruksi Variasi (Refresh ke-{$variationNumber}):\n"
                . '- Buat sudut pandang, diksi, dan susunan kalimat operasional yang SEGAR serta BERBEDA dari variasi sebelumnya (misalnya: koordinasi & serah terima, audit & preventif, pendampingan pengguna & uji fungsi, dokumentasi teknis & evaluasi).';

            if ($context['exclude_texts'] !== []) {
                $excludedItems = array_slice($context['exclude_texts'], -12);
                $formattedExcluded = [];
                foreach ($excludedItems as $idx => $excludedText) {
                    $singleLine = str_replace("\n", ' / ', $excludedText);
                    $formattedExcluded[] = ($idx + 1) . '. ' . mb_substr($singleLine, 0, 260);
                }

                $refreshSection .= "\n- HINDARI dan JANGAN mengulang atau menyalin uraian berikut yang sudah ditampilkan sebelumnya:\n"
                    . implode("\n", $formattedExcluded);
            }
        }

        return <<<PROMPT
Kamu adalah asisten operasional tim IT Opstik. Buat tepat {$targetCount} pilihan uraian pekerjaan yang BERBEDA, profesional, siap pakai dalam bahasa Indonesia berdasarkan data kegiatan berikut:
- Nama Pekerjaan: {$nama}
- Jenis RHK: {$jenisRhk}
- Jenis Pekerjaan: {$jenisPekerjaanText}
- Lokasi: {$lokasi}

Aturan output:
1. Jawab HANYA dalam format JSON valid: {"suggestions":[{"title":"...","summary":"...","text":"..."}]}
2. Harus ada tepat {$targetCount} item di dalam array "suggestions" dengan sudut pandang berbeda (misalnya: operasional lengkap, teknis konfigurasi, monitoring & mitigasi, checklist ringkas, koordinasi & serah terima, audit & preventif).
3. "title" singkat (3-6 kata). "summary" 1 kalimat singkat menjelaskan fokus uraian.
4. "text" berisi 4-5 baris kalimat kerja operasional bahasa Indonesia yang dipisahkan newline (\n), TANPA awalan tanda strip (-), bullet, atau penomoran angka.{$refreshSection}
PROMPT;
    }

    /**
     * @return array<int, array{title: string, summary: string, text: string}>|null
     */
    private function parseOllamaPayload(string $rawPayload, int $targetCount): ?array
    {
        $cleaned = trim($rawPayload);
        $cleaned = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $cleaned) ?? $cleaned;

        $decoded = json_decode($cleaned, true);
        if (! is_array($decoded)) {
            return null;
        }

        $items = $decoded['suggestions'] ?? (array_is_list($decoded) ? $decoded : []);
        if (! is_array($items)) {
            return null;
        }

        $results = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $text = $this->cleanMultilineDescription((string) ($item['text'] ?? ''));
            $title = trim((string) ($item['title'] ?? ''));
            $summary = trim((string) ($item['summary'] ?? ''));

            if ($text === '') {
                continue;
            }

            $results[] = [
                'title' => $title !== '' ? $title : 'Rekomendasi Uraian Pekerjaan',
                'summary' => $summary !== '' ? $summary : 'Uraian pekerjaan operasional berbasis AI lokal.',
                'text' => $text,
            ];
        }

        if ($results === []) {
            return null;
        }

        return array_slice($results, 0, $targetCount);
    }

    /**
     * Build distinct recommendations using the PHP Local Semantic Recommender + Historical Matcher,
     * excluding previously shown texts and deterministically rotating by variant.
     *
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null,
     *     variant: int,
     *     exclude_texts: list<string>
     * }  $context
     * @return array<int, array{title: string, summary: string, text: string}>
     */
    private function buildLocalSuggestions(array $context, int $targetCount): array
    {
        $tokens = $this->tokenize($this->combinedSearchText($context));
        $domainScores = $this->scoreDomains($tokens, $context);
        arsort($domainScores);

        $rankedDomains = array_keys($domainScores);
        $primaryDomain = $rankedDomains[0] ?? 'supporting';
        $secondaryDomain = ($domainScores[$rankedDomains[1] ?? ''] ?? 0) > 0
            ? $rankedDomains[1]
            : $primaryDomain;

        $subject = $this->buildSubjectLabel($context);
        $location = $this->formatLocationPhrase($context);

        $candidates = [
            $this->buildOperationalSuggestion($primaryDomain, $subject, $location, $context),
            $this->buildTechnicalSuggestion($primaryDomain, $secondaryDomain, $subject, $location),
            $this->buildMonitoringSuggestion($primaryDomain, $subject, $location),
        ];

        $historicalMatch = $this->findBestHistoricalMatch($tokens, $context);
        if ($historicalMatch !== null) {
            $candidates[] = $historicalMatch;
        }

        $candidates[] = $this->buildChecklistSuggestion($primaryDomain, $subject, $location, $context);
        $candidates[] = $this->buildCoordinationHandoverSuggestion($primaryDomain, $subject, $location);
        $candidates[] = $this->buildAuditPreventiveSuggestion($primaryDomain, $subject, $location);
        $candidates[] = $this->buildUserAssistanceSuggestion($primaryDomain, $subject, $location);

        if ($secondaryDomain !== $primaryDomain) {
            $candidates[] = $this->buildSecondaryDomainSuggestion($secondaryDomain, $subject, $location);
        }

        $candidates[] = $this->buildDocumentationEvaluationSuggestion($primaryDomain, $subject, $location, $context);

        $pool = $this->mergeUniqueSuggestions([], $candidates, count($candidates));
        if ($pool === []) {
            return [];
        }

        $excludedLookup = $this->buildExcludedLookup($context['exclude_texts']);
        $remaining = [];
        $excludedPool = [];

        foreach ($pool as $candidate) {
            $textKey = mb_strtolower($this->cleanMultilineDescription($candidate['text']));
            if (isset($excludedLookup[$textKey])) {
                $excludedPool[] = $candidate;
            } else {
                $remaining[] = $candidate;
            }
        }

        $variant = $context['variant'];

        if ($remaining !== []) {
            if ($variant > 0) {
                $offset = $excludedLookup === []
                    ? $this->computeRotationOffset($variant, $targetCount, count($remaining))
                    : (count($remaining) > $targetCount ? ($variant - 1) % count($remaining) : 0);
                $remaining = $this->rotateList($remaining, $offset);
            }

            if (count($remaining) >= $targetCount) {
                return array_slice($remaining, 0, $targetCount);
            }
        }

        if ($excludedPool !== []) {
            $fallbackOffset = $this->computeRotationOffset($variant, $targetCount, count($excludedPool));
            $rotatedExcluded = $this->rotateList($excludedPool, $fallbackOffset);

            return $this->mergeUniqueSuggestions($remaining, $rotatedExcluded, $targetCount);
        }

        return array_slice($remaining, 0, $targetCount);
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     */
    private function combinedSearchText(array $context): string
    {
        return trim(implode(' ', array_filter([
            $context['nama_pekerjaan'],
            $context['jenis_rhk'],
            implode(' ', $context['jenis_pekerjaan']),
            $context['lokasi'],
            $context['lokasi_detail'],
        ])));
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $text): array
    {
        $lower = mb_strtolower($text);
        $cleaned = preg_replace('/[^\p{L}\p{N}\-]+/u', ' ', $lower) ?? $lower;
        $parts = preg_split('/\s+/u', trim($cleaned)) ?: [];

        $tokens = [];
        foreach ($parts as $part) {
            if ($part === '' || mb_strlen($part) < 2 || in_array($part, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[] = $part;
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @param  list<string>  $tokens
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     * @return array<string, int>
     */
    private function scoreDomains(array $tokens, array $context): array
    {
        $scores = array_fill_keys(array_keys(self::DOMAINS), 0);
        $joinedLower = mb_strtolower($this->combinedSearchText($context));

        foreach (self::DOMAINS as $domain => $definition) {
            foreach ($definition['keywords'] as $keyword) {
                if (in_array($keyword, $tokens, true)) {
                    $scores[$domain] += 3;
                } elseif (str_contains($joinedLower, $keyword)) {
                    $scores[$domain] += 2;
                }
            }
        }

        $rhkLower = mb_strtolower($context['jenis_rhk']);
        if (str_contains($rhkLower, 'troubleshooting')) {
            $scores['troubleshooting'] += 5;
        } elseif (str_contains($rhkLower, 'relayout')) {
            $scores['network_relayout'] += 5;
        } elseif (str_contains($rhkLower, 'supporting')) {
            $scores['supporting'] += 2;
        }

        foreach ($context['jenis_pekerjaan'] as $jp) {
            $jpLower = mb_strtolower($jp);
            if (str_contains($jpLower, 'zoom')) {
                $scores['zoom'] += 5;
            }
            if (str_contains($jpLower, 'youtube')) {
                $scores['youtube'] += 5;
            }
            if (str_contains($jpLower, 'hybrid')) {
                $scores['hybrid'] += 5;
            }
            if (str_contains($jpLower, 'pasang jaringan') || str_contains($jpLower, 'supporting jaringan')) {
                $scores['network_install'] += 5;
            }
            if (str_contains($jpLower, 'relayout')) {
                $scores['network_relayout'] += 5;
            }
            if (str_contains($jpLower, 'troubleshooting')) {
                $scores['troubleshooting'] += 5;
            }
        }

        return $scores;
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     * @return array{title: string, summary: string, text: string}
     */
    private function buildOperationalSuggestion(string $domain, string $subject, string $location, array $context): array
    {
        $lines = match ($domain) {
            'zoom' => [
                "Melakukan koordinasi kebutuhan ruang rapat daring dan penjadwalan sesi {$subject} di {$location}",
                'Menyiapkan akun host/co-host Zoom, pengaturan waiting room, keamanan tautan, dan hak akses peserta',
                'Menguji kualitas audio, kamera, share screen, serta koneksi internet sebelum kegiatan dimulai',
                'Mendampingi jalannya sesi Zoom (manajemen mute/unmute, spotlight narasumber, dan breakout room bila diperlukan)',
                'Menyimpan rekaman kegiatan, daftar hadir peserta, serta melakukan penutupan sesi setelah acara selesai',
            ],
            'youtube' => [
                "Menyiapkan kanal YouTube dan konfigurasi stream key untuk siaran langsung {$subject} di {$location}",
                'Mengatur scene OBS/encoder, overlay materi, bitrate audio-video, dan sinkronisasi sumber kamera',
                'Melakukan uji coba siaran privat (private test stream) untuk memastikan kestabilan unggahan dan kejernihan suara',
                'Memantau jalannya live streaming secara real-time termasuk moderasi live chat dan perpindahan tampilan',
                'Memverifikasi arsip video hasil siaran tersimpan dengan baik dan melakukan dokumentasi kegiatan',
            ],
            'hybrid' => [
                "Melakukan survei lokasi dan persiapan perangkat audio visual untuk kegiatan {$subject} di {$location}",
                'Menghubungkan perangkat audio mixer, mikrofon nirkabel, kamera, proyektor/TV, dan laptop operator',
                'Mengintegrasikan ruang rapat fisik dengan platform konferensi daring agar audio dua arah berjalan jernih tanpa feedback',
                'Melakukan gladi bersih dan uji coba tampilan presentasi serta pencahayaan sebelum peserta hadir',
                'Standby selama acara berlangsung dan merapikan kembali seluruh perangkat TIK setelah kegiatan berakhir',
            ],
            'network_install' => [
                "Melakukan peninjauan titik penempatan perangkat dan jalur kabel jaringan untuk {$subject} di {$location}",
                'Menarik kabel UTP/LAN, melakukan crimping konektor RJ45, dan memasang patch cord sesuai kebutuhan titik akses',
                'Menghubungkan dan mengonfigurasi perangkat switch/router/Access Point agar terintegrasi dengan jaringan lokal',
                'Melakukan pengujian konektivitas, uji kecepatan (speed test), dan pelabelan kabel pada setiap port aktif',
                'Memastikan seluruh perangkat pengguna terhubung stabil dan mendokumentasikan hasil pemasangan jaringan',
            ],
            'network_relayout' => [
                "Melakukan asesmen kondisi infrastruktur jaringan eksisting dan pemetaan kebutuhan pada {$subject} di {$location}",
                'Menginventarisasi perangkat aktif, jalur kabel, posisi Access Point, serta identifikasi area blank spot atau bottleneck',
                'Menyusun rencana penataan ulang (relayout) rack server, switch, dan distribusi kabel agar lebih rapi dan terstruktur',
                'Melaksanakan penataan ulang koneksi, pelabelan ulang port jaringan, serta optimalisasi konfigurasi perangkat',
                'Melakukan pengujian performa jaringan pasca-relayout dan menyusun ringkasan rekomendasi tindak lanjut',
            ],
            'troubleshooting' => [
                "Menerima laporan kendala dan melakukan identifikasi awal gangguan {$subject} di {$location}",
                'Melakukan pemeriksaan fisik perangkat TIK, kabel koneksi, adaptor daya, dan indikator status jaringan',
                'Melakukan diagnosis teknis meliputi pengecekan IP address, DHCP/DNS, uji ping, serta konfigurasi perangkat lunak',
                'Menjalankan langkah perbaikan, penggantian komponen/kabel bermasalah, atau penyesuaian konfigurasi sistem',
                'Menguji ulang fungsi perangkat bersama pengguna untuk memastikan kendala teratasi dan layanan kembali normal',
            ],
            default => [
                "Melakukan persiapan teknis dan koordinasi kebutuhan operasional {$subject} di {$location}",
                'Memeriksa kesiapan perangkat keras, perangkat lunak, serta kestabilan koneksi jaringan di area kegiatan',
                'Melaksanakan instalasi, penyesuaian konfigurasi, dan uji coba fungsi perangkat sebelum digunakan',
                'Memberikan pendampingan teknis dan respons cepat apabila ditemukan kendala selama pelaksanaan berlangsung',
                'Merapikan perangkat setelah kegiatan selesai serta mencatat hasil pekerjaan sebagai dokumentasi tim',
            ],
        };

        $rhkNote = $context['jenis_rhk'] !== '' ? " sesuai kategori {$context['jenis_rhk']}" : '';

        return [
            'title' => 'Operasional Lengkap (End-to-End)',
            'summary' => "Alur kerja menyeluruh dari persiapan hingga penutupan untuk {$subject}{$rhkNote}.",
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @return array{title: string, summary: string, text: string}
     */
    private function buildTechnicalSuggestion(string $primaryDomain, string $secondaryDomain, string $subject, string $location): array
    {
        $domainLines = match ($primaryDomain) {
            'zoom' => [
                "Mengonfigurasi parameter teknis ruang Zoom untuk {$subject} (audio original sound, HD video, dan izin rekaman lokal/cloud)",
                'Menyiapkan perangkat cadangan (laptop backup dan koneksi tethering/LAN) untuk menjaga kontinuitas host',
                'Mengelola pembagian peran co-host bagi operator materi dan moderator agar alur acara terkoordinasi',
                'Menguji audio input dari mixer/mic ke Zoom serta memastikan tidak ada gema (echo) atau delay suara',
            ],
            'youtube' => [
                "Menyelaraskan konfigurasi encoder OBS/hardware streaming untuk {$subject} (resolusi 1080p/720p, 30fps, keyframe 2 detik)",
                'Menguji kestabilan bandwidth upload jaringan lokal di lokasi agar tidak terjadi frame drop selama siaran',
                'Mengatur routing audio master dari mixer ke capture card dan memeriksa level gain agar tidak clipping',
                'Menyiapkan fallback scene/slate siaran sebagai pengaman apabila terjadi jeda materi atau pergantian narasumber',
            ],
            'hybrid' => [
                "Merancang skema routing audio-visual untuk {$subject} di {$location} antara sistem suara ruangan dan rapat daring",
                'Mengatur koneksi HDMI splitter/switcher ke layar proyektor, monitor panggung, dan perangkat capture video',
                'Melakukan kalibrasi gain mikrofon, echo cancellation, dan level output speaker ruangan',
                'Memastikan laptop paparan dan kamera utama berjalan sinkron tanpa gangguan sinyal tampilan',
            ],
            'network_install' => [
                "Mengukur kebutuhan panjang kabel dan menentukan jalur instalasi aman untuk {$subject} di {$location}",
                'Melakukan terminasi RJ45/keystone jack sesuai standar urutan T568B dan memverifikasi dengan LAN tester',
                'Mengonfigurasi VLAN/SSID, alamat IP, serta penempatan Access Point untuk cakupan sinyal optimal',
                'Melakukan verifikasi throughput dan latensi pada titik jaringan baru sebelum diserahkan kepada pengguna',
            ],
            'network_relayout' => [
                "Melakukan audit fisik port switch, patch panel, dan jalur distribusi kabel pada {$subject} di {$location}",
                'Mengukur kekuatan sinyal WiFi (RSSI/SNR) dan interferensi kanal pada area kerja untuk penentuan posisi AP ideal',
                'Merapikan manajemen kabel (cable management) di dalam rack serta mengganti patch cord yang sudah usang',
                'Memperbarui peta topologi/pelabelan port jaringan dan memverifikasi tidak ada loop atau penurunan link speed',
            ],
            'troubleshooting' => [
                "Melakukan isolasi masalah (layer fisik hingga aplikasi) pada gangguan {$subject} di {$location}",
                'Memeriksa log/status perangkat jaringan (port switch, gateway, DNS, DHCP lease) atau kesehatan sistem perangkat TIK',
                'Melakukan reset konfigurasi, pembaruan driver/firmware, atau penggantian kabel/konektor yang terdeteksi bermasalah',
                'Melakukan stress test singkat setelah perbaikan untuk memastikan performa kembali stabil dan siap pakai',
            ],
            default => [
                "Melakukan pengecekan spesifikasi dan kompatibilitas perangkat TIK yang digunakan pada {$subject} di {$location}",
                'Menyiapkan koneksi jaringan utama maupun cadangan guna menjamin kelancaran operasional',
                'Mengoptimalkan pengaturan sistem, tampilan, serta audio/jaringan sesuai standar layanan Opstik',
                'Memverifikasi seluruh perangkat berjalan normal melalui uji fungsi sebelum kegiatan dimulai',
            ],
        };

        if ($secondaryDomain !== $primaryDomain) {
            $secondaryLabel = self::DOMAINS[$secondaryDomain]['label'] ?? 'pendukung teknis';
            $domainLines[] = "Menyelaraskan integrasi {$secondaryLabel} agar seluruh alur teknis {$subject} berjalan tanpa hambatan";
        } else {
            $domainLines[] = "Mencatat konfigurasi teknis dan status akhir perangkat di {$location} sebagai bahan evaluasi berkala";
        }

        return [
            'title' => 'Fokus Teknis & Konfigurasi',
            'summary' => 'Menekankan detail pengaturan perangkat, pengujian sinyal/koneksi, dan standar teknis.',
            'text' => implode("\n", $domainLines),
        ];
    }

    /**
     * @return array{title: string, summary: string, text: string}
     */
    private function buildMonitoringSuggestion(string $primaryDomain, string $subject, string $location): array
    {
        $specificAction = match ($primaryDomain) {
            'zoom', 'youtube', 'hybrid' => 'Memantau kualitas audio, tampilan video, serta kestabilan koneksi internet secara berkala selama acara berlangsung',
            'network_install', 'network_relayout' => 'Memantau kestabilan trafik, status link port, dan kekuatan sinyal WiFi pasca instalasi/penataan jaringan',
            'troubleshooting' => 'Melakukan pemantauan pasca perbaikan untuk memastikan gangguan serupa tidak muncul kembali',
            default => 'Melakukan pendampingan standby di lokasi untuk mengantisipasi kendala mendadak pada perangkat TIK',
        };

        $lines = [
            "Melakukan pengecekan kesiapan awal dan daftar perangkat cadangan sebelum {$subject} di {$location} dimulai",
            $specificAction,
            'Menangani kendala teknis secara cepat (failover koneksi/perangkat cadangan) tanpa mengganggu jalannya aktivitas pengguna',
            'Berkoordinasi dengan PIC kegiatan terkait kebutuhan penyesuaian teknis di lapangan',
            'Menyelesaikan pemeriksaan akhir perangkat dan menyimpan dokumentasi foto bukti pelaksanaan kegiatan',
        ];

        return [
            'title' => 'Standby, Monitoring & Mitigasi',
            'summary' => 'Berfokus pada kesiapsiagaan teknis, pemantauan stabilitas, dan penanganan cepat kendala.',
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     * @return array{title: string, summary: string, text: string}
     */
    private function buildChecklistSuggestion(string $domain, string $subject, string $location, array $context): array
    {
        $domainLabel = self::DOMAINS[$domain]['label'] ?? 'Operasional TIK';
        $rhkText = $context['jenis_rhk'] !== '' ? $context['jenis_rhk'] : 'dukungan layanan TIK';

        $lines = [
            "Koordinasi awal dengan PIC terkait jadwal, ruang, dan kebutuhan {$subject} di {$location}",
            "Persiapan dan pengecekan perangkat untuk cakupan {$domainLabel}",
            "Eksekusi pekerjaan {$rhkText} sesuai standar operasional tim Opstik",
            'Pengujian akhir bersama pengguna untuk memastikan seluruh layanan berfungsi dengan baik',
            'Dokumentasi foto kegiatan dan pelaporan hasil pekerjaan',
        ];

        return [
            'title' => 'Ringkas & Terstruktur',
            'summary' => 'Format poin ringkas namun mencakup seluruh tahapan penting untuk laporan.',
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @return array{title: string, summary: string, text: string}
     */
    private function buildCoordinationHandoverSuggestion(string $domain, string $subject, string $location): array
    {
        $lines = match ($domain) {
            'zoom' => [
                "Berkoordinasi dengan panitia atau PIC terkait rundown, daftar narasumber, dan pembagian peran host/co-host {$subject} di {$location}",
                'Mengirimkan tautan rapat, passcode, serta panduan teknis singkat kepada penyelenggara sebelum sesi dimulai',
                'Menyepakati mekanisme tata tertib peserta, pengaturan waiting room, dan alur tanya jawab selama rapat daring',
                'Mengonfirmasi kelancaran rekaman cloud/lokal serta ekspor daftar hadir kepada panitia setelah acara selesai',
                "Melakukan serah terima berkas rekaman dan catatan teknis sesi {$subject} kepada PIC kegiatan",
            ],
            'youtube' => [
                "Berkoordinasi dengan tim publikasi dan penyelenggara mengenai jadwal tayang, judul siaran, serta materi visual {$subject} di {$location}",
                'Menyelaraskan posisi kamera, mikrofon panggung, dan feed presentasi bersama operator acara sebelum siaran dibuka',
                'Mengonfirmasi tautan publikasi YouTube kepada panitia untuk disebarluaskan kepada peserta daring',
                'Memastikan transisi penutupan siaran berjalan rapi dan tidak memotong bagian akhir acara',
                'Menyerahkan tautan arsip video siaran serta laporan status streaming kepada penanggung jawab kegiatan',
            ],
            'hybrid' => [
                "Berkoordinasi dengan penanggung jawab ruangan dan panitia acara terkait tata letak perangkat AV untuk {$subject} di {$location}",
                'Menyamakan cue acara bersama MC, moderator, dan operator paparan guna kelancaran transisi daring-luring',
                'Memastikan ketersediaan sumber listrik, jalur kabel aman, serta perangkat cadangan di ruang kegiatan',
                'Melakukan konfirmasi akhir kesiapan ruang bersama PIC sebelum peserta dan pimpinan memasuki ruangan',
                'Melakukan serah terima kembali inventaris perangkat audio visual dan memastikan ruangan dalam kondisi rapi',
            ],
            'network_install' => [
                "Berkoordinasi dengan pemilik ruang atau unit kerja terkait titik penempatan port jaringan dan perangkat untuk {$subject} di {$location}",
                'Menentukan jalur tarikan kabel yang aman, rapi, dan tidak mengganggu aktivitas operasional ruangan',
                'Melaksanakan instalasi perangkat jaringan dan memastikan setiap titik aktif telah diberi label identitas',
                'Menguji konektivitas perangkat kerja bersama pengguna di ruangan hingga akses internet/intranet berjalan normal',
                'Melakukan serah terima hasil instalasi beserta informasi port aktif dan SSID kepada PIC ruangan',
            ],
            'network_relayout' => [
                "Berkoordinasi dengan pengelola ruangan dan tim infrastruktur mengenai jadwal penataan ulang jaringan pada {$subject} di {$location}",
                'Menyampaikan estimasi dampak downtime sementara serta menyiapkan jalur koneksi alternatif selama proses relayout',
                'Melaksanakan penataan ulang rack, patch panel, dan posisi Access Point sesuai kesepakatan teknis',
                'Memverifikasi seluruh unit pengguna kembali terhubung ke jaringan setelah proses cutover selesai',
                'Menyerahkan pembaruan denah titik jaringan dan label port kepada penanggung jawab infrastruktur',
            ],
            'troubleshooting' => [
                "Berkoordinasi dengan pengguna pelapor untuk mengumpulkan kronologi dan gejala awal kendala {$subject} di {$location}",
                'Menginformasikan estimasi waktu pemeriksaan serta opsi perangkat/koneksi sementara apabila dibutuhkan segera',
                'Menjalankan langkah perbaikan teknis pada perangkat atau jalur jaringan yang terdampak',
                'Mengonfirmasi langsung kepada pengguna bahwa fungsi perangkat dan akses jaringan telah pulih sepenuhnya',
                'Melakukan serah terima perangkat yang telah diperbaiki beserta saran pencegahan kendala berulang',
            ],
            default => [
                "Berkoordinasi dengan PIC unit kerja terkait kebutuhan teknis, jadwal, dan lokasi pelaksanaan {$subject} di {$location}",
                'Menyusun pembagian tugas teknis tim Opstik agar seluruh perangkat pendukung siap sebelum waktu mulai',
                'Menjalankan dukungan operasional di lapangan dan menjaga komunikasi aktif dengan panitia selama kegiatan',
                'Melakukan pengecekan ulang kelengkapan perangkat serta hasil kerja bersama pihak terkait setelah acara selesai',
                'Menyelesaikan serah terima layanan dan mencatat tindak lanjut apabila terdapat kebutuhan lanjutan',
            ],
        };

        return [
            'title' => 'Koordinasi & Serah Terima',
            'summary' => "Menekankan komunikasi pra-kegiatan dengan PIC, kesiapan lintas pihak, dan serah terima hasil untuk {$subject}.",
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @return array{title: string, summary: string, text: string}
     */
    private function buildAuditPreventiveSuggestion(string $domain, string $subject, string $location): array
    {
        $lines = match ($domain) {
            'zoom' => [
                "Melakukan pemeriksaan lisensi akun Zoom, kapasitas peserta, dan pembaruan aplikasi pada perangkat operator {$subject} di {$location}",
                'Memverifikasi pengaturan keamanan ruang rapat (waiting room, passcode, pembatasan share screen, dan rename peserta)',
                'Menguji cadangan koneksi internet (LAN utama dan tethering/WiFi cadangan) untuk mencegah putusnya host',
                'Memeriksa tingkat baterai perangkat nirkabel, kabel daya laptop, dan kebersihan audio input sebelum sesi dibuka',
                'Mencatat temuan preventif dan memastikan profil konfigurasi aman digunakan untuk agenda berikutnya',
            ],
            'youtube' => [
                "Memeriksa status kesehatan kanal YouTube, stream key, dan pembaruan perangkat lunak OBS/encoder untuk {$subject} di {$location}",
                'Melakukan uji stabilitas upload jaringan dan kapasitas penyimpanan lokal untuk rekaman cadangan (backup recording)',
                'Mengecek kondisi kabel HDMI/SDI, capture card, serta sumber daya listrik agar bebas dari gangguan koneksi longgar',
                'Memverifikasi kesesuaian resolusi, bitrate, dan sinkronisasi audio-video guna mencegah drop frame atau audio delay',
                'Menyusun catatan preventif terkait performa jaringan dan perangkat pasca siaran langsung',
            ],
            'hybrid' => [
                "Melakukan inspeksi preventif seluruh perangkat audio visual (mixer, mic, kamera, proyektor, kabel HDMI) untuk {$subject} di {$location}",
                'Memeriksa kondisi baterai mikrofon nirkabel, frekuensi sinyal agar bebas interferensi, dan kesiapan unit cadangan',
                'Menguji kestabilan jalur listrik dan UPS pada perangkat utama audio-visual sebelum acara dimulai',
                'Mengevaluasi potensi feedback suara atau pantulan cahaya layar dan melakukan penyesuaian posisi sejak awal',
                'Mencatat kondisi kesehatan perangkat AV setelah acara untuk jadwal pemeliharaan berkala',
            ],
            'network_install' => [
                "Memeriksa kualitas material kabel UTP, konektor RJ45, dan kelayakan perangkat aktif sebelum pemasangan {$subject} di {$location}",
                'Memastikan jalur kabel terlindungi oleh ducting/conduit sehingga aman dari tekukan tajam maupun beban fisik',
                'Melakukan pengetesan seluruh pin kabel dengan LAN tester serta verifikasi link speed 100/1000 Mbps pada port switch',
                'Memeriksa potensi interferensi kanal WiFi dan kepadatan klien di sekitar titik pemasangan Access Point',
                'Mendokumentasikan hasil uji kelayakan instalasi sebagai standar pemeliharaan jaringan gedung',
            ],
            'network_relayout' => [
                "Melakukan audit kondisi eksisting rack jaringan, suhu perangkat, kerapihan kabel, dan okupansi port pada {$subject} di {$location}",
                'Mengidentifikasi kabel usang, konektor longgar, serta titik Access Point dengan cakupan sinyal lemah (dead zone)',
                'Melakukan pembersihan debu perangkat aktif, perapihan alur patch cord, dan eliminasi jalur kabel yang berpotensi loop',
                'Memverifikasi redundansi uplink, kestabilan catu daya UPS, serta kejelasan label pada setiap port dan perangkat',
                'Menyusun laporan hasil audit dan daftar rekomendasi penguatan infrastruktur jaringan ke depan',
            ],
            'troubleshooting' => [
                "Melakukan pemeriksaan akar masalah (root cause) secara menyeluruh pada insiden {$subject} di {$location}",
                'Mengecek komponen pendukung sekitar (kabel, stop kontak, port switch, update sistem, serta log error perangkat)',
                'Melakukan pembersihan file sementara, pembaruan driver/firmware, atau pengamanan koneksi untuk mencegah error berulang',
                'Menguji performa perangkat di bawah beban kerja normal guna memastikan tidak ada gejala laten tersisa',
                'Mencatat penyebab gangguan dan langkah preventif agar kejadian serupa dapat diantisipasi oleh tim',
            ],
            default => [
                "Melakukan pemeriksaan preventif kondisi fisik dan kesiapan sistem perangkat TIK pada {$subject} di {$location}",
                'Memverifikasi keamanan sambungan listrik, kerapihan kabel, serta ketersediaan perangkat cadangan di lokasi',
                'Memastikan sistem operasi, aplikasi kerja, dan koneksi jaringan bebas dari kendala sebelum digunakan',
                'Mengidentifikasi potensi hambatan teknis di lapangan dan menerapkan mitigasi lebih awal',
                'Mencatat status kelayakan perangkat sebagai bahan monitoring pemeliharaan rutin Opstik',
            ],
        };

        return [
            'title' => 'Audit & Preventif',
            'summary' => 'Berfokus pada pemeriksaan menyeluruh, pencegahan potensi gangguan, dan ketertiban standar TIK.',
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @return array{title: string, summary: string, text: string}
     */
    private function buildUserAssistanceSuggestion(string $domain, string $subject, string $location): array
    {
        $lines = match ($domain) {
            'zoom' => [
                "Memberikan pendampingan teknis langsung kepada host, moderator, dan narasumber pada {$subject} di {$location}",
                'Membantu uji coba share screen materi presentasi, pemutaran video ber-audio, dan penyesuaian tampilan kamera narasumber',
                'Mengedukasi singkat mekanisme mute/unmute, pengangkatan tangan (raise hand), dan perpindahan breakout room',
                'Menguji fungsi audio-visual dua arah bersama peserta uji coba sebelum ruang Zoom dibuka untuk umum',
                'Tetap siaga mendampingi pengguna hingga seluruh sesi diskusi dan penutupan berjalan lancar',
            ],
            'youtube' => [
                "Mendampingi operator konten dan narasumber selama persiapan hingga pelaksanaan siaran {$subject} di {$location}",
                'Melakukan uji fungsi tampilan bumper, lower third, serta perpindahan kamera dan slide bersama tim acara',
                'Membantu pemantauan kualitas tayangan dari sisi penonton (latency, kejelasan teks paparan, dan volume suara)',
                'Memastikan admin kanal memahami alur kontrol siaran serta penanganan jeda tayangan bila diperlukan',
                'Mengonfirmasi tayangan ulang (replay) dapat diakses dengan baik oleh pengguna setelah siaran berakhir',
            ],
            'hybrid' => [
                "Mendampingi narasumber luring maupun daring dalam uji fungsi mikrofon, layar paparan, dan kamera pada {$subject} di {$location}",
                'Membantu penyesuaian posisi podium, monitor comfort, dan jarak mikrofon agar nyaman digunakan pembicara',
                'Melakukan simulasi interaksi tanya jawab antara peserta di ruangan dan peserta online sebelum acara dimulai',
                'Menyediakan bantuan cepat di meja operator untuk pergantian materi paparan atau penyesuaian volume ruangan',
                'Memastikan seluruh pengguna merasa terbantu dan perangkat ditutup kembali sesuai prosedur',
            ],
            'network_install' => [
                "Mendampingi pengguna di {$location} dalam menghubungkan perangkat kerja ke jaringan baru hasil {$subject}",
                'Melakukan uji fungsi akses internet, aplikasi internal instansi, serta printer/perangkat berbagi jaringan',
                'Membantu penyesuaian konfigurasi IP/WiFi pada laptop atau PC pengguna agar langsung siap dipakai bekerja',
                'Memberikan informasi singkat terkait nama SSID, kredensial akses, dan titik port aktif di ruangan',
                'Memastikan pengguna dapat mengakses seluruh layanan jaringan dengan kecepatan dan kestabilan yang memadai',
            ],
            'network_relayout' => [
                "Mendampingi unit kerja terdampak selama proses pengujian koneksi pasca penataan ulang {$subject} di {$location}",
                'Melakukan uji fungsi bersama pengguna untuk memastikan akses internet, telepon IP, atau aplikasi kantor berjalan normal',
                'Mengukur ulang kualitas sinyal WiFi di meja kerja pengguna dan melakukan penyesuaian kecil bila diperlukan',
                'Menjelaskan tata letak port jaringan terbaru kepada PIC ruangan agar mudah dikenali saat penggunaan harian',
                'Mengonfirmasi kepuasan dan kelancaran operasional jaringan pengguna setelah relayout rampung',
            ],
            'troubleshooting' => [
                "Mendampingi pengguna saat proses verifikasi gangguan {$subject} di {$location} untuk memahami alur kerja yang terdampak",
                'Menjelaskan penyebab kendala secara sederhana serta langkah perbaikan yang dilakukan oleh tim Opstik',
                'Melakukan uji fungsi langsung bersama pengguna pada aplikasi, perangkat keras, atau koneksi yang sempat bermasalah',
                'Memberikan panduan singkat penggunaan dan perawatan perangkat agar terhindar dari kendala serupa',
                'Memastikan pengguna kembali dapat bekerja normal tanpa hambatan sebelum pekerjaan ditutup',
            ],
            default => [
                "Memberikan pendampingan langsung kepada pengguna terkait pengoperasian perangkat pada {$subject} di {$location}",
                'Melakukan uji fungsi bersama terhadap seluruh fitur utama yang dibutuhkan dalam kegiatan',
                'Membantu penyesuaian tampilan, audio, maupun akses jaringan sesuai preferensi dan kenyamanan pengguna',
                'Merespons pertanyaan maupun kendala teknis di tempat secara cepat dan komunikatif',
                'Memastikan seluruh layanan siap digunakan dan mendapat konfirmasi kelancaran dari pengguna',
            ],
        };

        return [
            'title' => 'Pendampingan Pengguna & Uji Fungsi',
            'summary' => 'Menitikberatkan pada asistensi langsung pengguna/narasumber serta uji fungsi bersama di lapangan.',
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @return array{title: string, summary: string, text: string}
     */
    private function buildSecondaryDomainSuggestion(string $secondaryDomain, string $subject, string $location): array
    {
        $secondaryLabel = self::DOMAINS[$secondaryDomain]['label'] ?? 'Pendukung Layanan TIK';

        $lines = match ($secondaryDomain) {
            'zoom' => [
                "Menyiapkan dukungan ruang rapat Zoom terintegrasi sebagai bagian dari rangkaian {$subject} di {$location}",
                'Mengatur koneksi audio-video antara perangkat ruangan dengan platform Zoom secara sinkron',
                'Mengelola akses masuk peserta daring, hak share screen, dan stabilitas host selama kegiatan',
                'Memastikan dokumentasi rekaman sesi Zoom tersimpan rapi sebagai pelengkap laporan kegiatan',
            ],
            'youtube' => [
                "Menyiapkan kanal dan encoder live streaming YouTube untuk memperluas jangkauan {$subject} di {$location}",
                'Menghubungkan keluaran audio-visual kegiatan ke perangkat streaming dengan pengaturan bitrate stabil',
                'Memantau kestabilan siaran langsung serta kesesuaian tampilan materi di layar penonton YouTube',
                'Memverifikasi tautan dan arsip tayangan YouTube siap dibagikan setelah kegiatan selesai',
            ],
            'hybrid' => [
                "Mengintegrasikan perangkat audio visual ruangan (mikrofon, mixer, kamera, proyektor) pada {$subject} di {$location}",
                'Menjaga kejernihan suara dan kelancaran tampilan materi presentasi di layar utama ruangan',
                'Melakukan uji coba sinkronisasi perangkat AV bersama tim acara sebelum kegiatan berlangsung',
                'Menata ulang kabel dan perangkat audio visual setelah seluruh rangkaian kegiatan selesai',
            ],
            'network_install' => [
                "Menyiapkan dukungan jalur kabel LAN/WiFi sementara maupun permanen untuk kelancaran {$subject} di {$location}",
                'Mengonfigurasi port switch atau Access Point tambahan guna memastikan cakupan koneksi merata',
                'Melakukan pengujian kecepatan dan kestabilan koneksi pada perangkat utama yang beroperasi',
                'Merapikan jalur kabel jaringan setelah uji koneksi dinyatakan stabil',
            ],
            'network_relayout' => [
                "Menyelaraskan pemetaan jalur jaringan dan penataan perangkat pada area {$subject} di {$location}",
                'Menginventarisasi kondisi port, kabel, dan jangkauan sinyal nirkabel di sekitar titik kegiatan',
                'Memastikan penempatan perangkat jaringan mendukung kerapihan ruang sekaligus performa koneksi optimal',
                'Mencatat pembaruan konfigurasi titik jaringan sebagai referensi pemeliharaan tim',
            ],
            'troubleshooting' => [
                "Menyiapkan langkah diagnosis dan pemulihan cepat apabila muncul gangguan teknis selama {$subject} di {$location}",
                'Memeriksa indikator koneksi, konfigurasi IP/DNS, serta kompatibilitas perangkat pendukung sebelum digunakan',
                'Melakukan perbaikan langsung atau pengalihan ke perangkat cadangan agar kegiatan tetap berjalan',
                'Memastikan seluruh perangkat kembali dalam kondisi normal setelah penanganan selesai',
            ],
            default => [
                "Memberikan dukungan operasional menyeluruh guna melengkapi kebutuhan teknis {$subject} di {$location}",
                'Menyiapkan perangkat cadangan, perlengkapan kabel, serta koordinasi lintas tim di lokasi kegiatan',
                'Melakukan pemantauan aktif dari tahap persiapan hingga penyelesaian aktivitas',
                'Menyusun catatan hasil dukungan operasional sebagai kelengkapan dokumentasi tim Opstik',
            ],
        };

        return [
            'title' => "Integrasi {$secondaryLabel}",
            'summary' => "Mengakomodasi aspek {$secondaryLabel} sebagai pendukung terintegrasi pada {$subject}.",
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null,
     *     variant: int,
     *     exclude_texts: list<string>
     * }  $context
     * @return array{title: string, summary: string, text: string}
     */
    private function buildDocumentationEvaluationSuggestion(string $domain, string $subject, string $location, array $context): array
    {
        $domainLabel = self::DOMAINS[$domain]['label'] ?? 'Operasional TIK';
        $rhkText = $context['jenis_rhk'] !== '' ? $context['jenis_rhk'] : 'dukungan layanan TIK';

        $lines = [
            "Melaksanakan {$subject} di {$location} sesuai prosedur teknis bidang {$domainLabel}",
            "Mencatat detail parameter konfigurasi, posisi perangkat, serta hasil uji kelayakan untuk cakupan {$rhkText}",
            'Mengambil dokumentasi visual proses pengerjaan dan kondisi akhir perangkat sebagai bukti dukung laporan',
            'Merangkum kendala lapangan yang ditemukan beserta solusi teknis yang telah diterapkan',
            'Menyampaikan hasil evaluasi dan rekomendasi tindak lanjut kepada tim Opstik untuk peningkatan layanan',
        ];

        return [
            'title' => 'Dokumentasi Teknis & Evaluasi',
            'summary' => "Menekankan pencatatan konfigurasi, bukti dukung operasional, dan evaluasi tindak lanjut {$subject}.",
            'text' => implode("\n", $lines),
        ];
    }

    /**
     * Search past visible reports for relevant patterns.
     * Strictly enforces privacy isolation: ONLY `visibility = 'team'` OR
     * (`visibility = 'private'` AND `user_id = $userId`). Never reads another user's private reports.
     *
     * @param  list<string>  $tokens
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     * @return array{title: string, summary: string, text: string}|null
     */
    private function findBestHistoricalMatch(array $tokens, array $context): ?array
    {
        if (! config('ai.history.enabled', true) || $tokens === []) {
            return null;
        }

        try {
            if (! Schema::hasTable('laporan')) {
                return null;
            }

            $userId = $context['user_id'];
            $scanLimit = max(10, (int) config('ai.history.scan_limit', 100));
            $minScore = (float) config('ai.history.min_score', 0.22);

            $query = DB::table('laporan')
                ->select(['id', 'user_id', 'visibility', 'nama_pekerjaan', 'jenis_rhk', 'lokasi', 'uraian', 'tanggal_mulai'])
                ->whereNotNull('uraian')
                ->where('uraian', '!=', '');

            if ($userId !== null) {
                $query->where(function ($q) use ($userId): void {
                    $q->where('visibility', 'team')
                        ->orWhere(function ($privateQuery) use ($userId): void {
                            $privateQuery->where('visibility', 'private')
                                ->where('user_id', $userId);
                        });
                });
            } else {
                $query->where('visibility', 'team');
            }

            $rows = $query->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->limit($scanLimit)
                ->get();

            $bestScore = 0.0;
            $bestRow = null;

            foreach ($rows as $row) {
                // Defense-in-depth privacy check
                $isTeam = ($row->visibility ?? 'team') === 'team';
                $isOwnPrivate = ($row->visibility ?? '') === 'private'
                    && $userId !== null
                    && (int) $row->user_id === $userId;

                if (! $isTeam && ! $isOwnPrivate) {
                    continue;
                }

                $rowTokens = $this->tokenize((string) ($row->nama_pekerjaan ?? ''));
                if ($rowTokens === []) {
                    continue;
                }

                $score = $this->jaccardSimilarity($tokens, $rowTokens);

                if ($context['jenis_rhk'] !== '' && strcasecmp($context['jenis_rhk'], (string) ($row->jenis_rhk ?? '')) === 0) {
                    $score += 0.12;
                }
                if ($context['lokasi'] !== '' && strcasecmp($context['lokasi'], (string) ($row->lokasi ?? '')) === 0) {
                    $score += 0.08;
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestRow = $row;
                }
            }

            if ($bestRow === null || $bestScore < $minScore) {
                return null;
            }

            $cleanedUraian = $this->cleanMultilineDescription((string) $bestRow->uraian);
            if ($cleanedUraian === '') {
                return null;
            }

            $sourceScope = ($bestRow->visibility ?? 'team') === 'private'
                ? 'catatan pribadi Anda sebelumnya'
                : 'laporan tim sebelumnya';

            return [
                'title' => 'Referensi Pola Historis',
                'summary' => "Diadaptasi dari pola {$sourceScope} yang serupa: \"{$bestRow->nama_pekerjaan}\".",
                'text' => $cleanedUraian,
            ];
        } catch (Throwable $e) {
            Log::debug('AiDescriptionService: Historical match skipped.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function jaccardSimilarity(array $a, array $b): float
    {
        $intersection = array_intersect($a, $b);
        $union = array_unique(array_merge($a, $b));

        if ($union === []) {
            return 0.0;
        }

        return count($intersection) / count($union);
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     */
    private function buildSubjectLabel(array $context): string
    {
        if ($context['nama_pekerjaan'] !== '') {
            return $context['nama_pekerjaan'];
        }

        if ($context['jenis_pekerjaan'] !== []) {
            return implode(' & ', array_slice($context['jenis_pekerjaan'], 0, 2));
        }

        return 'kegiatan operasional TIK';
    }

    /**
     * @param  array{
     *     nama_pekerjaan: string,
     *     jenis_rhk: string,
     *     jenis_pekerjaan: list<string>,
     *     lokasi: string,
     *     lokasi_detail: string,
     *     user_id: int|null
     * }  $context
     */
    private function formatLocationPhrase(array $context): string
    {
        $parts = array_filter([
            $context['lokasi'],
            $context['lokasi_detail'],
        ], static fn (string $v): bool => $v !== '');

        return $parts !== [] ? implode(' - ', $parts) : 'lokasi kegiatan';
    }

    private function cleanMultilineDescription(string $raw): string
    {
        $normalized = str_replace(["\\r\\n", "\\n", "\\r"], "\n", $raw);
        $lines = preg_split('/\r\n|\r|\n/', $normalized) ?: [];

        $cleaned = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            $trimmed = preg_replace('/^(?:[-*•]+|\d+[.)])\s+/', '', $trimmed) ?? $trimmed;
            $trimmed = trim($trimmed);

            if ($trimmed !== '') {
                $cleaned[] = $trimmed;
            }
        }

        return implode("\n", $cleaned);
    }

    /**
     * @param  array<int, array{title: string, summary: string, text: string}>  $primary
     * @param  array<int, array{title: string, summary: string, text: string}>  $secondary
     * @return array<int, array{title: string, summary: string, text: string}>
     */
    private function mergeUniqueSuggestions(array $primary, array $secondary, int $limit): array
    {
        $merged = [];
        $seenTexts = [];
        $seenTitles = [];

        foreach (array_merge($primary, $secondary) as $item) {
            $textKey = mb_strtolower(trim($item['text']));
            $titleKey = mb_strtolower(trim($item['title']));

            if ($textKey === '' || isset($seenTexts[$textKey]) || isset($seenTitles[$titleKey])) {
                continue;
            }

            $seenTexts[$textKey] = true;
            $seenTitles[$titleKey] = true;
            $merged[] = $item;

            if (count($merged) >= $limit) {
                break;
            }
        }

        return $merged;
    }

    /**
     * Build a lowercase lookup map of normalized excluded suggestion texts.
     *
     * @param  list<string>  $excludeTexts
     * @return array<string, true>
     */
    private function buildExcludedLookup(array $excludeTexts): array
    {
        $lookup = [];
        foreach ($excludeTexts as $excludedText) {
            $key = mb_strtolower($this->cleanMultilineDescription($excludedText));
            if ($key !== '') {
                $lookup[$key] = true;
            }
        }

        return $lookup;
    }

    /**
     * Compute a deterministic rotation offset across the candidate pool for a refresh variant.
     */
    private function computeRotationOffset(int $variant, int $targetCount, int $poolSize): int
    {
        if ($variant <= 0 || $poolSize <= 1) {
            return 0;
        }

        $step = $variant * max(1, $targetCount);
        $wrapShift = intdiv($step, $poolSize);

        return ($step + $wrapShift) % $poolSize;
    }

    /**
     * Rotate a list left by the given offset while re-indexing from zero.
     *
     * @template T
     *
     * @param  list<T>  $items
     * @return list<T>
     */
    private function rotateList(array $items, int $offset): array
    {
        $count = count($items);
        if ($count <= 1) {
            return array_values($items);
        }

        $normalizedOffset = (($offset % $count) + $count) % $count;
        if ($normalizedOffset === 0) {
            return array_values($items);
        }

        return array_values(array_merge(
            array_slice($items, $normalizedOffset),
            array_slice($items, 0, $normalizedOffset)
        ));
    }
}
