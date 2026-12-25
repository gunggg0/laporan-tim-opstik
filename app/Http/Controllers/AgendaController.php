<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgendaRequest;
use App\Models\Agenda;
use App\Models\Laporan;
use App\Services\MasterDataService;
use App\Services\ReportUploadService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        return view('agenda.index', [
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'timOptions' => MasterDataService::options('tim'),
            'timeSlots' => config('opstik.time_slots', []),
            'canManageAgendas' => $request->user()->canManageAgendas(),
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        $user = $request->user();
        $start = $request->query('start');
        $end = $request->query('end');

        $agendaQuery = Agenda::query();
        $laporanQuery = Laporan::query()->visibleTo($user);

        if (is_string($start) && $start !== '' && is_string($end) && $end !== '') {
            $rangeStart = Carbon::parse($start)->toDateString();
            $rangeEnd = Carbon::parse($end)->toDateString();

            $agendaQuery->where(function ($q) use ($rangeStart, $rangeEnd): void {
                $q->whereDate('tanggal_mulai', '<=', $rangeEnd)
                    ->where(function ($sub) use ($rangeStart): void {
                        $sub->whereDate('tanggal_selesai', '>=', $rangeStart)
                            ->orWhere(function ($nullEnd) use ($rangeStart): void {
                                $nullEnd->whereNull('tanggal_selesai')
                                    ->whereDate('tanggal_mulai', '>=', $rangeStart);
                            });
                    });
            });

            $laporanQuery->where(function ($q) use ($rangeStart, $rangeEnd): void {
                $q->whereDate('tanggal_mulai', '<=', $rangeEnd)
                    ->where(function ($sub) use ($rangeStart): void {
                        $sub->whereDate('tanggal_selesai', '>=', $rangeStart)
                            ->orWhere(function ($nullEnd) use ($rangeStart): void {
                                $nullEnd->whereNull('tanggal_selesai')
                                    ->whereDate('tanggal_mulai', '>=', $rangeStart);
                            });
                    });
            });
        }

        $agendaEvents = $agendaQuery->orderBy('tanggal_mulai')->get()->map(function (Agenda $agenda): array {
            $endDate = ($agenda->tanggal_selesai ?? $agenda->tanggal_mulai)->copy()->addDay()->toDateString();

            return [
                'id' => 'agenda-'.$agenda->id,
                'entity_id' => $agenda->id,
                'type' => 'agenda',
                'visibility' => 'agenda',
                'title' => $agenda->title,
                'start' => $agenda->tanggal_mulai->toDateString(),
                'end' => $endDate,
                'allDay' => true,
                'backgroundColor' => '#8C1B3A',
                'borderColor' => '#6B0F1A',
                'textColor' => '#FFFFFF',
                'classNames' => ['opstik-fc-agenda'],
                'time' => $agenda->perkiraan_waktu ?: '00:00 - 00:00',
                'lokasi' => $agenda->fullLocation(),
                'uraian' => $agenda->uraian ?? '',
                'jenis_rhk' => $agenda->jenis_rhk,
            ];
        });

        $laporanEvents = $laporanQuery->orderBy('tanggal_mulai')->get()->map(function (Laporan $laporan): array {
            $endDate = ($laporan->tanggal_selesai ?? $laporan->tanggal_mulai)->copy()->addDay()->toDateString();
            $isPrivate = $laporan->isPrivate();

            return [
                'id' => 'laporan-'.$laporan->id,
                'entity_id' => $laporan->id,
                'type' => 'laporan',
                'visibility' => $laporan->visibility,
                'title' => $laporan->nama_pekerjaan,
                'start' => $laporan->tanggal_mulai->toDateString(),
                'end' => $endDate,
                'allDay' => true,
                'backgroundColor' => $isPrivate ? '#DE672F' : '#1E293B',
                'borderColor' => $isPrivate ? '#B84F1E' : '#0F172A',
                'textColor' => '#FFFFFF',
                'classNames' => [$isPrivate ? 'opstik-fc-private' : 'opstik-fc-team'],
                'time' => $isPrivate ? 'Private' : 'Tim Opstik',
                'lokasi' => $laporan->fullLocation(),
                'uraian' => $laporan->uraian ?? '',
                'jenis_rhk' => $laporan->jenis_rhk,
                'preview_url' => route('laporan.preview', ['id' => $laporan->id], false),
            ];
        });

        return response()->json(
            $agendaEvents->concat($laporanEvents)->values()
        );
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $dateParam = (string) $request->query('date', now()->toDateString());

        try {
            $targetDate = Carbon::parse($dateParam);
        } catch (\Throwable) {
            $targetDate = now();
        }

        $dateStr = $targetDate->toDateString();

        $agendas = Agenda::query()
            ->whereDate('tanggal_mulai', '<=', $dateStr)
            ->where(function ($q) use ($dateStr): void {
                $q->whereDate('tanggal_selesai', '>=', $dateStr)
                    ->orWhere(function ($sub) use ($dateStr): void {
                        $sub->whereNull('tanggal_selesai')
                            ->whereDate('tanggal_mulai', '=', $dateStr);
                    });
            })
            ->orderBy('perkiraan_waktu')
            ->get()
            ->map(fn (Agenda $agenda): array => [
                'id' => $agenda->id,
                'type' => 'agenda',
                'title' => $agenda->title,
                'time' => $agenda->perkiraan_waktu ?: '00:00 - 00:00',
                'lokasi' => $agenda->fullLocation(),
                'jenis_rhk' => $agenda->jenis_rhk,
                'uraian' => $agenda->uraianLines(),
            ]);

        $laporans = Laporan::query()
            ->visibleTo($user)
            ->whereDate('tanggal_mulai', '<=', $dateStr)
            ->where(function ($q) use ($dateStr): void {
                $q->whereDate('tanggal_selesai', '>=', $dateStr)
                    ->orWhere(function ($sub) use ($dateStr): void {
                        $sub->whereNull('tanggal_selesai')
                            ->whereDate('tanggal_mulai', '=', $dateStr);
                    });
            })
            ->orderByDesc('id')
            ->get()
            ->map(fn (Laporan $laporan): array => [
                'id' => $laporan->id,
                'type' => 'laporan',
                'visibility' => $laporan->visibility,
                'title' => $laporan->nama_pekerjaan,
                'lokasi' => $laporan->fullLocation(),
                'jenis_rhk' => $laporan->jenis_rhk,
                'uraian' => $laporan->uraianLines(),
                'preview_url' => route('laporan.preview', ['id' => $laporan->id], false),
            ]);

        $monthReports = Laporan::query()
            ->visibleTo($user)
            ->whereYear('tanggal_mulai', $targetDate->year)
            ->whereMonth('tanggal_mulai', $targetDate->month)
            ->get(['id', 'visibility', 'lokasi', 'jenis_rhk']);

        $totalKegiatan = $monthReports->count();
        $rhkCounts = [];
        $lokasiCounts = [];

        foreach ($monthReports as $report) {
            $rhkKey = ($report->jenis_rhk !== null && $report->jenis_rhk !== '') ? $report->jenis_rhk : 'Tanpa RHK';
            $rhkCounts[$rhkKey] = ($rhkCounts[$rhkKey] ?? 0) + 1;

            $locKey = $report->lokasi !== '' ? $report->lokasi : 'Lainnya';
            $lokasiCounts[$locKey] = ($lokasiCounts[$locKey] ?? 0) + 1;
        }

        $formatBreakdown = static function (array $counts, int $total): array {
            $items = [];
            foreach ($counts as $label => $count) {
                $items[] = [
                    'label' => $label,
                    'count' => $count,
                    'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
                ];
            }

            return $items;
        };

        return response()->json([
            'date' => $dateStr,
            'agendas' => $agendas->values(),
            'laporans' => $laporans->values(),
            'stats' => [
                'month_label' => (config('opstik.bulan')[$targetDate->month] ?? $targetDate->format('F')).' '.$targetDate->year,
                'total_kegiatan' => $totalKegiatan,
                'team_count' => $monthReports->where('visibility', 'team')->count(),
                'private_count' => $monthReports->where('visibility', 'private')->count(),
                'jenis_rhk' => $formatBreakdown($rhkCounts, $totalKegiatan),
                'lokasi' => $formatBreakdown($lokasiCounts, $totalKegiatan),
            ],
        ]);
    }

    public function show(Agenda $agenda): JsonResponse
    {
        $this->authorize('view', $agenda);

        $startTime = '';
        $endTime = '';
        if ($agenda->perkiraan_waktu && str_contains($agenda->perkiraan_waktu, '-')) {
            $parts = array_map('trim', explode('-', $agenda->perkiraan_waktu, 2));
            $startTime = $parts[0] ?? '';
            $endTime = $parts[1] ?? '';
        }

        return response()->json([
            'agenda' => [
                'id' => $agenda->id,
                'title' => $agenda->title,
                'tanggal_mulai' => $agenda->tanggal_mulai?->toDateString(),
                'tanggal_selesai' => $agenda->tanggal_selesai?->toDateString(),
                'lokasi' => $agenda->lokasi,
                'lokasi_detail' => $agenda->lokasi_detail,
                'jenis_rhk' => $agenda->jenis_rhk,
                'pic' => $agenda->pic,
                'tim' => $agenda->tim ?? [],
                'uraian' => $agenda->uraian,
                'perkiraan_waktu' => $agenda->perkiraan_waktu,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'evidence' => $agenda->evidence ?? [],
                'bukti_permintaan' => $agenda->bukti_permintaan,
            ],
        ]);
    }

    public function store(StoreAgendaRequest $request, ReportUploadService $uploader): JsonResponse
    {
        $validated = $request->validated();
        $isUpdate = ! empty($validated['id']);

        $agenda = $isUpdate
            ? Agenda::findOrFail((int) $validated['id'])
            : new Agenda(['user_id' => $request->user()->id]);

        if ($isUpdate) {
            $this->authorize('update', $agenda);
        } else {
            $this->authorize('create', Agenda::class);
        }

        $perkiraanWaktu = trim((string) ($validated['perkiraan_waktu'] ?? ''));
        if ($perkiraanWaktu === '' && (! empty($validated['start_time']) || ! empty($validated['end_time']))) {
            $startTime = trim((string) ($validated['start_time'] ?? '00:00'));
            $endTime = trim((string) ($validated['end_time'] ?? '00:00'));
            $perkiraanWaktu = "{$startTime} - {$endTime}";
        }

        $tanggalMulai = $validated['tanggal_mulai'];
        $tanggalSelesai = $validated['tanggal_selesai'] ?? $tanggalMulai;

        $evidence = $agenda->evidence ?? [];
        if ($request->hasFile('evidence')) {
            $newEvidence = $uploader->storeEvidence(
                $request->file('evidence', []),
                $tanggalMulai,
                'agenda'
            );
            $evidence = array_values(array_unique(array_merge(is_array($evidence) ? $evidence : [], $newEvidence)));
        }

        $buktiPath = $agenda->bukti_permintaan;
        if ($request->hasFile('bukti_permintaan')) {
            $buktiPath = $uploader->replaceBuktiPermintaan(
                $buktiPath,
                $request->file('bukti_permintaan'),
                $tanggalMulai,
                'agenda'
            );
        }

        $agenda->fill([
            'user_id' => $agenda->user_id ?? $request->user()->id,
            'title' => $validated['title'],
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'lokasi' => $validated['lokasi'] ?? null,
            'lokasi_detail' => $validated['lokasi_detail'] ?? null,
            'jenis_rhk' => $validated['jenis_rhk'] ?? null,
            'pic' => $validated['pic'] ?? null,
            'tim' => array_values($validated['tim'] ?? []),
            'uraian' => $validated['uraian'] ?? null,
            'perkiraan_waktu' => $perkiraanWaktu !== '' ? $perkiraanWaktu : null,
            'evidence' => $evidence,
            'bukti_permintaan' => $buktiPath,
        ]);
        $agenda->save();

        return response()->json([
            'success' => true,
            'message' => $isUpdate ? 'Agenda berhasil diperbarui.' : 'Agenda berhasil ditambahkan.',
            'agenda' => $agenda,
        ]);
    }

    public function destroy(Agenda $agenda, ReportUploadService $uploader): JsonResponse
    {
        $this->authorize('delete', $agenda);

        $uploader->deleteFiles($agenda->evidence ?? []);
        $uploader->deleteFile($agenda->bukti_permintaan);
        $agenda->delete();

        return response()->json([
            'success' => true,
            'message' => 'Agenda berhasil dihapus.',
        ]);
    }
}
