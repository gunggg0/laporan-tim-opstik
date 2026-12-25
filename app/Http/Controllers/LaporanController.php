<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLaporanRequest;
use App\Http\Requests\UpdateLaporanRequest;
use App\Models\ActivityLog;
use App\Models\Laporan;
use App\Models\User;
use App\Services\GoogleDriveMediaService;
use App\Services\MasterDataService;
use App\Services\ReportUploadService;
use App\Services\WordExportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $currentYear = now()->year;

        $query = Laporan::query()
            ->with('user:id,username,full_name')
            ->visibleTo($user);

        $this->applyFilters($query, $request, $user);

        if ($request->input('show') === 'all') {
            $total = (clone $query)->count();
            $laporans = $query->paginate(max(1, $total))->withQueryString();
        } else {
            $laporans = $query->paginate(10)->withQueryString();
        }

        return view('laporan.index', [
            'laporans' => $laporans,
            'filters' => [
                'search' => (string) $request->input('search', ''),
                'visibility' => (string) $request->input('visibility', 'all'),
                'bulan' => (string) $request->input('bulan', ''),
                'tahun' => (string) $request->input('tahun', ''),
                'jenis_rhk' => (string) $request->input('jenis_rhk', ''),
                'lokasi' => (string) $request->input('lokasi', ''),
                'tanggal_dari' => (string) $request->input('tanggal_dari', ''),
                'tanggal_sampai' => (string) $request->input('tanggal_sampai', ''),
                'sort_by' => (string) $request->input('sort_by', 'tanggal_terbaru'),
                'show' => (string) $request->input('show', ''),
            ],
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'bulanOptions' => config('opstik.bulan', []),
            'tahunOptions' => range($currentYear, $currentYear - 5),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Laporan::class);

        $laporan = new Laporan([
            'visibility' => 'team',
            'tanggal_mulai' => now()->toDateString(),
            'jenis_pekerjaan' => [],
            'tim' => [],
            'evidence' => [],
        ]);

        return view('laporan.create', [
            'laporan' => $laporan,
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'jenisPekerjaanOptions' => MasterDataService::options('jenis_pekerjaan'),
            'timOptions' => MasterDataService::options('tim'),
        ]);
    }

    public function duplicate(Laporan $laporan): View
    {
        $this->authorize('create', Laporan::class);
        $this->authorize('view', $laporan);

        $today = now()->toDateString();

        $duplicate = new Laporan([
            'visibility' => $laporan->visibility,
            'nama_pekerjaan' => $laporan->nama_pekerjaan,
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $today,
            'lokasi' => $laporan->lokasi,
            'lokasi_detail' => $laporan->lokasi_detail,
            'pic' => $laporan->pic,
            'jenis_rhk' => $laporan->jenis_rhk,
            'jenis_pekerjaan' => is_array($laporan->jenis_pekerjaan) ? $laporan->jenis_pekerjaan : [],
            'uraian' => $laporan->uraian,
            'tim' => is_array($laporan->tim) ? $laporan->tim : [],
            'evidence' => [],
            'bukti_permintaan' => null,
        ]);

        return view('laporan.create', [
            'laporan' => $duplicate,
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'jenisPekerjaanOptions' => MasterDataService::options('jenis_pekerjaan'),
            'timOptions' => MasterDataService::options('tim'),
            'isDuplicate' => true,
            'duplicateSourceTitle' => $laporan->nama_pekerjaan,
        ]);
    }

    public function store(StoreLaporanRequest $request, ReportUploadService $uploader, GoogleDriveMediaService $drive): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $gdrivePaths = $this->resolveSessionGdrivePaths($request, $validated['gdrive_evidence_paths'] ?? [], $uploader);
        $gdriveUrl = trim((string) ($validated['gdrive_evidence_url'] ?? ''));

        if ($gdriveUrl !== '' && $gdrivePaths === []) {
            try {
                $gdrivePaths = $drive->fetchImagesFromUrl($gdriveUrl, $validated['tanggal_mulai']);
            } catch (Throwable $e) {
                return back()
                    ->withInput()
                    ->withErrors(['gdrive_evidence_url' => $e->getMessage()]);
            }
        }

        $uploadedEvidence = $uploader->storeEvidence(
            $request->file('evidence', []),
            $validated['tanggal_mulai'],
            'evidence'
        );

        $evidencePaths = array_values(array_unique(array_merge($uploadedEvidence, $gdrivePaths)));

        $buktiPath = null;
        if ($request->hasFile('bukti_permintaan')) {
            $buktiPath = $uploader->storeBuktiPermintaan(
                $request->file('bukti_permintaan'),
                $validated['tanggal_mulai'],
                'bukti'
            );
        }

        $jenisRhk = ($validated['jenis_rhk'] ?? '') !== '' ? $validated['jenis_rhk'] : null;

        $laporan = Laporan::create([
            'user_id' => $user->id,
            'visibility' => $validated['visibility'],
            'nama_pekerjaan' => $validated['nama_pekerjaan'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? $validated['tanggal_mulai'],
            'lokasi' => $validated['lokasi'],
            'lokasi_detail' => $validated['lokasi_detail'] ?? null,
            'pic' => $validated['pic'] ?? null,
            'jenis_rhk' => $jenisRhk,
            'jenis_pekerjaan' => array_values($validated['jenis_pekerjaan'] ?? []),
            'uraian' => $validated['uraian'],
            'tim' => array_values($validated['tim'] ?? []),
            'evidence' => $evidencePaths,
            'bukti_permintaan' => $buktiPath,
        ]);

        $this->consumeSessionGdrivePaths($request, $gdrivePaths);

        $scopeLabel = $laporan->isPrivate() ? ' (Private)' : '';
        ActivityLog::record(
            $user,
            "Menambahkan laporan{$scopeLabel}: {$laporan->nama_pekerjaan}",
            $laporan->id,
            $laporan->isPrivate()
        );

        return redirect()
            ->route('laporan.index')
            ->with('success', 'Sip, laporan udah kesimpen nih!');
    }

    public function edit(Laporan $laporan): View
    {
        $this->authorize('update', $laporan);

        return view('laporan.edit', [
            'laporan' => $laporan,
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'jenisPekerjaanOptions' => MasterDataService::options('jenis_pekerjaan'),
            'timOptions' => MasterDataService::options('tim'),
        ]);
    }

    public function update(UpdateLaporanRequest $request, Laporan $laporan, ReportUploadService $uploader, GoogleDriveMediaService $drive): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $gdrivePaths = $this->resolveSessionGdrivePaths($request, $validated['gdrive_evidence_paths'] ?? [], $uploader);
        $gdriveUrl = trim((string) ($validated['gdrive_evidence_url'] ?? ''));

        if ($gdriveUrl !== '' && $gdrivePaths === []) {
            try {
                $gdrivePaths = $drive->fetchImagesFromUrl($gdriveUrl, $validated['tanggal_mulai']);
            } catch (Throwable $e) {
                return back()
                    ->withInput()
                    ->withErrors(['gdrive_evidence_url' => $e->getMessage()]);
            }
        }

        $existingEvidence = $uploader->normalizePaths($laporan->evidence ?? []);

        if ($request->has('keep_evidence') || $request->boolean('evidence_sync')) {
            $kept = $uploader->normalizePaths($request->input('keep_evidence', []));
            $keptValid = array_values(array_intersect($existingEvidence, $kept));
            $removed = array_values(array_diff($existingEvidence, $keptValid));
            $uploader->deleteFiles($removed);
            $currentEvidence = $keptValid;
        } else {
            $currentEvidence = $existingEvidence;
        }

        $newEvidence = $uploader->storeEvidence(
            $request->file('evidence', []),
            $validated['tanggal_mulai'],
            'evidence'
        );

        $mergedEvidence = array_values(array_unique(array_merge($currentEvidence, $newEvidence, $gdrivePaths)));

        $buktiPath = $laporan->bukti_permintaan;
        if ($request->boolean('remove_bukti_permintaan') && ! $request->hasFile('bukti_permintaan')) {
            $uploader->deleteFile($buktiPath);
            $buktiPath = null;
        } elseif ($request->hasFile('bukti_permintaan')) {
            $buktiPath = $uploader->replaceBuktiPermintaan(
                $buktiPath,
                $request->file('bukti_permintaan'),
                $validated['tanggal_mulai'],
                'bukti'
            );
        }

        $jenisRhk = ($validated['jenis_rhk'] ?? '') !== '' ? $validated['jenis_rhk'] : null;

        $laporan->update([
            'visibility' => $validated['visibility'],
            'nama_pekerjaan' => $validated['nama_pekerjaan'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'] ?? $validated['tanggal_mulai'],
            'lokasi' => $validated['lokasi'],
            'lokasi_detail' => $validated['lokasi_detail'] ?? null,
            'pic' => $validated['pic'] ?? null,
            'jenis_rhk' => $jenisRhk,
            'jenis_pekerjaan' => array_values($validated['jenis_pekerjaan'] ?? []),
            'uraian' => $validated['uraian'],
            'tim' => array_values($validated['tim'] ?? []),
            'evidence' => $mergedEvidence,
            'bukti_permintaan' => $buktiPath,
        ]);

        $this->consumeSessionGdrivePaths($request, $gdrivePaths);

        $scopeLabel = $laporan->isPrivate() ? ' (Private)' : '';
        ActivityLog::record(
            $user,
            "Memperbarui laporan{$scopeLabel}: {$laporan->nama_pekerjaan}",
            $laporan->id,
            $laporan->isPrivate()
        );

        return redirect()
            ->route('laporan.index')
            ->with('success', 'Sip, laporan udah ke-update nih!');
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $this->authorize('create', Laporan::class);

        $validated = $request->validate([
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'ignore_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $normalizedName = mb_strtolower(trim($validated['nama_pekerjaan']));
        $targetDate = Carbon::parse($validated['tanggal_mulai'])->toDateString();
        $ignoreId = isset($validated['ignore_id']) ? (int) $validated['ignore_id'] : null;

        $query = Laporan::query()
            ->visibleTo($request->user())
            ->whereRaw('LOWER(TRIM(nama_pekerjaan)) = ?', [$normalizedName])
            ->whereDate('tanggal_mulai', $targetDate);

        if ($ignoreId !== null && $ignoreId > 0) {
            $query->where('id', '!=', $ignoreId);
        }

        $exists = $query->exists();

        return response()->json([
            'duplicate' => $exists,
            'message' => $exists
                ? 'Kemungkinan duplikat laporan nich, soalnya udah ada yang sama laporannya'
                : null,
        ]);
    }

    public function fetchGdriveEvidence(Request $request, GoogleDriveMediaService $drive): JsonResponse
    {
        $this->authorize('create', Laporan::class);

        $validated = $request->validate([
            'url' => ['required', 'string', 'max:1000'],
            'tanggal_mulai' => ['nullable', 'date'],
        ]);

        try {
            $paths = $drive->fetchImagesFromUrl($validated['url'], $validated['tanggal_mulai'] ?? null);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Gagal mengambil foto dari Google Drive.',
            ], 422);
        }

        if ($paths === []) {
            return response()->json([
                'ok' => false,
                'message' => 'Tidak ada file gambar yang ditemukan di link Google Drive tersebut.',
            ], 422);
        }

        $sessionPaths = $request->session()->get('gdrive_fetched_paths', []);
        if (! is_array($sessionPaths)) {
            $sessionPaths = [];
        }
        $mergedSessionPaths = array_values(array_unique(array_merge($sessionPaths, $paths)));
        if (count($mergedSessionPaths) > 200) {
            $mergedSessionPaths = array_slice($mergedSessionPaths, -200);
        }
        $request->session()->put('gdrive_fetched_paths', $mergedSessionPaths);

        $files = array_map(static fn (string $path): array => [
            'path' => $path,
            'url' => ReportUploadService::resolvePublicUrl($path) ?? asset('storage/'.$path),
            'name' => basename($path),
        ], $paths);

        return response()->json([
            'ok' => true,
            'files' => $files,
            'count' => count($files),
        ]);
    }

    public function destroy(Request $request, Laporan $laporan, ReportUploadService $uploader): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $laporan);

        $this->deleteLaporanWithFiles($laporan, $request->user(), $uploader);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Oke, laporan udah dihapus ya.',
            ]);
        }

        return redirect()
            ->route('laporan.index')
            ->with('success', 'Oke, laporan udah dihapus ya.');
    }

    public function bulkDelete(Request $request, ReportUploadService $uploader): JsonResponse|RedirectResponse
    {
        $ids = $this->parseIds($request->input('ids'));

        if ($ids === []) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Pilih minimal satu laporan dulu yuk buat dihapus.'], 422);
            }

            return back()->withErrors(['ids' => 'Pilih minimal satu laporan dulu yuk buat dihapus.']);
        }

        $laporans = Laporan::query()->whereIn('id', $ids)->get();
        if ($laporans->count() !== count($ids)) {
            abort(404);
        }

        foreach ($laporans as $laporan) {
            $this->authorize('delete', $laporan);
        }

        $user = $request->user();
        DB::transaction(function () use ($laporans, $user, $uploader): void {
            foreach ($laporans as $laporan) {
                $this->deleteLaporanWithFiles($laporan, $user, $uploader);
            }
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'deleted' => count($laporans),
                'message' => 'Sip, '.count($laporans).' laporan udah dihapus ya.',
            ]);
        }

        return redirect()
            ->route('laporan.index')
            ->with('success', 'Sip, '.count($laporans).' laporan udah dihapus ya.');
    }

    public function preview(Request $request): View|RedirectResponse
    {
        $ids = $this->resolveRequestedIds($request);

        if ($ids === []) {
            return redirect()
                ->route('laporan.index')
                ->withErrors(['ids' => 'Pilih minimal satu laporan dulu ya biar bisa di-preview.']);
        }

        $laporans = $this->loadAuthorizedOrderedReports($ids, 'view');

        return view('laporan.preview', [
            'laporans' => $laporans,
        ]);
    }

    public function download(Request $request, WordExportService $exporter): BinaryFileResponse
    {
        $user = $request->user();
        $layoutParam = (string) ($request->input('layout') ?? $request->input('mode') ?? '');
        $layout = $layoutParam === WordExportService::LAYOUT_FULL
            ? WordExportService::LAYOUT_FULL
            : WordExportService::LAYOUT_STANDARD;

        $ids = $this->resolveRequestedIds($request);

        if ($ids !== []) {
            $laporans = $this->loadAuthorizedOrderedReports($ids, 'download');
        } else {
            $requestedVisibility = (string) $request->input('visibility', 'all');
            if ($user->isPimpinan() && $requestedVisibility !== 'private') {
                abort(403, 'Maaf ya, Pimpinan belum punya akses buat download laporan tim nih.');
            }

            $query = Laporan::query()->visibleTo($user);
            $this->applyFilters($query, $request, $user);

            $laporans = $query->get();
            foreach ($laporans as $laporan) {
                $this->authorize('download', $laporan);
            }
        }

        return $exporter->downloadResponse($laporans, $layout);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $currentYear = now()->year;
        $scope = (string) $request->input('scope', 'all');
        $bulan = (string) $request->input('bulan', '');
        $tahun = (string) $request->input('tahun', '');
        $search = trim((string) $request->input('search', ''));

        $baseVisible = Laporan::query()->visibleTo($user);

        $counts = [
            'all' => (clone $baseVisible)->count(),
            'mine' => (clone $baseVisible)->where('user_id', $user->id)->count(),
            'private' => (clone $baseVisible)->privateFor($user)->count(),
            'team' => (clone $baseVisible)->team()->count(),
        ];

        $query = Laporan::query()
            ->with('user:id,username,full_name')
            ->visibleTo($user);

        if ($scope === 'mine') {
            $query->where('user_id', $user->id);
        } elseif ($scope === 'private') {
            $query->privateFor($user);
        } elseif ($scope === 'team') {
            $query->team();
        }

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('nama_pekerjaan', 'like', "%{$search}%")
                    ->orWhere('lokasi_detail', 'like', "%{$search}%")
                    ->orWhere('uraian', 'like', "%{$search}%");
            });
        }

        if ($bulan !== '' && is_numeric($bulan)) {
            $m = (int) $bulan;
            if ($m >= 1 && $m <= 12) {
                $query->whereMonth('tanggal_mulai', $m);
            }
        }

        if ($tahun !== '' && is_numeric($tahun)) {
            $query->whereYear('tanggal_mulai', (int) $tahun);
        }

        $laporans = $query
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('laporan.history', [
            'laporans' => $laporans,
            'filters' => [
                'scope' => $scope,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'search' => $search,
            ],
            'counts' => $counts,
            'bulanOptions' => config('opstik.bulan', []),
            'tahunOptions' => range($currentYear, $currentYear - 5),
        ]);
    }

    public function logs(Request $request): JsonResponse
    {
        $logs = ActivityLog::query()
            ->visibleTo($request->user())
            ->latestHistory()
            ->limit(200)
            ->get()
            ->map(function (ActivityLog $log): array {
                $timestamp = $log->effectiveTimestamp();

                return [
                    'id' => $log->id,
                    'username' => $log->username,
                    'aktivitas' => $log->aktivitas,
                    'laporan_id' => $log->laporan_id,
                    'is_private' => (bool) $log->is_private,
                    'tgl' => $timestamp?->format('d-m-Y') ?? '',
                    'waktu' => $timestamp?->format('d-m-Y H:i') ?? '',
                    'created_at' => $timestamp?->toIso8601String(),
                ];
            });

        return response()->json([
            'logs' => $logs,
        ]);
    }

    private function applyFilters(Builder $query, Request $request, User $user): void
    {
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('nama_pekerjaan', 'like', "%{$search}%")
                    ->orWhere('lokasi_detail', 'like', "%{$search}%")
                    ->orWhere('pic', 'like', "%{$search}%");
            });
        }

        $visibility = trim((string) $request->input('visibility', 'all'));
        if ($visibility === 'team') {
            $query->where('visibility', 'team');
        } elseif ($visibility === 'private') {
            $query->where('visibility', 'private')->where('user_id', $user->id);
        }

        $bulan = $request->input('bulan');
        if ($bulan !== null && $bulan !== '' && is_numeric($bulan)) {
            $m = (int) $bulan;
            if ($m >= 1 && $m <= 12) {
                $query->whereMonth('tanggal_mulai', $m);
            }
        }

        $tahun = $request->input('tahun');
        if ($tahun !== null && $tahun !== '' && is_numeric($tahun)) {
            $query->whereYear('tanggal_mulai', (int) $tahun);
        }

        $jenisRhk = trim((string) $request->input('jenis_rhk', ''));
        if ($jenisRhk !== '') {
            $query->where('jenis_rhk', $jenisRhk);
        }

        $lokasi = trim((string) $request->input('lokasi', ''));
        if ($lokasi !== '') {
            $query->whereRaw('LOWER(lokasi) = ?', [mb_strtolower($lokasi)]);
        }

        $tanggalDari = trim((string) $request->input('tanggal_dari', ''));
        $tanggalSampai = trim((string) $request->input('tanggal_sampai', ''));

        if ($tanggalDari !== '' && $tanggalSampai !== '') {
            $query->whereBetween('tanggal_mulai', [$tanggalDari, $tanggalSampai]);
        } elseif ($tanggalDari !== '') {
            $query->whereDate('tanggal_mulai', '>=', $tanggalDari);
        } elseif ($tanggalSampai !== '') {
            $query->whereDate('tanggal_mulai', '<=', $tanggalSampai);
        }

        $allowedSorts = ['tanggal_terbaru', 'tanggal_terlama', 'tanggal_mulai', 'jenis_rhk', 'lokasi'];
        $sortBy = (string) $request->input('sort_by', 'tanggal_terbaru');
        if (! in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'tanggal_terbaru';
        }

        if ($sortBy === 'tanggal_terlama') {
            $query->orderBy('tanggal_mulai')->orderBy('id');
        } elseif ($sortBy === 'tanggal_terbaru' || $sortBy === 'tanggal_mulai') {
            $query->orderByDesc('tanggal_mulai')->orderByDesc('id');
        } else {
            $query->orderByDesc($sortBy)->orderByDesc('tanggal_mulai')->orderByDesc('id');
        }
    }

    /**
     * @return list<int>
     */
    private function resolveRequestedIds(Request $request): array
    {
        if ($request->filled('ids')) {
            return $this->parseIds($request->input('ids'));
        }

        if ($request->filled('id')) {
            return $this->parseIds($request->input('id'));
        }

        return [];
    }

    /**
     * @return list<int>
     */
    private function parseIds(mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === []) {
            return [];
        }

        $items = is_array($raw) ? $raw : explode(',', (string) $raw);
        $ids = [];

        foreach ($items as $item) {
            if (is_numeric(trim((string) $item))) {
                $id = (int) trim((string) $item);
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Load requested reports, verify authorization on every ID, and preserve requested order.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Laporan>
     */
    private function loadAuthorizedOrderedReports(array $ids, string $ability): Collection
    {
        $records = Laporan::query()->whereIn('id', $ids)->get();

        if ($records->count() !== count($ids)) {
            abort(404);
        }

        foreach ($records as $record) {
            $this->authorize($ability, $record);
        }

        $orderMap = array_flip($ids);

        return $records->sortBy(fn (Laporan $item): int => $orderMap[$item->id] ?? PHP_INT_MAX)->values();
    }

    /**
     * Resolve and verify GDrive-fetched evidence paths against the user's session and public disk.
     *
     * @param  array<int, mixed>  $rawPaths
     * @return list<string>
     */
    private function resolveSessionGdrivePaths(Request $request, array $rawPaths, ReportUploadService $uploader): array
    {
        $sessionPaths = $request->hasSession() ? $request->session()->get('gdrive_fetched_paths', []) : [];
        if (! is_array($sessionPaths) || $sessionPaths === []) {
            return [];
        }

        $allowedSet = array_flip(array_filter($sessionPaths, static fn (mixed $p): bool => is_string($p) && str_starts_with($p, 'evidence/')));
        $verified = [];

        foreach ($uploader->normalizePaths($rawPaths) as $path) {
            if (
                str_starts_with($path, 'evidence/')
                && ! str_contains($path, '..')
                && isset($allowedSet[$path])
                && Storage::disk(ReportUploadService::DISK)->exists($path)
            ) {
                $verified[] = $path;
            }
        }

        return array_values(array_unique($verified));
    }

    /**
     * Remove consumed GDrive-fetched paths from the user's session after report save.
     *
     * @param  list<string>  $usedPaths
     */
    private function consumeSessionGdrivePaths(Request $request, array $usedPaths): void
    {
        if (! $request->hasSession() || $usedPaths === []) {
            return;
        }

        $sessionPaths = $request->session()->get('gdrive_fetched_paths', []);
        if (! is_array($sessionPaths) || $sessionPaths === []) {
            return;
        }

        $remaining = array_values(array_diff($sessionPaths, $usedPaths));
        if ($remaining === []) {
            $request->session()->forget('gdrive_fetched_paths');
        } else {
            $request->session()->put('gdrive_fetched_paths', $remaining);
        }
    }

    private function deleteLaporanWithFiles(Laporan $laporan, User $user, ReportUploadService $uploader): void
    {
        $uploader->deleteFiles($laporan->evidence ?? []);
        $uploader->deleteFile($laporan->bukti_permintaan);

        $scopeLabel = $laporan->isPrivate() ? ' (Private)' : '';
        $nama = $laporan->nama_pekerjaan;
        $isPrivate = $laporan->isPrivate();

        $laporan->delete();

        ActivityLog::record(
            $user,
            "Menghapus laporan{$scopeLabel}: {$nama}",
            null,
            $isPrivate
        );
    }
}
