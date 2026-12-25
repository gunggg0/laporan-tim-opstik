<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Laporan;
use App\Services\GoogleDriveMediaService;
use App\Services\LaporanImportService;
use App\Services\MasterDataService;
use App\Services\ReportUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LaporanImportController extends Controller
{
    public function index(): View
    {
        $this->authorize('create', Laporan::class);

        return view('laporan.import', [
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'jenisPekerjaanOptions' => MasterDataService::options('jenis_pekerjaan'),
            'timOptions' => MasterDataService::options('tim'),
            'defaultVisibility' => 'team',
        ]);
    }

    public function template(LaporanImportService $importer): StreamedResponse
    {
        $this->authorize('create', Laporan::class);

        $spreadsheet = $importer->buildTemplateSpreadsheet();

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-import-laporan-opstik.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function preview(Request $request, LaporanImportService $importer): JsonResponse
    {
        $this->authorize('create', Laporan::class);

        $validated = $request->validate([
            'source_type' => ['required', 'string', Rule::in(['file', 'sheet'])],
            'visibility' => ['nullable', 'string', Rule::in(config('opstik.visibility', ['team', 'private']))],
            'excel_file' => [
                Rule::requiredIf(fn (): bool => $request->input('source_type') === 'file'),
                'nullable',
                'file',
                'mimes:xlsx,xls,csv',
                'max:20480',
            ],
            'sheet_url' => [
                Rule::requiredIf(fn (): bool => $request->input('source_type') === 'sheet'),
                'nullable',
                'url',
                'max:1000',
            ],
        ]);

        $visibility = $validated['visibility'] ?? 'team';

        try {
            $parsed = $validated['source_type'] === 'file'
                ? $importer->parseUploadedFile($request->file('excel_file'), $request->user(), $visibility)
                : $importer->parseSpreadsheetUrl((string) $validated['sheet_url'], $request->user(), $visibility);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Gagal membaca sumber data import.',
            ], 422);
        }

        $rows = isset($parsed['rows']) && is_array($parsed['rows'])
            ? array_values($parsed['rows'])
            : (is_array($parsed) ? array_values($parsed) : []);

        $summary = isset($parsed['summary']) && is_array($parsed['summary'])
            ? $parsed['summary']
            : $this->buildSummary($rows);

        return response()->json([
            'ok' => true,
            'visibility' => $visibility,
            'rows' => $rows,
            'summary' => $summary,
        ]);
    }

    public function processRow(Request $request, GoogleDriveMediaService $drive, ReportUploadService $uploader): JsonResponse
    {
        $this->authorize('create', Laporan::class);

        $user = $request->user();
        $rowNumber = (int) $request->input('row_number', 0);
        $rawNamaPekerjaan = trim((string) $request->input('nama_pekerjaan', ''));

        $validator = Validator::make($request->all(), [
            'row_number' => ['nullable', 'integer', 'min:1'],
            'batch_key' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'visibility' => ['required', 'string', Rule::in(config('opstik.visibility', ['team', 'private']))],
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['required', 'string', Rule::in(MasterDataService::options('lokasi'))],
            'lokasi_detail' => ['nullable', 'string', 'max:255'],
            'pic' => ['nullable', 'string', 'max:255'],
            'jenis_rhk' => [
                Rule::requiredIf(fn (): bool => $request->input('visibility', 'team') === 'team'),
                'nullable',
                'string',
                Rule::in(MasterDataService::options('jenis_rhk')),
            ],
            'jenis_pekerjaan' => ['nullable', 'array'],
            'jenis_pekerjaan.*' => ['string', Rule::in(MasterDataService::options('jenis_pekerjaan'))],
            'uraian' => ['required', 'string'],
            'tim' => ['nullable', 'array'],
            'tim.*' => ['string', Rule::in(MasterDataService::options('tim'))],
            'evidence_url' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'row_number' => $rowNumber,
                'nama_pekerjaan' => $rawNamaPekerjaan,
                'reason' => $validator->errors()->first(),
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        $validated = $validator->validated();
        $tanggalMulai = Carbon::parse($validated['tanggal_mulai'])->toDateString();
        $tanggalSelesai = ! empty($validated['tanggal_selesai'])
            ? Carbon::parse($validated['tanggal_selesai'])->toDateString()
            : $tanggalMulai;

        $evidenceUrl = trim((string) ($validated['evidence_url'] ?? ''));
        $evidencePaths = [];
        $batchKey = trim((string) ($validated['batch_key'] ?? ''));
        $cacheKey = $batchKey !== '' ? "import_batch_{$user->id}_{$batchKey}" : null;
        $batchCache = [];

        if ($evidenceUrl !== '') {
            try {
                $batchCache = $cacheKey !== null ? Cache::get($cacheKey, []) : [];
                if (! is_array($batchCache)) {
                    $batchCache = [];
                }

                $evidencePaths = $drive->fetchImagesCachedForBatch($evidenceUrl, $tanggalMulai, $batchCache);
            } catch (Throwable $e) {
                return response()->json([
                    'ok' => false,
                    'row_number' => $rowNumber,
                    'nama_pekerjaan' => $validated['nama_pekerjaan'],
                    'reason' => $e->getMessage() !== '' ? $e->getMessage() : 'Gagal mengambil foto evidence dari Google Drive.',
                ], 422);
            }
        }

        $visibility = $validated['visibility'];
        $jenisRhk = ($validated['jenis_rhk'] ?? '') !== '' ? $validated['jenis_rhk'] : null;

        try {
            $laporan = DB::transaction(function () use (
                $user,
                $validated,
                $visibility,
                $tanggalMulai,
                $tanggalSelesai,
                $jenisRhk,
                $evidencePaths
            ): Laporan {
                $created = Laporan::create([
                    'user_id' => $user->id,
                    'visibility' => $visibility,
                    'nama_pekerjaan' => $validated['nama_pekerjaan'],
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                    'lokasi' => $validated['lokasi'],
                    'lokasi_detail' => ($validated['lokasi_detail'] ?? '') !== '' ? $validated['lokasi_detail'] : null,
                    'pic' => ($validated['pic'] ?? '') !== '' ? $validated['pic'] : null,
                    'jenis_rhk' => $jenisRhk,
                    'jenis_pekerjaan' => array_values($validated['jenis_pekerjaan'] ?? []),
                    'uraian' => $validated['uraian'],
                    'tim' => array_values($validated['tim'] ?? []),
                    'evidence' => $evidencePaths,
                    'bukti_permintaan' => null,
                ]);

                $scopeLabel = $created->isPrivate() ? ' (Private)' : '';
                ActivityLog::record(
                    $user,
                    "Mengimpor laporan{$scopeLabel}: {$created->nama_pekerjaan}",
                    $created->id,
                    $created->isPrivate()
                );

                return $created;
            });
        } catch (Throwable $e) {
            $uploader->deleteFiles($evidencePaths);
            Log::warning('Laporan import processRow failed', [
                'row_number' => $rowNumber,
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'row_number' => $rowNumber,
                'nama_pekerjaan' => $validated['nama_pekerjaan'],
                'reason' => 'Gagal menyimpan laporan ke database. Periksa kembali isian baris ini.',
            ], 422);
        }

        if ($cacheKey !== null && $evidenceUrl !== '' && $batchCache !== []) {
            Cache::put($cacheKey, $batchCache, now()->addHours(2));
        }

        return response()->json([
            'ok' => true,
            'row_number' => $rowNumber,
            'laporan_id' => $laporan->id,
            'nama_pekerjaan' => $laporan->nama_pekerjaan,
            'evidence_count' => count($evidencePaths),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, int>
     */
    private function buildSummary(array $rows): array
    {
        $summary = [
            'total' => count($rows),
            'ready' => 0,
            'warning' => 0,
            'error' => 0,
            'duplicate' => 0,
        ];

        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? 'ready');
            if (isset($summary[$status])) {
                $summary[$status]++;
            }
            if (! empty($row['is_duplicate'])) {
                $summary['duplicate']++;
            }
        }

        return $summary;
    }
}
