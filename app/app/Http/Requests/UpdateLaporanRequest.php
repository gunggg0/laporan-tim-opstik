<?php

namespace App\Http\Requests;

use App\Models\Laporan;
use App\Services\ReportUploadService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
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
        return [
            'visibility' => ['required', 'string', Rule::in(config('opstik.visibility', ['team', 'private']))],
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['required', 'string', Rule::in(config('opstik.lokasi', ['Mersela', 'Salemba', 'Luar Gedung']))],
            'lokasi_detail' => ['nullable', 'string', 'max:255'],
            'pic' => ['nullable', 'string', 'max:255'],
            'jenis_rhk' => [
                Rule::requiredIf(fn (): bool => $this->input('visibility', 'team') === 'team'),
                'nullable',
                'string',
                Rule::in(config('opstik.jenis_rhk', ['Supporting', 'Troubleshooting', 'Relayout Jaringan'])),
            ],
            'jenis_pekerjaan' => ['nullable', 'array'],
            'jenis_pekerjaan.*' => ['string', Rule::in(config('opstik.jenis_pekerjaan', []))],
            'uraian' => ['required', 'string'],
            'tim' => ['nullable', 'array'],
            'tim.*' => ['string', Rule::in(config('opstik.tim', []))],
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
            'bukti_permintaan' => ['nullable', 'file', 'mimes:jpg,jpeg,jfif,png,gif,webp,bmp,svg,tif,tiff,avif,heic,heif,pdf'],
            'remove_bukti_permintaan' => ['nullable', 'boolean'],
        ];
    }
}
