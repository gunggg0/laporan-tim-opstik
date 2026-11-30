@extends('layouts.app')

@section('title', 'Daftar Laporan')
@section('page-title', 'Daftar Laporan')

@section('content')
@php
    $authUser = auth()->user();
    $isAllShown = ($filters['show'] ?? '') === 'all';
    $downloadParams = array_filter([
        'search' => $filters['search'] ?? '',
        'visibility' => $filters['visibility'] ?? 'all',
        'bulan' => $filters['bulan'] ?? '',
        'tahun' => $filters['tahun'] ?? '',
        'jenis_rhk' => $filters['jenis_rhk'] ?? '',
        'lokasi' => $filters['lokasi'] ?? '',
        'tanggal_dari' => $filters['tanggal_dari'] ?? '',
        'tanggal_sampai' => $filters['tanggal_sampai'] ?? '',
        'sort_by' => $filters['sort_by'] ?? 'tanggal_terbaru',
    ], fn ($v) => $v !== '' && $v !== null);
    $canDownloadWord = $authUser && (!$authUser->isPimpinan() || ($filters['visibility'] ?? '') === 'private');
@endphp

<div class="space-y-5">
    <!-- Top Action Bar -->
    <div class="opstik-card p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            @if ($authUser && !$authUser->isPimpinan())
                <a href="{{ route('laporan.create') }}" class="opstik-btn-primary">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Tambah Laporan
                </a>
            @endif

            @if ($canDownloadWord)
                <button type="button" id="btnDownloadSelected" class="opstik-btn-obsidian">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Download Word Terpilih
                </button>
                <a href="{{ route('laporan.download', $downloadParams) }}" class="opstik-btn-outline">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Download Word (Sesuai Filter)
                </a>
                <a href="{{ route('laporan.download', array_merge($downloadParams, ['layout' => 'full'])) }}" class="opstik-btn-outline">
                    Download Word (Full)
                </a>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <span id="selectedCounter" class="hidden text-xs font-semibold px-3 py-2 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/40 text-[#6B0F1A] dark:text-[#F8C6D3] tabular-nums">
                0 dipilih
            </span>
            <button type="button" id="btnPreviewSelected" class="opstik-btn-outline">
                Preview Terpilih
            </button>
            @if ($authUser && $authUser->isAdmin())
                <button type="button" id="btnDeleteSelected"
                        class="min-h-[42px] inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-[#B91C2E]/45 bg-[#F9EFF2] dark:bg-[#2A121C] text-[#6B0F1A] dark:text-[#F8B4C4] hover:bg-[#6B0F1A] hover:text-white dark:hover:bg-[#8C1B3A] dark:hover:text-white text-xs font-semibold transition-all duration-300 cursor-pointer">
                    Hapus Terpilih
                </button>
            @endif
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="GET" action="{{ route('laporan.index') }}" class="opstik-card p-4 sm:p-5 space-y-3.5">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div class="lg:col-span-2">
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Cari Pekerjaan / Lokasi / PIC</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Kata kunci pekerjaan..." class="opstik-input">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Visibilitas</label>
                <select name="visibility" class="opstik-input">
                    <option value="all" {{ ($filters['visibility'] ?? 'all') === 'all' ? 'selected' : '' }}>Semua Visibilitas</option>
                    <option value="team" {{ ($filters['visibility'] ?? '') === 'team' ? 'selected' : '' }}>Tim Opstik</option>
                    <option value="private" {{ ($filters['visibility'] ?? '') === 'private' ? 'selected' : '' }}>Private Saya</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Bulan</label>
                <select name="bulan" class="opstik-input">
                    <option value="">Semua Bulan</option>
                    @foreach ($bulanOptions as $num => $name)
                        <option value="{{ $num }}" {{ (string)($filters['bulan'] ?? '') === (string)$num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Tahun</label>
                <select name="tahun" class="opstik-input">
                    <option value="">Semua Tahun</option>
                    @foreach ($tahunOptions as $yr)
                        <option value="{{ $yr }}" {{ (string)($filters['tahun'] ?? '') === (string)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Jenis RHK</label>
                <select name="jenis_rhk" class="opstik-input">
                    <option value="">Semua RHK</option>
                    @foreach ($jenisRhkOptions as $rhk)
                        <option value="{{ $rhk }}" {{ ($filters['jenis_rhk'] ?? '') === $rhk ? 'selected' : '' }}>{{ $rhk }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 pt-1 items-end">
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Lokasi</label>
                <select name="lokasi" class="opstik-input">
                    <option value="">Semua Lokasi</option>
                    @foreach ($lokasiOptions as $lok)
                        <option value="{{ $lok }}" {{ strcasecmp($filters['lokasi'] ?? '', $lok) === 0 ? 'selected' : '' }}>{{ $lok }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Dari Tanggal</label>
                <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] ?? '' }}" class="opstik-input">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Sampai Tanggal</label>
                <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] ?? '' }}" class="opstik-input">
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">Urutkan</label>
                <select name="sort_by" class="opstik-input">
                    <option value="tanggal_terbaru" {{ ($filters['sort_by'] ?? 'tanggal_terbaru') === 'tanggal_terbaru' ? 'selected' : '' }}>Tanggal Terbaru</option>
                    <option value="tanggal_terlama" {{ ($filters['sort_by'] ?? '') === 'tanggal_terlama' ? 'selected' : '' }}>Tanggal Terlama</option>
                    <option value="jenis_rhk" {{ ($filters['sort_by'] ?? '') === 'jenis_rhk' ? 'selected' : '' }}>Jenis RHK</option>
                    <option value="lokasi" {{ ($filters['sort_by'] ?? '') === 'lokasi' ? 'selected' : '' }}>Lokasi</option>
                </select>
            </div>

            <div class="lg:col-span-2 flex flex-wrap items-center justify-end gap-2.5">
                @if ($isAllShown)
                    <input type="hidden" name="show" value="all">
                @endif
                <a href="{{ route('laporan.index') }}" class="opstik-btn-outline">Reset</a>
                <button type="submit" class="opstik-btn-primary">Terapkan Filter</button>
            </div>
        </div>
    </form>

    <!-- Data Table -->
    <div class="opstik-card overflow-hidden">
        <div class="px-5 py-3.5 bg-[#F6F4F8] dark:bg-[#191525] border-b border-[#E6E0EB] dark:border-[#272136] flex flex-wrap items-center justify-between gap-2">
            <div class="text-xs font-semibold text-[#14101A] dark:text-[#F3EFF7]">
                Menampilkan <span class="tabular-nums font-bold">{{ $laporans->count() }}</span> dari <span class="tabular-nums font-bold">{{ $laporans->total() }}</span> laporan
            </div>
            <div class="flex items-center gap-2">
                @if ($isAllShown)
                    <a href="{{ route('laporan.index', collect($downloadParams)->all()) }}" class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199] hover:underline">
                        Mode Paginasi (10/hal)
                    </a>
                @elseif ($laporans->total() > 10)
                    <a href="{{ route('laporan.index', array_merge($downloadParams, ['show' => 'all'])) }}" class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199] hover:underline">
                        Tampilkan Semua ({{ $laporans->total() }})
                    </a>
                @endif
            </div>
        </div>

        @if ($laporans->isEmpty())
            <div class="p-12 text-center space-y-3">
                <div class="mx-auto w-12 h-12 rounded-2xl bg-[#F6F4F8] dark:bg-[#1E192C] border border-[#E6E0EB] dark:border-[#2E2740] flex items-center justify-center text-[#5C546A] dark:text-[#A69FB5]">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F3EFF7]">Belum ada laporan yang cocok</div>
                <p class="text-xs text-[#5C546A] dark:text-[#A69FB5] max-w-md mx-auto">Coba ubah filter pencarian atau buat laporan operasional baru.</p>
                @if ($authUser && !$authUser->isPimpinan())
                    <a href="{{ route('laporan.create') }}" class="opstik-btn-primary inline-flex text-xs">+ Tambah Laporan Baru</a>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#14101A] dark:bg-[#1C1729] text-white text-xs font-semibold">
                            <th class="py-3 pl-3 pr-1.5 w-8">
                                <input type="checkbox" id="selectAllRows" class="rounded border-zinc-500 bg-zinc-900 text-[#8C1B3A] focus:ring-0 cursor-pointer">
                            </th>
                            <th class="py-3 px-2">Visibilitas</th>
                            <th class="py-3 px-2">Pekerjaan &amp; Lokasi</th>
                            <th class="py-3 px-2 whitespace-nowrap">Tanggal</th>
                            <th class="py-3 px-2 whitespace-nowrap">Jenis RHK</th>
                            <th class="py-3 px-2 whitespace-nowrap">Foto</th>
                            <th class="py-3 pl-2 pr-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#272136] text-xs">
                        @foreach ($laporans as $laporan)
                            @php
                                $evidenceArr = is_array($laporan->evidence) ? $laporan->evidence : [];
                                $firstEvidence = $evidenceArr[0] ?? null;
                                $firstThumb = $firstEvidence
                                    ? \App\Services\ReportUploadService::resolvePublicUrl($firstEvidence)
                                    : null;
                            @endphp
                            <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#1C1729]/70 transition-colors align-top">
                                <td class="py-3 pl-3 pr-1.5">
                                    <input type="checkbox" class="row-checkbox rounded border-[#DDD5E4] dark:border-[#3A3150] text-[#8C1B3A] focus:ring-[#8C1B3A] cursor-pointer" value="{{ $laporan->id }}">
                                </td>
                                <td class="py-3 px-2 whitespace-nowrap">
                                    @if ($laporan->isPrivate())
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#241E34] text-white text-[11px] font-semibold">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                            Private
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/40 text-[#6B0F1A] dark:text-[#F8C6D3] text-[11px] font-semibold">
                                            Tim Opstik
                                        </span>
                                    @endif
                                    <div class="mt-1 text-[11px] text-[#5C546A] dark:text-[#A69FB5]">
                                        {{ $laporan->user?->username ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-3 px-2 max-w-[205px]">
                                    <a href="{{ route('laporan.preview', ['id' => $laporan->id]) }}" class="text-[13px] font-bold text-[#14101A] dark:text-[#F3EFF7] hover:text-[#8C1B3A] dark:hover:text-[#F08FA6] transition-colors leading-snug line-clamp-2">
                                        {{ $laporan->nama_pekerjaan }}
                                    </a>
                                    <div class="mt-0.5 text-[11px] text-[#5C546A] dark:text-[#A69FB5] truncate">
                                        {{ $laporan->fullLocation() ?: '-' }}
                                        @if ($laporan->pic)
                                            <span class="opacity-75">&bull; {{ $laporan->pic }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-2 whitespace-nowrap text-xs font-medium text-[#1E1928] dark:text-[#EAE4F2] tabular-nums">
                                    {{ $laporan->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                                    @if ($laporan->tanggal_selesai && !$laporan->tanggal_selesai->equalTo($laporan->tanggal_mulai))
                                        <div class="text-[11px] text-[#5C546A] dark:text-[#A69FB5]">s/d {{ $laporan->tanggal_selesai->format('d/m/Y') }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-2 whitespace-nowrap">
                                    @if ($laporan->jenis_rhk)
                                        <span class="inline-flex px-2 py-0.5 rounded-xl bg-white dark:bg-[#1A1626] border border-[#E6E0EB] dark:border-[#2E2740] text-[11px] font-semibold text-[#14101A] dark:text-[#F3EFF7]">
                                            {{ $laporan->jenis_rhk }}
                                        </span>
                                    @else
                                        <span class="inline-flex px-2 py-0.5 rounded-xl bg-[#F6F4F8] dark:bg-[#1B1728] border border-[#E6E0EB] dark:border-[#2E2740] text-[11px] text-[#5C546A] dark:text-[#A69FB5]">
                                            Opsional / -
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-2 whitespace-nowrap">
                                    @if (count($evidenceArr) > 0)
                                        <div class="flex items-center gap-1.5">
                                            @if ($firstThumb)
                                                <img src="{{ $firstThumb }}" alt="Thumb" class="w-7 h-7 rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] object-cover bg-white shrink-0">
                                            @endif
                                            <span class="text-xs font-semibold text-[#14101A] dark:text-[#F3EFF7] tabular-nums">{{ count($evidenceArr) }}</span>
                                        </div>
                                    @else
                                        <span class="text-xs text-[#5C546A] dark:text-[#A69FB5]">0</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-2 pr-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <a href="{{ route('laporan.preview', ['id' => $laporan->id]) }}"
                                           class="px-2.5 py-1.5 rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] hover:border-[#8C1B3A] text-xs font-semibold text-[#14101A] dark:text-[#EAE4F2] transition-colors">
                                            Preview
                                        </a>
                                        @can('update', $laporan)
                                            <a href="{{ route('laporan.edit', $laporan) }}"
                                               class="px-2.5 py-1.5 rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] hover:border-[#8C1B3A] hover:text-[#8C1B3A] dark:hover:text-[#F08FA6] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] transition-colors">
                                                Edit
                                            </a>
                                        @endcan
                                        @can('download', $laporan)
                                            <a href="{{ route('laporan.download', ['id' => $laporan->id]) }}"
                                               class="px-2.5 py-1.5 rounded-xl bg-[#14101A] dark:bg-[#261F36] hover:bg-[#6B0F1A] dark:hover:bg-[#8C1B3A] text-white text-xs font-semibold transition-colors">
                                                Word
                                            </a>
                                        @endcan
                                        @can('delete', $laporan)
                                            <form method="POST" action="{{ route('laporan.destroy', $laporan) }}" class="inline"
                                                  onsubmit="return confirm('Yakin ingin menghapus laporan ini secara permanen?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2A121C] hover:bg-[#6B0F1A] text-[#6B0F1A] dark:text-[#F8B4C4] hover:text-white text-xs font-semibold transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Always-Visible Rounded Pagination Footer Bar -->
            @php
                $currentPage = $laporans->currentPage();
                $lastPage = $laporans->lastPage();
                $startPage = max(1, $currentPage - 2);
                $endPage = min($lastPage, $currentPage + 2);
            @endphp
            <div class="px-5 py-4 border-t border-[#E6E0EB] dark:border-[#272136] bg-[#F6F4F8]/80 dark:bg-[#110E1A] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-b-2xl">
                <div class="flex flex-wrap items-center gap-3 text-xs text-[#5C546A] dark:text-[#A69FB5]">
                    <span>
                        Menampilkan
                        <strong class="text-[#14101A] dark:text-[#F3EFF7] tabular-nums">{{ $laporans->firstItem() ?? 0 }}&ndash;{{ $laporans->lastItem() ?? 0 }}</strong>
                        dari
                        <strong class="text-[#14101A] dark:text-[#F3EFF7] tabular-nums">{{ $laporans->total() }}</strong>
                        laporan
                    </span>
                    @if ($isAllShown)
                        <a href="{{ route('laporan.index', collect($downloadParams)->all()) }}"
                           class="px-3 py-1 rounded-xl border border-[#E6D0D7] dark:border-[#8C1B3A]/40 bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 text-[#6B0F1A] dark:text-[#F8C6D3] font-semibold hover:brightness-95 transition">
                            Mode Paginasi (10/hal)
                        </a>
                    @elseif ($laporans->total() > 10)
                        <a href="{{ route('laporan.index', array_merge($downloadParams, ['show' => 'all'])) }}"
                           class="px-3 py-1 rounded-xl border border-[#E6D0D7] dark:border-[#8C1B3A]/40 bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 text-[#6B0F1A] dark:text-[#F8C6D3] font-semibold hover:brightness-95 transition">
                            Tampilkan Semua ({{ $laporans->total() }})
                        </a>
                    @endif
                </div>

                @if (!$isAllShown)
                    <nav class="flex flex-wrap items-center gap-1.5" aria-label="Paginasi Laporan">
                        @if ($laporans->onFirstPage())
                            <span class="min-h-[36px] px-3 inline-flex items-center rounded-xl border border-[#E6E0EB] dark:border-[#272136] text-xs font-medium text-[#A69FB5] dark:text-[#5C546A] cursor-not-allowed">
                                &laquo; Sebelumnya
                            </span>
                        @else
                            <a href="{{ $laporans->previousPageUrl() }}"
                               class="min-h-[36px] px-3 inline-flex items-center rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] hover:border-[#8C1B3A] transition-colors">
                                &laquo; Sebelumnya
                            </a>
                        @endif

                        @if ($startPage > 1)
                            <a href="{{ $laporans->url(1) }}" class="min-h-[36px] min-w-[36px] px-2.5 inline-flex items-center justify-center rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] hover:border-[#8C1B3A] transition-colors">1</a>
                            @if ($startPage > 2)
                                <span class="px-1.5 text-xs text-[#5C546A] dark:text-[#A69FB5]">&hellip;</span>
                            @endif
                        @endif

                        @for ($page = $startPage; $page <= $endPage; $page++)
                            @if ($page === $currentPage)
                                <span aria-current="page" class="min-h-[36px] min-w-[36px] px-2.5 inline-flex items-center justify-center rounded-xl opstik-maroon-gradient text-xs font-bold text-white shadow-sm tabular-nums">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $laporans->url($page) }}" class="min-h-[36px] min-w-[36px] px-2.5 inline-flex items-center justify-center rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] hover:border-[#8C1B3A] transition-colors tabular-nums">
                                    {{ $page }}
                                </a>
                            @endif
                        @endfor

                        @if ($endPage < $lastPage)
                            @if ($endPage < $lastPage - 1)
                                <span class="px-1.5 text-xs text-[#5C546A] dark:text-[#A69FB5]">&hellip;</span>
                            @endif
                            <a href="{{ $laporans->url($lastPage) }}" class="min-h-[36px] min-w-[36px] px-2.5 inline-flex items-center justify-center rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] hover:border-[#8C1B3A] transition-colors tabular-nums">{{ $lastPage }}</a>
                        @endif

                        @if ($laporans->hasMorePages())
                            <a href="{{ $laporans->nextPageUrl() }}"
                               class="min-h-[36px] px-3 inline-flex items-center rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] text-xs font-semibold text-[#1E1928] dark:text-[#EAE4F2] hover:border-[#8C1B3A] transition-colors">
                                Berikutnya &raquo;
                            </a>
                        @else
                            <span class="min-h-[36px] px-3 inline-flex items-center rounded-xl border border-[#E6E0EB] dark:border-[#272136] text-xs font-medium text-[#A69FB5] dark:text-[#5C546A] cursor-not-allowed">
                                Berikutnya &raquo;
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </div>
</div>

@if ($authUser && $authUser->isAdmin())
    <form id="bulkDeleteForm" method="POST" action="{{ route('laporan.bulk-delete') }}" class="hidden">
        @csrf
        <input type="hidden" name="ids" id="bulkDeleteIds">
    </form>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const selectAll = document.getElementById('selectAllRows');
    const checkboxes = Array.from(document.querySelectorAll('.row-checkbox'));
    const counter = document.getElementById('selectedCounter');
    const btnDownloadSelected = document.getElementById('btnDownloadSelected');
    const btnPreview = document.getElementById('btnPreviewSelected');
    const btnDelete = document.getElementById('btnDeleteSelected');
    const bulkForm = document.getElementById('bulkDeleteForm');
    const bulkIdsInput = document.getElementById('bulkDeleteIds');

    function getSelectedIds() {
        return checkboxes.filter(cb => cb.checked).map(cb => cb.value);
    }

    function updateCounter() {
        const count = getSelectedIds().length;
        if (!counter) return;
        counter.textContent = `${count} dipilih`;
        counter.classList.toggle('hidden', count === 0);
    }

    function notifyEmpty(msg) {
        if (typeof window.opstikToast === 'function') {
            window.opstikToast(msg);
        } else {
            alert(msg);
        }
    }

    selectAll?.addEventListener('change', () => {
        checkboxes.forEach(cb => { cb.checked = selectAll.checked; });
        updateCounter();
    });

    checkboxes.forEach(cb => cb.addEventListener('change', () => {
        if (selectAll) {
            selectAll.checked = checkboxes.length > 0 && checkboxes.every(c => c.checked);
        }
        updateCounter();
    }));

    btnDownloadSelected?.addEventListener('click', () => {
        const ids = getSelectedIds();
        if (!ids.length) {
            notifyEmpty('Pilih minimal satu laporan untuk diunduh ke Word.');
            return;
        }
        window.location.href = @json(route('laporan.download')) + '?ids=' + encodeURIComponent(ids.join(','));
    });

    btnPreview?.addEventListener('click', () => {
        const ids = getSelectedIds();
        if (!ids.length) {
            notifyEmpty('Pilih minimal satu laporan terlebih dahulu.');
            return;
        }
        window.location.href = @json(route('laporan.preview')) + '?ids=' + encodeURIComponent(ids.join(','));
    });

    btnDelete?.addEventListener('click', () => {
        const ids = getSelectedIds();
        if (!ids.length) {
            notifyEmpty('Pilih minimal satu laporan yang ingin dihapus.');
            return;
        }
        if (!confirm(`Yakin ingin menghapus ${ids.length} laporan terpilih?`)) return;
        bulkIdsInput.value = ids.join(',');
        bulkForm.submit();
    });
});
</script>
@endpush
