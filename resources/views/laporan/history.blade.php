@extends('layouts.app')

@section('title', 'History & Preview')
@section('page-title', 'History & Live Preview Laporan')

@section('content')
@php
    $authUser = auth()->user();
    $currentScope = $filters['scope'] ?? 'all';
    $scopeTabs = [
        'all' => ['label' => 'Semua', 'count' => $counts['all'] ?? 0],
        'team' => ['label' => 'Tim Opstik', 'count' => $counts['team'] ?? 0],
        'mine' => ['label' => 'Milik Saya', 'count' => $counts['mine'] ?? 0],
        'private' => ['label' => 'Private Saya', 'count' => $counts['private'] ?? 0],
    ];

    $previewItems = $laporans->map(function ($lap) use ($authUser) {
        $evidenceUrls = collect(is_array($lap->evidence) ? $lap->evidence : [])->map(function ($path) {
            return \App\Services\ReportUploadService::resolvePublicUrl($path);
        })->filter()->values()->all();

        return [
            'id' => $lap->id,
            'nama_pekerjaan' => $lap->nama_pekerjaan,
            'visibility' => $lap->visibility,
            'formatted_date' => $lap->formattedDate(),
            'tanggal_selesai' => $lap->tanggal_selesai ? $lap->tanggal_selesai->format('d/m/Y') : null,
            'lokasi' => $lap->fullLocation() ?: '-',
            'pic' => $lap->pic ?: '-',
            'jenis_rhk' => $lap->jenis_rhk ?: '-',
            'jenis_pekerjaan' => is_array($lap->jenis_pekerjaan) ? $lap->jenis_pekerjaan : [],
            'tim' => is_array($lap->tim) ? $lap->tim : [],
            'uraian_lines' => $lap->uraianLines(),
            'evidence' => $evidenceUrls,
            'owner' => $lap->user?->displayName() ?? $lap->user?->username ?? '-',
            'preview_url' => route('laporan.preview', ['id' => $lap->id], false),
            'download_url' => $authUser?->can('download', $lap) ? route('laporan.download', ['id' => $lap->id], false) : null,
            'edit_url' => $authUser?->can('update', $lap) ? route('laporan.edit', $lap, false) : null,
            'duplicate_url' => $authUser && !$authUser->isPimpinan() ? route('laporan.duplicate', $lap, false) : null,
        ];
    })->keyBy('id');
@endphp

<div class="space-y-5">
    <!-- Scope Tabs & Filter Row -->
    <div class="opstik-card p-4 sm:p-5">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3.5">
            <div class="inline-flex flex-wrap gap-1.5 p-1.5 rounded-2xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C] shrink-0">
                @foreach ($scopeTabs as $key => $tab)
                    <a href="{{ route('laporan.history', array_merge(request()->except('page'), ['scope' => $key])) }}"
                       class="min-h-[38px] inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold transition-all duration-300 {{ $currentScope === $key ? 'opstik-maroon-gradient text-white shadow-sm' : 'text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white' }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="text-[11px] px-2 py-0.5 rounded-lg {{ $currentScope === $key ? 'bg-white/20 text-white' : 'bg-white dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4]' }} tabular-nums">
                            {{ $tab['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('laporan.history') }}" class="grid grid-cols-1 sm:grid-cols-2 md:flex md:items-center gap-2.5">
                <input type="hidden" name="scope" value="{{ $currentScope }}">
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari riwayat di sini..." class="opstik-input md:w-48">
                <select name="bulan" class="opstik-input md:w-36">
                    <option value="">Semua Bulan</option>
                    @foreach ($bulanOptions as $num => $name)
                        <option value="{{ $num }}" {{ (string)($filters['bulan'] ?? '') === (string)$num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                <select name="tahun" class="opstik-input md:w-28">
                    <option value="">Semua Tahun</option>
                    @foreach ($tahunOptions as $yr)
                        <option value="{{ $yr }}" {{ (string)($filters['tahun'] ?? '') === (string)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
                <button type="submit" class="opstik-btn-primary shrink-0">Filter</button>
            </form>
        </div>
    </div>

    @if ($laporans->isEmpty())
        <div class="opstik-card p-12 text-center space-y-2">
            <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Belum ada riwayat laporan yang cocok nih</div>
            <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Coba ganti tab atau pilih bulan lain aja biar ketemu.</p>
        </div>
    @else
        <div class="grid lg:grid-cols-12 gap-5 items-start">
            <!-- Left Chronological Timeline List -->
            <div class="lg:col-span-5 space-y-3">
                @foreach ($laporans as $lap)
                    <button type="button"
                            data-history-id="{{ $lap->id }}"
                            class="history-item-btn w-full text-left opstik-card p-4 transition-all duration-300 hover:border-[#8C1B3A] cursor-pointer {{ $loop->first ? 'border-[#8C1B3A] ring-1 ring-[#8C1B3A] bg-[#F9EFF2]/50 dark:bg-[#8C1B3A]/15' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] tabular-nums">{{ $lap->formattedDate() }}</span>
                            @if ($lap->isPrivate())
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#252D4B] text-white text-[11px] font-semibold">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    Private
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/40 text-[#6B0F1A] dark:text-[#F8C6D3] text-[11px] font-semibold">
                                    Tim Opstik
                                </span>
                            @endif
                        </div>

                        <div class="mt-2 text-sm font-bold text-[#14101A] dark:text-[#F1F3FA] leading-snug">{{ $lap->nama_pekerjaan }}</div>

                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-[#5C546A] dark:text-[#B0B8D4]">
                            <span>{{ $lap->fullLocation() ?: '-' }}</span>
                            <span>&middot;</span>
                            <span>{{ $lap->jenis_rhk ?: 'RHK Opsional' }}</span>
                            <span>&middot;</span>
                            <span>{{ count((array) $lap->evidence) }} foto</span>
                        </div>
                    </button>
                @endforeach

                @if ($laporans->hasPages())
                    <div class="pt-2">
                        {{ $laporans->links() }}
                    </div>
                @endif
            </div>

            <!-- Right Sticky Live Preview Pane -->
            <div class="lg:col-span-7 lg:sticky lg:top-20 opstik-card overflow-hidden" id="historyLivePreview">
                <div class="px-5 py-4 opstik-maroon-gradient text-white flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span id="lpBadge" class="px-2.5 py-0.5 rounded-xl text-[11px] font-semibold bg-white/20 text-white">Tim Opstik</span>
                            <span id="lpOwnerHeader" class="text-xs text-white/80"></span>
                        </div>
                        <h3 id="lpTitle" class="font-display mt-1.5 text-base font-bold text-white leading-snug">-</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a id="lpEditLink" href="#" class="hidden px-3 py-1.5 rounded-xl border border-white/25 text-xs font-semibold text-white hover:bg-white/15 transition-colors">Edit</a>
                        <a id="lpDuplicateLink" href="#" class="hidden px-3 py-1.5 rounded-xl border border-white/25 text-xs font-semibold text-white hover:bg-white/15 transition-colors">Duplikat</a>
                        <a id="lpPreviewLink" href="#" class="px-3 py-1.5 rounded-xl bg-white text-[#14101A] text-xs font-semibold hover:bg-white/90 transition-colors">Preview Cetak</a>
                        <a id="lpDownloadLink" href="#" class="hidden px-3 py-1.5 rounded-xl bg-[#14101A] dark:bg-[#1B2138] text-white text-xs font-semibold hover:bg-[#272136] dark:hover:bg-[#283154] transition-colors">Download Word</a>
                    </div>
                </div>

                <div class="p-5 space-y-5">
                    <div class="overflow-hidden rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C]">
                        <table class="w-full text-xs border-collapse">
                            <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C]">
                                <tr>
                                    <th class="w-36 bg-[#F6F4F8] dark:bg-[#171C31] px-4 py-3 text-left font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Tanggal</th>
                                    <td id="lpDate" class="px-4 py-3 text-[#14101A] dark:text-[#F1F3FA] font-medium">-</td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-4 py-3 text-left font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Lokasi</th>
                                    <td id="lpLocation" class="px-4 py-3 text-[#14101A] dark:text-[#F1F3FA]">-</td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-4 py-3 text-left font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Jenis RHK</th>
                                    <td id="lpRhk" class="px-4 py-3 text-[#14101A] dark:text-[#F1F3FA] font-medium">-</td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-4 py-3 text-left font-semibold text-[#5C546A] dark:text-[#B0B8D4]">PIC / Penulis</th>
                                    <td id="lpPicOwner" class="px-4 py-3 text-[#14101A] dark:text-[#F1F3FA]">-</td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-4 py-3 text-left font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Uraian</th>
                                    <td class="px-4 py-3 text-sm text-[#14101A] dark:text-[#F1F3FA]">
                                        <ul id="lpUraian" class="list-disc list-inside space-y-1"></ul>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div>
                        <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-2.5">Foto Kegiatan</div>
                        <div id="lpPhotos" class="grid grid-cols-2 gap-3"></div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const itemsMap = @json($previewItems);
    const buttons = Array.from(document.querySelectorAll('.history-item-btn'));
    if (!buttons.length) return;

    function renderPreview(id) {
        const item = itemsMap[id];
        if (!item) return;

        document.getElementById('lpOwnerHeader').textContent = item.owner ? `Dari ${item.owner}` : '';
        document.getElementById('lpTitle').textContent = item.nama_pekerjaan;
        document.getElementById('lpDate').textContent = item.formatted_date + (item.tanggal_selesai ? ` (s/d ${item.tanggal_selesai})` : '');
        document.getElementById('lpLocation').textContent = item.lokasi;
        document.getElementById('lpRhk').textContent = item.jenis_rhk;
        document.getElementById('lpPicOwner').textContent = `${item.pic} · Dibuat sama ${item.owner}`;

        const badge = document.getElementById('lpBadge');
        if (item.visibility === 'private') {
            badge.textContent = 'Private';
            badge.className = 'px-2.5 py-0.5 rounded-xl text-[11px] font-semibold bg-[#14101A]/75 border border-white/20 text-white';
        } else {
            badge.textContent = 'Tim Opstik';
            badge.className = 'px-2.5 py-0.5 rounded-xl text-[11px] font-semibold bg-white/20 text-white';
        }

        const previewLink = document.getElementById('lpPreviewLink');
        previewLink.href = item.preview_url;

        const downloadLink = document.getElementById('lpDownloadLink');
        if (item.download_url) {
            downloadLink.href = item.download_url;
            downloadLink.classList.remove('hidden');
        } else {
            downloadLink.classList.add('hidden');
        }

        const editLink = document.getElementById('lpEditLink');
        if (item.edit_url) {
            editLink.href = item.edit_url;
            editLink.classList.remove('hidden');
        } else {
            editLink.classList.add('hidden');
        }

        const duplicateLink = document.getElementById('lpDuplicateLink');
        if (duplicateLink) {
            if (item.duplicate_url) {
                duplicateLink.href = item.duplicate_url;
                duplicateLink.classList.remove('hidden');
            } else {
                duplicateLink.classList.add('hidden');
            }
        }

        const uraianEl = document.getElementById('lpUraian');
        uraianEl.innerHTML = '';
        if (item.uraian_lines && item.uraian_lines.length) {
            item.uraian_lines.forEach(line => {
                const li = document.createElement('li');
                li.textContent = line;
                uraianEl.appendChild(li);
            });
        } else {
            const li = document.createElement('li');
            li.className = 'text-[#8C83A0] dark:text-[#B0B8D4] italic list-none';
            li.textContent = 'Belum ada uraiannya nih.';
            uraianEl.appendChild(li);
        }

        const photosEl = document.getElementById('lpPhotos');
        photosEl.innerHTML = '';
        if (item.evidence && item.evidence.length) {
            item.evidence.forEach(url => {
                const wrap = document.createElement('a');
                wrap.href = url;
                wrap.target = '_blank';
                wrap.className = 'block border border-[#E6E0EB] dark:border-[#36416B] rounded-2xl overflow-hidden bg-[#F6F4F8] dark:bg-[#1E243D] hover:border-[#8C1B3A] transition-colors';
                const img = document.createElement('img');
                img.src = url;
                img.alt = 'Foto kegiatan';
                img.className = 'w-full h-40 object-cover';
                wrap.appendChild(img);
                photosEl.appendChild(wrap);
            });
        } else {
            photosEl.innerHTML = '<div class="col-span-2 text-xs italic text-[#8C83A0] dark:text-[#B0B8D4]">Belum ada evidence-nya nih</div>';
        }

        buttons.forEach(btn => {
            const active = String(btn.dataset.historyId) === String(id);
            btn.classList.toggle('border-[#8C1B3A]', active);
            btn.classList.toggle('ring-1', active);
            btn.classList.toggle('ring-[#8C1B3A]', active);
            btn.classList.toggle('bg-[#F9EFF2]/50', active);
            btn.classList.toggle('dark:bg-[#8C1B3A]/15', active);
        });
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', () => renderPreview(btn.dataset.historyId));
    });

    renderPreview(buttons[0].dataset.historyId);
});
</script>
@endpush
