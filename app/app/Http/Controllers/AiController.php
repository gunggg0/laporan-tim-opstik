<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecommendDescriptionRequest;
use App\Services\AiDescriptionService;
use Illuminate\Http\JsonResponse;

class AiController extends Controller
{
    public function recommend(RecommendDescriptionRequest $request, AiDescriptionService $ai): JsonResponse
    {
        $validated = $request->validated();

        $result = $ai->suggest($validated['nama_pekerjaan'], [
            'jenis_rhk' => $validated['jenis_rhk'] ?? null,
            'jenis_pekerjaan' => $validated['jenis_pekerjaan'] ?? [],
            'lokasi' => $validated['lokasi'] ?? null,
            'lokasi_detail' => $validated['lokasi_detail'] ?? null,
            'user_id' => $request->user()?->id,
            'variant' => (int) ($validated['variant'] ?? 0),
            'exclude_texts' => $validated['exclude_texts'] ?? [],
        ]);

        return response()->json($result);
    }
}
