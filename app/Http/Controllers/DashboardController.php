<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Services\MasterDataService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $currentYear = now()->year;

        $bulan = (int) $request->input('bulan', 0);
        $tahun = (int) $request->input('tahun', $currentYear);
        $lokasi = trim((string) $request->input('lokasi', ''));
        $jenisRhk = trim((string) $request->input('jenis_rhk', ''));
        $visibility = trim((string) $request->input('visibility', 'all'));

        $visibleBase = Laporan::query()->visibleTo($user);

        // Year-scoped query (used for monthly bar chart)
        $yearQuery = Laporan::query()->visibleTo($user)
            ->whereYear('tanggal_mulai', $tahun);

        $this->applyCommonFilters($yearQuery, $user->id, $visibility, $lokasi, $jenisRhk);

        // Full filtered query (with optional bulan filter)
        $filteredQuery = clone $yearQuery;
        if ($bulan >= 1 && $bulan <= 12) {
            $filteredQuery->whereMonth('tanggal_mulai', $bulan);
        }

        $yearReports = $yearQuery->get(['id', 'tanggal_mulai']);
        $filteredReports = $filteredQuery->get([
            'id', 'user_id', 'visibility', 'tanggal_mulai', 'lokasi', 'jenis_rhk', 'jenis_pekerjaan',
        ]);

        // 1. Monthly chart (12 months)
        $bulanMap = config('opstik.bulan', [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ]);
        $monthlyCounts = array_fill(1, 12, 0);
        foreach ($yearReports as $row) {
            if ($row->tanggal_mulai) {
                $m = (int) $row->tanggal_mulai->format('n');
                if (isset($monthlyCounts[$m])) {
                    $monthlyCounts[$m]++;
                }
            }
        }

        // 2. Jenis Pekerjaan horizontal bar chart (merge legacy & canonical casing)
        $canonicalJenis = [];
        foreach (MasterDataService::options('jenis_pekerjaan') as $jp) {
            $canonicalJenis[mb_strtolower(trim((string) $jp))] = (string) $jp;
        }
        $canonicalJenis['support jaringan(hanya pasang jaringan)'] = 'Supporting Jaringan dan Perangkat TIK';
        $jenisCounts = [];
        foreach ($filteredReports as $row) {
            $items = is_array($row->jenis_pekerjaan) ? $row->jenis_pekerjaan : [];
            foreach ($items as $item) {
                $raw = trim((string) $item);
                if ($raw !== '') {
                    $label = $canonicalJenis[mb_strtolower($raw)] ?? $raw;
                    $jenisCounts[$label] = ($jenisCounts[$label] ?? 0) + 1;
                }
            }
        }
        arsort($jenisCounts);

        // 3. Lokasi pie chart
        $lokasiCounts = [];
        foreach ($filteredReports as $row) {
            $label = trim((string) $row->lokasi);
            $key = $label !== '' ? $label : 'Lainnya';
            $lokasiCounts[$key] = ($lokasiCounts[$key] ?? 0) + 1;
        }

        // 4. Jenis RHK pie chart
        $rhkCounts = [];
        foreach ($filteredReports as $row) {
            $label = trim((string) ($row->jenis_rhk ?? ''));
            $key = $label !== '' ? $label : 'Tanpa RHK (Private)';
            $rhkCounts[$key] = ($rhkCounts[$key] ?? 0) + 1;
        }

        $kpis = [
            'total' => (clone $visibleBase)->count(),
            'team' => (clone $visibleBase)->team()->count(),
            'private_mine' => (clone $visibleBase)->privateFor($user)->count(),
            'current_month' => (clone $visibleBase)
                ->whereYear('tanggal_mulai', $currentYear)
                ->whereMonth('tanggal_mulai', now()->month)
                ->count(),
            'filtered_total' => $filteredReports->count(),
        ];

        $charts = [
            'bulan' => [
                'labels' => array_values($bulanMap),
                'data' => array_values($monthlyCounts),
            ],
            'jenis_pekerjaan' => [
                'labels' => array_keys($jenisCounts),
                'data' => array_values($jenisCounts),
            ],
            'lokasi' => [
                'labels' => array_keys($lokasiCounts),
                'data' => array_values($lokasiCounts),
            ],
            'jenis_rhk' => [
                'labels' => array_keys($rhkCounts),
                'data' => array_values($rhkCounts),
            ],
        ];

        return view('dashboard.index', [
            'filters' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'lokasi' => $lokasi,
                'jenis_rhk' => $jenisRhk,
                'visibility' => $visibility,
            ],
            'kpis' => $kpis,
            'charts' => $charts,
            'lokasiOptions' => MasterDataService::options('lokasi'),
            'jenisRhkOptions' => MasterDataService::options('jenis_rhk'),
            'bulanOptions' => $bulanMap,
            'tahunOptions' => range($currentYear, $currentYear - 5),
        ]);
    }

    private function applyCommonFilters(
        \Illuminate\Database\Eloquent\Builder $query,
        int $userId,
        string $visibility,
        string $lokasi,
        string $jenisRhk
    ): void {
        if ($visibility === 'team') {
            $query->where('visibility', 'team');
        } elseif ($visibility === 'private') {
            $query->where('visibility', 'private')->where('user_id', $userId);
        }

        if ($lokasi !== '') {
            $query->whereRaw('LOWER(lokasi) = ?', [mb_strtolower($lokasi)]);
        }

        if ($jenisRhk !== '') {
            $query->where('jenis_rhk', $jenisRhk);
        }
    }
}
