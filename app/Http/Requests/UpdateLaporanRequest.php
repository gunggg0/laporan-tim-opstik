<?php

namespace App\Http\Requests;

use App\Models\Laporan;
use App\Services\MasterDataService;
use App\Services\ReportUploadService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UpdateLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $laporan = $this->route('laporan');

        return $laporan instanceof Laporan
            && ($this->user()?->can('update', $laporan) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $laporan = $this->route('laporan');

        $allowedLokasi = MasterDataService::options('lokasi');
        if ($laporan instanceof Laporan && is_string($laporan->lokasi) && $laporan->lokasi !== '' && ! in_array($laporan->lokasi, $allowedLokasi, true)) {
            $allowedLokasi[] = $laporan->lokasi;
        }

        $allowedRhk = MasterDataService::options('jenis_rhk');
        if ($laporan instanceof Laporan && is_string($laporan->jenis_rhk) && $laporan->jenis_rhk !== '' && ! in_array($laporan->jenis_rhk, $allowedRhk, true)) {
            $allowedRhk[] = $laporan->jenis_rhk;
        }

        $existingJenisPekerjaan = ($laporan instanceof Laporan && is_array($laporan->jenis_pekerjaan)) ? $laporan->jenis_pekerjaan : [];
        $allowedJenisPekerjaan = array_values(array_unique(array_merge(
            MasterDataService::options('jenis_pekerjaan'),
            array_values(array_filter($existingJenisPekerjaan, fn (mixed $v): bool => is_string($v) && $v !== ''))
        )));

        $existingTim = ($laporan instanceof Laporan && is_array($laporan->tim)) ? $laporan->tim : [];
        $allowedTim = array_values(array_unique(array_merge(
            MasterDataService::options('tim'),
            array_values(array_filter($existingTim, fn (mixed $v): bool => is_string($v) && $v !== ''))
        )));

        return [
            'visibility' => ['required', 'string', Rule::in(config('opstik.visibility', ['team', 'private']))],
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['required', 'string', Rule::in($allowedLokasi)],
            'lokasi_detail' => ['nullable', 'string', 'max:255'],
            'pic' => ['nullable', 'string', 'max:255'],
            'jenis_rhk' => [
                Rule::requiredIf(fn (): bool => $this->input('visibility', 'team') === 'team'),
                'nullable',
                'string',
                Rule::in($allowedRhk),
            ],
            'jenis_pekerjaan' => ['nullable', 'array'],
            'jenis_pekerjaan.*' => ['string', Rule::in($allowedJenisPekerjaan)],
            'uraian' => ['required', 'string'],
            'tim' => ['nullable', 'array'],
            'tim.*' => ['string', Rule::in($allowedTim)],
            'keep_evidence' => ['nullable', 'array'],
            'keep_evidence.*' => ['string'],
            'evidence' => ['nullable', 'array'],
            // Unlimited file size — allows all image formats, rejects PDF/Word/other documents
            'evidence.*' => [
                'file',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! ReportUploadService::isAllowedImageUpload($value)) {
                        $fail('Evidence harus berupa file gambar (PDF, Word, dan format non-gambar lainnya tidak diperbolehkan).');
                    }
                },
            ],
            'gdrive_evidence_url' => ['nullable', 'string', 'max:1000'],
            'gdrive_evidence_paths' => ['nullable', 'array'],
            'gdrive_evidence_paths.*' => [
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! $this->isValidFetchedGdriveEvidencePath($value)) {
                        $fail('Path evidence Google Drive tidak valid atau tidak terdaftar di sesi Anda.');
                    }
                },
            ],
            'bukti_permintaan' => ['nullable', 'file', 'mimes:jpg,jpeg,jfif,png,gif,webp,bmp,svg,tif,tiff,avif,heic,heif,pdf'],
            'remove_bukti_permintaan' => ['nullable', 'boolean'],
        ];
    }

    private function isValidFetchedGdriveEvidencePath(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $normalized = str_replace('\\', '/', trim($value));
        if (
            $normalized === ''
            || str_contains($normalized, '..')
            || str_contains($normalized, "\0")
            || ! str_starts_with($normalized, 'evidence/')
        ) {
            return false;
        }

        $sessionPaths = $this->hasSession() ? $this->session()->get('gdrive_fetched_paths', []) : [];
        if (! is_array($sessionPaths) || ! in_array($normalized, $sessionPaths, true)) {
            return false;
        }

        return Storage::disk(ReportUploadService::DISK)->exists($normalized);
    }
}
