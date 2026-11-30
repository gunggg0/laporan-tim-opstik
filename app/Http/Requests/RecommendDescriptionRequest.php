<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecommendDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'nama_pekerjaan' => ['required', 'string', 'min:2', 'max:255'],
            'jenis_rhk' => ['nullable', 'string', 'max:50'],
            'jenis_pekerjaan' => ['nullable'],
            'lokasi' => ['nullable', 'string', 'max:100'],
            'lokasi_detail' => ['nullable', 'string', 'max:255'],
            'variant' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'exclude_texts' => ['nullable', 'array'],
            'exclude_texts.*' => ['string'],
        ];
    }
}
