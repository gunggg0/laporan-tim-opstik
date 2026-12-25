@extends('layouts.app')

@section('title', 'Dashboard Analitik')
@section('page-title', 'Dashboard Analitik OpsTIK')

@section('content')
<div class="space-y-5">
    <!-- Filter Bar -->
    <form method="GET" action="{{ route('dashboard.index') }}" class="opstik-card p-4 sm:p-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Bulan</label>
                <select name="bulan" class="opstik-input">
                    <option value="0" {{ (int)($filters['bulan'] ?? 0) === 0 ? 'selected' : '' }}>Semua Bulan</option>
                    @foreach ($bulanOptions as $num => $name)
                        <option value="{{ $num }}" {{ (int)($filters['bulan'] ?? 0) === (int)$num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tahun</label>
                <select name="tahun" class="opstik-input">
                    @foreach ($tahunOptions as $yr)
                        <option value="{{ $yr }}" {{ (int)($filters['tahun'] ?? now()->year) === (int)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Lokasi</label>
                <select name="lokasi" class="opstik-input">
                    <option value="">Semua Lokasi</option>
                    @foreach ($lokasiOptions as $lok)
                        <option value="{{ $lok }}" {{ strcasecmp($filters['lokasi'] ?? '', $lok) === 0 ? 'selected' : '' }}>{{ $lok }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Jenis RHK</label>
                <select name="jenis_rhk" class="opstik-input">
                    <option value="">Semua RHK</option>
                    @foreach ($jenisRhkOptions as $rhk)
                        <option value="{{ $rhk }}" {{ ($filters['jenis_rhk'] ?? '') === $rhk ? 'selected' : '' }}>{{ $rhk }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Visibilitas</label>
                <select name="visibility" class="opstik-input">
                    <option value="all" {{ ($filters['visibility'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="team" {{ ($filters['visibility'] ?? '') === 'team' ? 'selected' : '' }}>Tim Opstik</option>
                    <option value="private" {{ ($filters['visibility'] ?? '') === 'private' ? 'selected' : '' }}>Private Saya</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard.index') }}" class="opstik-btn-outline flex-1">Reset</a>
                <button type="submit" class="opstik-btn-primary flex-1">Terapkan</button>
            </div>
        </div>
    </form>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="opstik-card p-5 border-t-4 border-t-[#14101A] dark:border-t-[#B0B8D4]">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Total Laporan</div>
            <div class="font-display mt-2 text-3xl font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA] tabular-nums">{{ $kpis['total'] ?? 0 }}</div>
        </div>

        <div class="opstik-card p-5 border-t-4 border-t-[#6B0F1A] dark:border-t-[#C43A5B]">
            <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#F08FA6]">Laporan Tim</div>
            <div class="font-display mt-2 text-3xl font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA] tabular-nums">{{ $kpis['team'] ?? 0 }}</div>
        </div>

        <div class="opstik-card p-5 border-t-4 border-t-[#420B21] dark:border-t-[#8C1B3A]">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Laporan Private Saya</div>
            <div class="font-display mt-2 text-3xl font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA] tabular-nums">{{ $kpis['private_mine'] ?? 0 }}</div>
        </div>

        <div class="opstik-card p-5 border-t-4 border-t-[#8C1B3A]">
            <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Bulan Ini</div>
            <div class="mt-2 flex flex-wrap items-baseline justify-between gap-2">
                <span class="font-display text-3xl font-bold tracking-tight text-[#14101A] dark:text-[#F1F3FA] tabular-nums">{{ $kpis['current_month'] ?? 0 }}</span>
                <span class="text-xs px-2.5 py-0.5 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 text-[#6B0F1A] dark:text-[#F8C6D3] font-semibold tabular-nums">
                    Filter: {{ $kpis['filtered_total'] ?? 0 }}
                </span>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="grid lg:grid-cols-12 gap-5">
        <!-- Monthly Bar Chart -->
        <div class="lg:col-span-7 opstik-card p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Tren Tahun {{ $filters['tahun'] ?? now()->year }}</div>
                    <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Rekap Laporan per Bulan</h2>
                </div>
            </div>
            <div class="h-72 relative">
                <canvas id="bulanChart"></canvas>
            </div>
        </div>

        <!-- Lokasi Doughnut Chart -->
        <div class="lg:col-span-5 opstik-card p-5 sm:p-6">
            <div class="mb-4">
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Sebaran Lokasi</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Laporan per Lokasi</h2>
            </div>
            <div class="h-72 relative">
                <canvas id="lokasiChart"></canvas>
            </div>
        </div>

        <!-- Jenis Pekerjaan Horizontal Bar -->
        <div class="lg:col-span-7 opstik-card p-5 sm:p-6">
            <div class="mb-4">
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Tipe Kerjaan</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Sebaran Jenis Pekerjaan</h2>
            </div>
            <div class="h-80 relative">
                <canvas id="chartJenis"></canvas>
            </div>
        </div>

        <!-- Jenis RHK Polar Area Chart -->
        <div class="lg:col-span-5 opstik-card p-5 sm:p-6">
            <div class="mb-4">
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Rencana Hasil Kerja</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Porsi Jenis RHK</h2>
            </div>
            <div class="h-80 relative">
                <canvas id="rhkChart"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const libs = window.OpstikLibs;
    if (!libs || !libs.Chart) return;

    const Chart = libs.Chart;
    const chartsData = @json($charts);

    const chartInstances = [];

    function getThemeTokens() {
        const isDark = document.documentElement.classList.contains('dark');
        return {
            isDark,
            text: isDark ? '#F1F3FA' : '#14101A',
            mutedText: isDark ? '#C8CEE6' : '#5C546A',
            grid: isDark ? 'rgba(176, 184, 212, 0.14)' : '#EFEBF4',
            surfaceBorder: isDark ? '#1B2138' : '#FFFFFF',
            barPrimary: isDark ? '#B92B4F' : '#8C1B3A',
            barPrimaryHover: isDark ? '#E24B6E' : '#420B21',
            barSecondary: isDark ? '#5A6B9C' : '#1E1928',
            barSecondaryHover: isDark ? '#B92B4F' : '#6B0F1A',
            emptySlice: isDark ? '#2F385C' : '#E6E0EB',
            palette: isDark
                ? ['#C43A5B', '#5A6B9C', '#8C1B3A', '#3B4A78', '#E24B6E', '#7F91C4', '#420B21', '#B92B4F']
                : ['#6B0F1A', '#1E1928', '#8C1B3A', '#5C546A', '#420B21', '#7E6D9F', '#D4CADF', '#A82443'],
        };
    }

    function destroyCharts() {
        while (chartInstances.length) {
            const ch = chartInstances.pop();
            ch?.destroy();
        }
    }

    function buildCharts() {
        destroyCharts();
        const theme = getThemeTokens();

        Chart.defaults.font.family = "'DM Sans', system-ui, sans-serif";
        Chart.defaults.color = theme.mutedText;

        // 1. Bulan Bar Chart
        const bulanCtx = document.getElementById('bulanChart');
        if (bulanCtx) {
            const bulanValues = (chartsData.bulan?.data || []).map(v => Number(v) || 0);
            const maxBulan = bulanValues.length ? Math.max(...bulanValues) : 0;

            chartInstances.push(new Chart(bulanCtx, {
                type: 'bar',
                data: {
                    labels: chartsData.bulan?.labels || [],
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: bulanValues,
                        backgroundColor: theme.barPrimary,
                        hoverBackgroundColor: theme.barPrimaryHover,
                        borderRadius: 8,
                        maxBarThickness: 32,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: {
                        padding: { top: 28, right: 8 },
                    },
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            anchor: 'end',
                            align: 'top',
                            offset: 2,
                            clamp: true,
                            color: theme.text,
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            formatter: val => (val > 0 ? val : ''),
                        },
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grace: '20%',
                            suggestedMax: Math.max(4, Math.ceil(maxBulan * 1.25)),
                            ticks: { precision: 0, color: theme.mutedText },
                            grid: { color: theme.grid },
                        },
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11 }, color: theme.mutedText },
                        },
                    },
                },
            }));
        }

        // 2. Jenis Pekerjaan Horizontal Bar
        const jenisCtx = document.getElementById('chartJenis');
        if (jenisCtx) {
            const jLabels = chartsData.jenis_pekerjaan?.labels || [];
            const jData = chartsData.jenis_pekerjaan?.data || [];
            const jTotal = jData.reduce((a, b) => a + b, 0);

            chartInstances.push(new Chart(jenisCtx, {
                type: 'bar',
                data: {
                    labels: jLabels,
                    datasets: [{
                        label: 'Jumlah',
                        data: jData,
                        backgroundColor: theme.barSecondary,
                        hoverBackgroundColor: theme.barSecondaryHover,
                        borderRadius: 8,
                        barThickness: 22,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: { left: 16, right: 64 } },
                    plugins: {
                        legend: { display: false },
                        datalabels: {
                            anchor: 'end',
                            align: 'right',
                            color: theme.text,
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            formatter: val => {
                                const pct = jTotal > 0 ? Math.round((val / jTotal) * 100) : 0;
                                return `${val} (${pct}%)`;
                            },
                        },
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, color: theme.mutedText }, grid: { color: theme.grid } },
                        y: {
                            grid: { display: false },
                            ticks: {
                                padding: 6,
                                font: { size: 11 },
                                color: theme.mutedText,
                                callback: function (value) {
                                    const label = String(this.getLabelForValue(value) || '');
                                    if (label.length <= 24) return label;
                                    const words = label.split(' ');
                                    const lines = [];
                                    let line = '';
                                    words.forEach(word => {
                                        const candidate = line ? `${line} ${word}` : word;
                                        if (candidate.length > 24 && line) {
                                            lines.push(line);
                                            line = word;
                                        } else {
                                            line = candidate;
                                        }
                                    });
                                    if (line) lines.push(line);
                                    return lines;
                                },
                            },
                        },
                    },
                },
            }));
        }

        // 3. Lokasi Doughnut Chart
        const lokasiCtx = document.getElementById('lokasiChart');
        if (lokasiCtx) {
            const lLabels = chartsData.lokasi?.labels || [];
            const lValues = chartsData.lokasi?.data || [];
            const lTotal = lValues.reduce((a, b) => a + b, 0);

            chartInstances.push(new Chart(lokasiCtx, {
                type: 'doughnut',
                data: {
                    labels: lLabels.length ? lLabels : ['Belum ada data nih'],
                    datasets: [{
                        data: lValues.length ? lValues : [1],
                        backgroundColor: lValues.length ? theme.palette : [theme.emptySlice],
                        borderColor: theme.surfaceBorder,
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '56%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                padding: 14,
                                color: theme.mutedText,
                                font: { size: 11, family: "'DM Sans', sans-serif" },
                            },
                        },
                        datalabels: {
                            color: '#FFFFFF',
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            formatter: (val) => {
                                if (!lValues.length || lTotal === 0) return '';
                                const pct = Math.round((val / lTotal) * 100);
                                return pct >= 6 ? `${val} (${pct}%)` : '';
                            },
                        },
                    },
                },
            }));
        }

        // 4. Jenis RHK Polar Area Chart
        const rhkCtx = document.getElementById('rhkChart');
        if (rhkCtx) {
            const rLabels = chartsData.jenis_rhk?.labels || [];
            const rValues = chartsData.jenis_rhk?.data || [];
            const rTotal = rValues.reduce((a, b) => a + b, 0);

            chartInstances.push(new Chart(rhkCtx, {
                type: 'polarArea',
                data: {
                    labels: rLabels.length ? rLabels : ['Belum ada data nih'],
                    datasets: [{
                        data: rValues.length ? rValues : [1],
                        backgroundColor: rValues.length ? theme.palette : [theme.emptySlice],
                        borderColor: theme.surfaceBorder,
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        r: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0,
                                backdropColor: 'transparent',
                                color: theme.mutedText,
                                font: { size: 10 },
                            },
                            grid: { color: theme.grid },
                            angleLines: { display: true, color: theme.grid },
                        },
                    },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 12,
                                padding: 14,
                                color: theme.mutedText,
                                font: { size: 11, family: "'DM Sans', sans-serif" },
                            },
                        },
                        datalabels: {
                            color: '#FFFFFF',
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            formatter: (val) => {
                                if (!rValues.length || rTotal === 0 || val <= 0) return '';
                                const pct = Math.round((val / rTotal) * 100);
                                return pct >= 6 ? `${val} (${pct}%)` : '';
                            },
                        },
                    },
                },
            }));
        }
    }

    buildCharts();
    window.addEventListener('opstik:theme-changed', buildCharts);
});
</script>
@endpush
