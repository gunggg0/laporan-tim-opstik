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
            <div class="h-80 relative">
                <canvas id="bulanChart"></canvas>
            </div>
        </div>

        <!-- Lokasi Pie Chart -->
        <div class="lg:col-span-5 opstik-card p-5 sm:p-6">
            <div class="mb-4">
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Sebaran Lokasi</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Laporan per Lokasi</h2>
            </div>
            <div class="h-80 relative">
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

    function hexToRgb(hex) {
        const normalized = String(hex || '').replace('#', '').trim();
        const full = normalized.length === 3
            ? normalized.split('').map(c => c + c).join('')
            : normalized;
        if (full.length !== 6) return { r: 140, g: 27, b: 58 };
        const intVal = parseInt(full, 16);
        return {
            r: (intVal >> 16) & 255,
            g: (intVal >> 8) & 255,
            b: intVal & 255,
        };
    }

    function hexToRgba(hex, alpha = 1) {
        const { r, g, b } = hexToRgb(hex);
        return `rgba(${r}, ${g}, ${b}, ${alpha})`;
    }

    function adjustHex(hex, amount) {
        const { r, g, b } = hexToRgb(hex);
        const clamp = v => Math.max(0, Math.min(255, Math.round(v)));
        const toHex = v => clamp(v).toString(16).padStart(2, '0');
        return `#${toHex(r + amount)}${toHex(g + amount)}${toHex(b + amount)}`;
    }

    function getRelativeLuminance(rgb) {
        const toLinear = channel => {
            const c = channel / 255;
            return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * toLinear(rgb.r) + 0.7152 * toLinear(rgb.g) + 0.0722 * toLinear(rgb.b);
    }

    /** Pick whichever label ink (#14101A or #FFFFFF) yields higher WCAG contrast on the rendered fill. */
    function getReadableLabelColor(bgHex, surfaceHex = null, alpha = 1) {
        const fg = hexToRgb(bgHex);
        const blended = (surfaceHex && alpha < 1)
            ? (() => {
                const bg = hexToRgb(surfaceHex);
                return {
                    r: fg.r * alpha + bg.r * (1 - alpha),
                    g: fg.g * alpha + bg.g * (1 - alpha),
                    b: fg.b * alpha + bg.b * (1 - alpha),
                };
            })()
            : fg;
        const lum = getRelativeLuminance(blended);
        const contrastWhite = 1.05 / (lum + 0.05);
        const contrastDark = (lum + 0.05) / (0.011 + 0.05);
        return contrastDark >= contrastWhite ? '#14101A' : '#FFFFFF';
    }

    function pickPaletteColors(count, palette) {
        const out = [];
        for (let i = 0; i < count; i++) {
            out.push(palette[i % palette.length]);
        }
        return out;
    }

    function formatPercent(val, total) {
        if (total <= 0 || val <= 0) return '0%';
        const pct = (val / total) * 100;
        if (pct < 0.1) return '<0.1%';
        if (pct < 1) return `${pct.toFixed(1)}%`;
        return `${Math.round(pct)}%`;
    }

    function buildCategoricalLegendLabels(chart, values, total, theme) {
        const type = chart.config.type;
        const baseGen = Chart.overrides?.[type]?.plugins?.legend?.labels?.generateLabels
            || Chart.defaults?.plugins?.legend?.labels?.generateLabels;

        if (typeof baseGen === 'function') {
            const items = baseGen(chart) || [];
            return items.map((item) => {
                const idx = item.index;
                const val = Number(values[idx] ?? 0);
                const suffix = values.length && total > 0
                    ? `: ${val} (${formatPercent(val, total)})`
                    : '';
                return {
                    ...item,
                    fontColor: theme.mutedText,
                    text: `${item.text}${suffix}`,
                };
            });
        }

        const labels = chart.data?.labels || [];
        const ds = chart.data?.datasets?.[0] || {};
        const bgColors = Array.isArray(ds.backgroundColor) ? ds.backgroundColor : [];
        return labels.map((label, i) => {
            const val = Number(values[i] ?? 0);
            const suffix = values.length && total > 0
                ? `: ${val} (${formatPercent(val, total)})`
                : '';
            return {
                text: `${label}${suffix}`,
                fillStyle: bgColors[i] || ds.backgroundColor || theme.emptySlice,
                strokeStyle: theme.surfaceBorder,
                lineWidth: 1.5,
                fontColor: theme.mutedText,
                hidden: typeof chart.getDataVisibility === 'function' ? !chart.getDataVisibility(i) : false,
                index: i,
            };
        });
    }

    function buildTooltipOptions(theme, labelCallback) {
        return {
            backgroundColor: theme.tooltipBg,
            titleColor: theme.tooltipText,
            bodyColor: theme.tooltipText,
            borderColor: theme.tooltipBorder,
            borderWidth: 1,
            padding: 10,
            cornerRadius: 10,
            displayColors: true,
            boxPadding: 4,
            callbacks: {
                label: labelCallback,
            },
        };
    }

    function getThemeTokens() {
        const isDark = document.documentElement.classList.contains('dark');
        return {
            isDark,
            text: isDark ? '#F1F3FA' : '#14101A',
            mutedText: isDark ? '#C8CEE6' : '#5C546A',
            grid: isDark ? 'rgba(176, 184, 212, 0.14)' : '#EFEBF4',
            surfaceBorder: isDark ? '#1B2138' : '#FFFFFF',
            tooltipBg: isDark ? '#13182E' : '#14101A',
            tooltipText: '#F1F3FA',
            tooltipBorder: isDark ? '#36416B' : '#2E263D',
            barPrimary: isDark ? '#C95270' : '#8C1B3A',
            barPrimaryHover: isDark ? '#DF748E' : '#6B0F1A',
            emptySlice: isDark ? '#2F385C' : '#E6E0EB',
            palette: isDark
                ? [
                    '#D96B84', // Soft Rose Crimson
                    '#56AEB0', // Calm Seafoam Teal
                    '#DFA26B', // Warm Sand Ochre
                    '#8196CF', // Soft Periwinkle Indigo
                    '#7BB884', // Calm Sage Moss
                    '#C984AD', // Dusty Orchid Plum
                    '#63ADD1', // Soft Sky Slate
                    '#D6B563', // Muted Warm Gold
                    '#A08BC7', // Soft Lavender Slate
                    '#E0867D', // Soft Coral Sand
                ]
                : [
                    '#8C1B3A', // Signature Maroon
                    '#1F6E78', // Deep Sea Teal
                    '#B5652A', // Warm Terracotta
                    '#46588D', // Indigo Slate
                    '#4B7F52', // Sage Moss
                    '#9E4770', // Dusty Berry Plum
                    '#2F7FA3', // Calm Sky Slate
                    '#9E7022', // Muted Honey Ochre
                    '#68568C', // Soft Violet Slate
                    '#B84F4A', // Warm Muted Coral
                ],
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
                        tooltip: buildTooltipOptions(theme, (ctx) => {
                            const val = Number(ctx.parsed?.y ?? 0);
                            return ` ${ctx.dataset.label}: ${val} laporan`;
                        }),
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
            const jData = (chartsData.jenis_pekerjaan?.data || []).map(v => Number(v) || 0);
            const jTotal = jData.reduce((a, b) => a + b, 0);
            const jColors = pickPaletteColors(jLabels.length, theme.palette);
            const jHoverColors = jColors.map(c => adjustHex(c, theme.isDark ? 16 : -16));

            chartInstances.push(new Chart(jenisCtx, {
                type: 'bar',
                data: {
                    labels: jLabels,
                    datasets: [{
                        label: 'Jumlah',
                        data: jData,
                        backgroundColor: jColors,
                        hoverBackgroundColor: jHoverColors,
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
                        tooltip: buildTooltipOptions(theme, (ctx) => {
                            const val = Number(ctx.parsed?.x ?? 0);
                            return ` ${ctx.label}: ${val} (${formatPercent(val, jTotal)})`;
                        }),
                        datalabels: {
                            anchor: 'end',
                            align: 'right',
                            color: theme.text,
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            formatter: val => `${val} (${formatPercent(val, jTotal)})`,
                        },
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grace: '16%',
                            ticks: { precision: 0, color: theme.mutedText },
                            grid: { color: theme.grid },
                        },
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

        // 3. Lokasi Pie Chart (Full Circle)
        const lokasiCtx = document.getElementById('lokasiChart');
        if (lokasiCtx) {
            const lLabels = chartsData.lokasi?.labels || [];
            const lValues = (chartsData.lokasi?.data || []).map(v => Number(v) || 0);
            const lTotal = lValues.reduce((a, b) => a + b, 0);
            const hasLokasiData = lValues.length > 0 && lTotal > 0;
            const lColors = hasLokasiData ? pickPaletteColors(lValues.length, theme.palette) : [theme.emptySlice];
            const lHoverColors = hasLokasiData
                ? lColors.map(c => adjustHex(c, theme.isDark ? 14 : -14))
                : [theme.emptySlice];

            chartInstances.push(new Chart(lokasiCtx, {
                type: 'pie',
                data: {
                    labels: hasLokasiData ? lLabels : ['Belum ada data nih'],
                    datasets: [{
                        data: hasLokasiData ? lValues : [1],
                        backgroundColor: lColors,
                        hoverBackgroundColor: lHoverColors,
                        borderColor: theme.surfaceBorder,
                        borderWidth: 1.5,
                        hoverOffset: hasLokasiData ? 8 : 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: 8 },
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                boxWidth: 10,
                                boxHeight: 10,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 12,
                                color: theme.mutedText,
                                font: { size: 11, family: "'DM Sans', sans-serif" },
                                generateLabels: (chart) => buildCategoricalLegendLabels(chart, hasLokasiData ? lValues : [], lTotal, theme),
                            },
                        },
                        tooltip: buildTooltipOptions(theme, (ctx) => {
                            if (!hasLokasiData) return ' Belum ada data';
                            const val = Number(ctx.parsed ?? 0);
                            return ` ${ctx.label}: ${val} laporan (${formatPercent(val, lTotal)})`;
                        }),
                        datalabels: {
                            color: (ctx) => {
                                if (!hasLokasiData) return theme.mutedText;
                                const bg = lColors[ctx.dataIndex] || theme.emptySlice;
                                return getReadableLabelColor(bg);
                            },
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            textAlign: 'center',
                            formatter: (val) => {
                                if (!hasLokasiData || val <= 0) return '';
                                const pct = (val / lTotal) * 100;
                                return pct >= 5 ? `${val} (${formatPercent(val, lTotal)})` : '';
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
            const rValues = (chartsData.jenis_rhk?.data || []).map(v => Number(v) || 0);
            const rTotal = rValues.reduce((a, b) => a + b, 0);
            const hasRhkData = rValues.length > 0 && rTotal > 0;
            const rFillAlpha = theme.isDark ? 0.78 : 0.76;
            const rBaseColors = hasRhkData ? pickPaletteColors(rValues.length, theme.palette) : [theme.emptySlice];
            const rBgColors = hasRhkData ? rBaseColors.map(c => hexToRgba(c, rFillAlpha)) : [theme.emptySlice];
            const rHoverBgColors = hasRhkData ? rBaseColors.map(c => hexToRgba(c, 0.94)) : [theme.emptySlice];
            const rBorderColors = hasRhkData ? rBaseColors : [theme.surfaceBorder];

            chartInstances.push(new Chart(rhkCtx, {
                type: 'polarArea',
                data: {
                    labels: hasRhkData ? rLabels : ['Belum ada data nih'],
                    datasets: [{
                        data: hasRhkData ? rValues : [1],
                        backgroundColor: rBgColors,
                        hoverBackgroundColor: rHoverBgColors,
                        borderColor: rBorderColors,
                        borderWidth: 1.5,
                        hoverBorderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    layout: { padding: 8 },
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
                                boxWidth: 10,
                                boxHeight: 10,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 12,
                                color: theme.mutedText,
                                font: { size: 11, family: "'DM Sans', sans-serif" },
                                generateLabels: (chart) => buildCategoricalLegendLabels(chart, hasRhkData ? rValues : [], rTotal, theme),
                            },
                        },
                        tooltip: buildTooltipOptions(theme, (ctx) => {
                            if (!hasRhkData) return ' Belum ada data';
                            const val = Number(ctx.parsed?.r ?? ctx.raw ?? 0);
                            return ` ${ctx.label}: ${val} laporan (${formatPercent(val, rTotal)})`;
                        }),
                        datalabels: {
                            color: (ctx) => {
                                if (!hasRhkData) return theme.mutedText;
                                const bg = rBaseColors[ctx.dataIndex] || theme.emptySlice;
                                return getReadableLabelColor(bg, theme.surfaceBorder, rFillAlpha);
                            },
                            font: { family: "'DM Sans', sans-serif", weight: 'bold', size: 11 },
                            formatter: (val) => {
                                if (!hasRhkData || val <= 0) return '';
                                const pct = (val / rTotal) * 100;
                                return pct >= 5 ? `${val} (${formatPercent(val, rTotal)})` : '';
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
