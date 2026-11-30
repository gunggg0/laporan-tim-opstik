<?php

namespace App\Http\Requests;

use App\Models\Agenda;
use App\Services\ReportUploadService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        $id = $this->input('id');
        if ($id) {
            $agenda = Agenda::find($id);

            return $agenda ? $user->can('update', $agenda) : false;
        }

        return $user->can('create', Agenda::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'integer', 'exists:agenda,id'],
            'title' => ['required', 'string', 'max:255'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'lokasi_detail' => ['nullable', 'string'],
            'jenis_rhk' => ['nullable', 'string', Rule::in(config('opstik.jenis_rhk', ['Supporting', 'Troubleshooting', 'Relayout Jaringan']))],
            'pic' => ['nullable', 'string', 'max:255'],
            'tim' => ['nullable', 'array'],
            'tim.*' => ['string'],
            'uraian' => ['nullable', 'string'],
            'perkiraan_waktu' => ['nullable', 'string', 'max:50'],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'evidence' => ['nullable', 'array'],
            'evidence.*' => [
                'file',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! ReportUploadService::isAllowedImageUpload($value)) {
                        $fail('Evidence harus berupa file gambar.');
                    }
                },
            ],
            'bukti_permintaan' => ['nullable', 'file', 'mimes:jpg,jpeg,jfif,png,gif,webp,bmp,svg,tif,tiff,avif,heic,heif,pdf'],
        ];
    }
}
