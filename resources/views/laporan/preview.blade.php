@extends('layouts.app')

@section('title', 'Preview Laporan')
@section('page-title', 'Preview Laporan')
@section('page-subtitle', 'Tampilan siap cetak dan ekspor Microsoft Word')

@section('content')
@php
    $authUser = auth()->user();
    $items = $laporans ?? collect();
    $idsParam = $items->pluck('id')->implode(',');
@endphp

<div class="max-w-5xl mx-auto space-y-5">
    <!-- Action Toolbar (Hidden when printing) -->
    <div class="no-print opstik-card p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('laporan.index') }}" class="opstik-btn-outline text-xs">&larr; Kembali</a>
            <span class="text-xs font-medium text-[#5C546A] dark:text-[#B0B8D4] px-2">{{ $items->count() }} laporan ditampilkan</span>
        </div>

        @if ($items->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="window.print()" class="opstik-btn-obsidian text-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print / PDF
                </button>
                @if ($authUser && !$authUser->isPimpinan())
                    @if ($items->count() === 1)
                        <a href="{{ route('laporan.duplicate', $items->first()) }}" class="opstik-btn-outline text-xs">
                            Duplikat
                        </a>
                    @endif
                    <a href="{{ route('laporan.download', ['ids' => $idsParam]) }}" class="opstik-btn-primary text-xs">
                        Download Word
                    </a>
                    <a href="{{ route('laporan.download', ['ids' => $idsParam, 'layout' => 'full']) }}" class="opstik-btn-outline text-xs">
                        Download Word (Full)
                    </a>
                @endif
            </div>
        @endif
    </div>

    @if ($items->isEmpty())
        <div class="opstik-card p-10 text-center space-y-3">
            <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Tidak ada laporan untuk ditampilkan</div>
            <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Pilih satu atau beberapa laporan dari halaman utama terlebih dahulu.</p>
            <a href="{{ route('laporan.index') }}" class="opstik-btn-primary inline-flex text-xs">Ke Daftar Laporan</a>
        </div>
    @else
        <div class="space-y-6">
            @foreach ($items as $laporan)
                @php
                    $evidenceList = is_array($laporan->evidence) ? $laporan->evidence : [];
                    $uraianLines = $laporan->uraianLines();
                @endphp
                <article class="opstik-card print-only-container print-break-inside-avoid overflow-hidden">
                    <!-- Report Card Header -->
                    <div class="px-5 py-4 opstik-maroon-gradient text-white flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold text-white/80">Laporan {{ $loop->iteration }}</span>
                            </div>
                            <h2 class="font-display mt-0.5 text-base sm:text-lg font-bold text-white leading-snug">{{ $laporan->nama_pekerjaan }}</h2>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if ($items->count() > 1 && $authUser && !$authUser->isPimpinan())
                                <a href="{{ route('laporan.duplicate', $laporan) }}"
                                   class="no-print px-3 py-1 rounded-xl border border-white/25 text-white text-xs font-semibold hover:bg-white/15 transition-colors">
                                    Duplikat
                                </a>
                            @endif
                            @if ($laporan->isPrivate())
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#14101A]/75 border border-white/20 text-white text-xs font-semibold">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                    Private
                                </span>
                            @else
                                <span class="inline-flex items-center px-3 py-1 rounded-xl bg-white/20 text-white text-xs font-semibold">
                                    Tim Opstik
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Structured Preview Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border-collapse">
                            <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C]">
                                <tr>
                                    <th class="w-44 bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Tanggal</th>
                                    <td class="px-5 py-3.5 text-xs font-medium text-[#14101A] dark:text-[#F1F3FA]">
                                        {{ $laporan->formattedDate() }}
                                        @if ($laporan->tanggal_selesai && !$laporan->tanggal_selesai->equalTo($laporan->tanggal_mulai))
                                            <span class="text-[#5C546A] dark:text-[#B0B8D4]">&rarr; {{ $laporan->tanggal_selesai->format('d/m/Y') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Lokasi</th>
                                    <td class="px-5 py-3.5 text-sm text-[#14101A] dark:text-[#F1F3FA]">{{ $laporan->fullLocation() ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Jenis RHK</th>
                                    <td class="px-5 py-3.5 text-sm text-[#14101A] dark:text-[#F1F3FA]">
                                        @if ($laporan->jenis_rhk)
                                            <span class="inline-flex px-2.5 py-0.5 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/40 text-[#6B0F1A] dark:text-[#F8C6D3] text-xs font-semibold">{{ $laporan->jenis_rhk }}</span>
                                        @else
                                            <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">- (Opsional)</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Visibilitas</th>
                                    <td class="px-5 py-3.5 text-xs font-medium text-[#14101A] dark:text-[#F1F3FA]">{{ $laporan->isPrivate() ? 'Private (Hanya Pembuat)' : 'Tim Opstik' }}</td>
                                </tr>
                                @if ($laporan->pic || !empty($laporan->tim))
                                    <tr>
                                        <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">PIC &amp; Tim</th>
                                        <td class="px-5 py-3.5 text-xs text-[#1E1928] dark:text-[#F1F3FA] space-y-1">
                                            @if ($laporan->pic)
                                                <div><span class="font-semibold">PIC:</span> {{ $laporan->pic }}</div>
                                            @endif
                                            @if (!empty($laporan->tim))
                                                <div><span class="font-semibold">Tim:</span> {{ implode(', ', (array) $laporan->tim) }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Uraian Pekerjaan</th>
                                    <td class="px-5 py-3.5 text-sm text-[#14101A] dark:text-[#F1F3FA]">
                                        @if (count($uraianLines) > 0)
                                            <ul class="list-disc list-inside space-y-1 leading-relaxed">
                                                @foreach ($uraianLines as $line)
                                                    <li>{{ $line }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-[#8C83A0] dark:text-[#B0B8D4] italic">Tidak ada uraian.</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="bg-[#F6F4F8] dark:bg-[#171C31] px-5 py-3.5 text-left text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] align-top">Foto Kegiatan</th>
                                    <td class="px-5 py-4">
                                        @if (count($evidenceList) > 0)
                                            <div class="grid sm:grid-cols-2 gap-4">
                                                @foreach ($evidenceList as $path)
                                                    @php
                                                        $imgUrl = \App\Services\ReportUploadService::resolvePublicUrl($path);
                                                    @endphp
                                                    <div class="border border-[#E6E0EB] dark:border-[#36416B] rounded-2xl overflow-hidden bg-[#F6F4F8] dark:bg-[#1E243D]">
                                                        <img src="{{ $imgUrl }}" alt="Foto Kegiatan" class="w-full max-h-72 object-contain bg-white dark:bg-[#171C31]">
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs italic text-[#8C83A0] dark:text-[#B0B8D4]">Tidak ada foto kegiatan</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
