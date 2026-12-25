@extends('layouts.app')

@section('title', 'Import Laporan')
@section('page-title', 'Import Laporan')
@section('page-subtitle', 'Import laporan massal dari Excel atau Google Sheets dengan pratinjau & validasi otomatis')

@section('content')
@php
    $lokasiOptions = $lokasiOptions ?? \App\Services\MasterDataService::options('lokasi');
    $rhkOptions = $jenisRhkOptions ?? \App\Services\MasterDataService::options('jenis_rhk');
    $jenisPekerjaanOptions = $jenisPekerjaanOptions ?? \App\Services\MasterDataService::options('jenis_pekerjaan');
    $timOptions = $timOptions ?? \App\Services\MasterDataService::options('tim');
    $defaultVisibility = $defaultVisibility ?? $visibility ?? 'team';
@endphp

<div class="space-y-6" id="importPageRoot">
    <!-- Top Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('laporan.index') }}" class="opstik-btn-outline text-xs">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Balik ke Daftar Laporan
        </a>

        <a href="{{ route('laporan.import.template') }}" class="opstik-btn-obsidian text-xs">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M5 20h14a2 2 0 002-2V8.414a1 1 0 00-.293-.707l-4.414-4.414A1 1 0 0015.586 3H5a2 2 0 00-2 2v13a2 2 0 002 2z"/></svg>
            Download Template Excel (.xlsx)
        </a>
    </div>

    <!-- Step 1: Visibility Selector -->
    <div class="opstik-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Pilih Visibilitas Laporan Import</h2>
            <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Berlaku untuk seluruh baris pada batch import ini</span>
        </div>

        <div class="grid sm:grid-cols-2 gap-3.5" id="importVisibilitySelector">
            <label class="relative cursor-pointer block">
                <input type="radio" name="import_visibility" value="team" class="peer sr-only" {{ $defaultVisibility === 'team' ? 'checked' : '' }}>
                <div class="h-full rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] p-4 transition-all duration-300 peer-checked:border-[#8C1B3A] peer-checked:bg-[#F9EFF2] dark:peer-checked:bg-[#8C1B3A]/15 peer-checked:ring-1 peer-checked:ring-[#8C1B3A]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl bg-[#F3DFE5] dark:bg-[#8C1B3A]/30 border border-[#B91C2E]/25 text-[#6B0F1A] dark:text-[#F8C6D3] text-[11px] font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Tim Opstik
                        </span>
                    </div>
                    <div class="mt-2.5 text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Tim Opstik &mdash; Masuk Data Tim</div>
                    <p class="mt-1 text-xs text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">Muncul di daftar tim, Dashboard, dan Kalender bersama. Jenis RHK &amp; link evidence GDrive wajib terisi.</p>
                </div>
            </label>

            <label class="relative cursor-pointer block">
                <input type="radio" name="import_visibility" value="private" class="peer sr-only" {{ $defaultVisibility === 'private' ? 'checked' : '' }}>
                <div class="h-full rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] p-4 transition-all duration-300 peer-checked:border-[#14101A] dark:peer-checked:border-[#C43A5B] peer-checked:bg-[#F6F4F8] dark:peer-checked:bg-[#252D4B] peer-checked:ring-1 peer-checked:ring-[#14101A] dark:peer-checked:ring-[#C43A5B]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#252D4B] text-white text-[11px] font-bold">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Private
                        </span>
                    </div>
                    <div class="mt-2.5 text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Private &mdash; Cuma Buat Kamu</div>
                    <p class="mt-1 text-xs text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">Hanya terlihat oleh akun kamu sendiri. Jenis RHK &amp; link evidence bersifat opsional (boleh kosong).</p>
                </div>
            </label>
        </div>
    </div>

    <!-- Step 2: Collapsible Source Panel -->
    <div id="importSourcePanel" class="opstik-card p-5 sm:p-6 transition-all duration-200">
        <div id="importSourceHeaderRow" class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0 flex-1">
                <span id="importSourceIcon" class="inline-flex items-center justify-center w-9 h-9 rounded-full opstik-maroon-gradient text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                </span>
                <div id="importSourceHeadingGroup" class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="importSourceTitle" class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Sumber Data Import</h2>
                        <span class="px-2.5 py-0.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C] text-[11px] font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                            Dry-Run Preview
                        </span>
                    </div>
                    <p id="importSourceSubtitle" class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">
                        Upload file Excel/CSV atau tempel link Google Sheets. Data akan dicek &amp; dicocokkan dengan Master Data sebelum disimpan.
                    </p>
                </div>
            </div>

            <button type="button" id="btnToggleImportSource" aria-expanded="true" aria-controls="importSourceBody" class="opstik-btn-outline text-xs shrink-0 ml-auto">
                <svg id="sourceToggleEyeHide" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                <svg id="sourceToggleEyeShow" class="w-3.5 h-3.5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                <span id="sourceToggleLabel">Sembunyikan</span>
            </button>
        </div>

        <div id="importSourceBody" class="mt-5 space-y-4">
            <!-- Left-Right Switch Control (Saklar Sumber Data) -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex p-1 rounded-2xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]" role="tablist" aria-label="Saklar Sumber Data">
                    <button type="button" role="tab" aria-selected="true" data-source-switch="file"
                            class="source-switch-btn min-h-[38px] inline-flex items-center gap-2 px-4 py-1.5 rounded-xl text-xs font-semibold transition-all duration-300 cursor-pointer opstik-maroon-gradient text-white">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Upload File Excel
                    </button>
                    <button type="button" role="tab" aria-selected="false" data-source-switch="sheet"
                            class="source-switch-btn min-h-[38px] inline-flex items-center gap-2 px-4 py-1.5 rounded-xl text-xs font-semibold transition-all duration-300 cursor-pointer text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        Link Spreadsheet
                    </button>
                </div>

                <span class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">
                    Foto evidence Google Drive baru diambil saat proses simpan, bukan saat pratinjau.
                </span>
            </div>

            <!-- Source Panel A: Excel File Upload -->
            <div id="sourcePaneFile" class="space-y-3">
                <div id="excelDropzone"
                     class="rounded-2xl border-2 border-dashed border-[#D6CEE0] dark:border-[#36416B] bg-[#F6F4F8]/70 dark:bg-[#171C31] hover:border-[#8C1B3A] hover:bg-[#F9EFF2]/50 dark:hover:bg-[#8C1B3A]/10 transition-all duration-300 p-6 sm:p-8 text-center cursor-pointer">
                    <input type="file" id="excelFileInput" accept=".xlsx,.xls,.csv" class="hidden">
                    <svg class="mx-auto w-9 h-9 text-[#8C83A0] dark:text-[#9AA3C2]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    <div class="mt-2.5 text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">Klik untuk pilih file Excel, atau seret file ke sini</div>
                    <div class="mt-1 text-xs text-[#5C546A] dark:text-[#B0B8D4]">Mendukung format <span class="font-semibold">.xlsx</span>, <span class="font-semibold">.xls</span>, dan <span class="font-semibold">.csv</span></div>
                </div>

                <div id="selectedExcelInfo" class="hidden rounded-xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] px-3.5 py-2.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4 h-4 text-[#8C1B3A] dark:text-[#E28199] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <div class="min-w-0">
                            <div id="selectedExcelName" class="text-xs font-semibold text-[#14101A] dark:text-[#F1F3FA] truncate"></div>
                            <div id="selectedExcelSize" class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4] tabular-nums"></div>
                        </div>
                    </div>
                    <button type="button" id="clearExcelFileBtn" class="text-xs font-semibold text-[#8C1B3A] dark:text-[#F08FA6] hover:underline cursor-pointer shrink-0">Ganti</button>
                </div>
            </div>

            <!-- Source Panel B: Google Sheets URL -->
            <div id="sourcePaneSheet" class="hidden space-y-2.5">
                <label for="sheetUrlInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                    Link Google Spreadsheet <span class="text-[#B91C2E]">*</span>
                </label>
                <input type="url" id="sheetUrlInput"
                       placeholder="https://docs.google.com/spreadsheets/d/..."
                       class="opstik-input text-xs">
                <p class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">
                    Pastikan pengaturan berbagi Spreadsheet disetel ke <strong>Anyone with the link (Viewer)</strong> agar bisa dibaca otomatis.
                </p>
            </div>

            <!-- Dry Run Trigger + Error Banner -->
            <div id="importPreviewError" class="hidden rounded-xl border border-[#B91C2E]/45 bg-[#F9EFF2] dark:bg-[#2B1525] px-3.5 py-2.5 text-xs text-[#6B0F1A] dark:text-[#F8B4C4]"></div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Kamu masih bisa edit setiap baris di tabel pratinjau sebelum disimpan.</span>
                <button type="button" id="btnRunPreview" class="opstik-btn-primary text-xs">
                    <svg id="previewBtnIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg id="previewBtnSpinner" class="w-4 h-4 animate-spin hidden" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span id="previewBtnText">Pratinjau Data (Dry Run)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Step 3: Dry-Run Preview & Inline Editor -->
    <div id="previewSection" class="hidden space-y-5">
        <!-- Summary Pills & Selection Helpers -->
        <div class="opstik-card p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1.5 rounded-xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C] text-xs font-semibold text-[#14101A] dark:text-[#F1F3FA] tabular-nums">
                    Total Baris: <span id="sumTotal" class="font-bold">0</span>
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs font-semibold text-emerald-700 dark:text-emerald-300 tabular-nums">
                    Siap Import: <span id="sumReady" class="font-bold">0</span>
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs font-semibold text-amber-800 dark:text-amber-300 tabular-nums">
                    Perlu Dicek / Masalah: <span id="sumIssues" class="font-bold">0</span>
                </span>
                <span class="px-3 py-1.5 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/45 text-xs font-semibold text-[#6B0F1A] dark:text-[#F8C6D3] tabular-nums">
                    Kemungkinan Duplikat: <span id="sumDuplicates" class="font-bold">0</span>
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="btnSelectReady" class="opstik-btn-outline text-xs py-1.5 px-3">
                    Pilih Semua Siap Import
                </button>
                <button type="button" id="btnSelectAll" class="opstik-btn-outline text-xs py-1.5 px-3">
                    Pilih Semua
                </button>
                <button type="button" id="btnDeselectAll" class="opstik-btn-outline text-xs py-1.5 px-3">
                    Kosongkan Pilihan
                </button>
            </div>
        </div>

        <!-- Live Execution Progress -->
        <div id="importProgressPanel" class="hidden opstik-card p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <svg id="progressSpinner" class="w-4 h-4 animate-spin text-[#8C1B3A] dark:text-[#E28199]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span id="importProgressText" class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA] tabular-nums">Memproses 0 dari 0 laporan...</span>
                </div>
                <span id="importProgressPct" class="text-xs font-bold text-[#8C1B3A] dark:text-[#E28199] tabular-nums">0%</span>
            </div>
            <div class="w-full h-2.5 rounded-full bg-[#EFEBF4] dark:bg-[#171C31] overflow-hidden border border-[#E6E0EB] dark:border-[#2F385C]">
                <div id="importProgressBar" class="h-full opstik-maroon-gradient transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>

        <!-- End-of-Import Summary & Failed Rows Notification -->
        <div id="importResultSummary" class="hidden opstik-card p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span id="resultSummaryIcon" class="w-9 h-9 rounded-xl opstik-maroon-gradient text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <div>
                        <h3 id="resultSummaryTitle" class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Ringkasan Hasil Import</h3>
                        <p id="resultSummaryDesc" class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5 tabular-nums"></p>
                    </div>
                </div>
                <a id="resultGoLaporanBtn" href="{{ route('laporan.index') }}" class="hidden opstik-btn-primary text-xs">
                    Lihat Daftar Laporan
                </a>
            </div>

            <div id="failedRowsWrap" class="hidden rounded-2xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2B1525] p-4 space-y-2.5">
                <div class="text-xs font-bold text-[#6B0F1A] dark:text-[#F8B4C4]">
                    Baris yang Gagal / Dilewati (Silakan perbaiki lalu proses ulang jika perlu):
                </div>
                <ul id="failedRowsList" class="space-y-2 text-xs text-[#6B0F1A] dark:text-[#F8C6D3]"></ul>
            </div>
        </div>

        <!-- Editable Dry-Run Preview Table -->
        <div class="opstik-card overflow-hidden">
            <div class="px-5 py-3.5 border-b border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-2 bg-[#F6F4F8]/70 dark:bg-[#171C31]">
                <div class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">
                    Editor Pratinjau Baris Laporan <span id="selectedImportCount" class="ml-1.5 font-semibold text-[#8C1B3A] dark:text-[#E28199] tabular-nums">(0 baris dipilih)</span>
                </div>
                <button type="button" id="btnExecuteImport" class="opstik-btn-primary text-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Proses &amp; Simpan ke Database
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1680px]">
                    <thead>
                        <tr class="border-b border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8] dark:bg-[#151B30] text-[11px] font-bold uppercase tracking-wide text-[#5C546A] dark:text-[#B0B8D4]">
                            <th class="p-3 w-52">Pilih &amp; Status</th>
                            <th class="p-3 w-40">Tanggal</th>
                            <th class="p-3 w-64">Nama Pekerjaan</th>
                            <th class="p-3 w-64">Link Evidence GDrive</th>
                            <th class="p-3 w-56">Lokasi &amp; Detail</th>
                            <th class="p-3 w-44">Nama PIC</th>
                            <th class="p-3 w-52">Jenis RHK</th>
                            <th class="p-3 w-60">Jenis Pekerjaan</th>
                            <th class="p-3 w-64">Uraian Pekerjaan</th>
                            <th class="p-3 w-64">Anggota Tim</th>
                        </tr>
                    </thead>
                    <tbody id="previewTableBody" class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs"></tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-3 bg-[#F6F4F8]/60 dark:bg-[#171C31]">
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">
                    Baris dengan folder GDrive yang memiliki subfolder otomatis dilewati dan dilaporkan di ringkasan akhir.
                </span>
                <button type="button" id="btnExecuteImportBottom" class="opstik-btn-primary text-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Proses &amp; Simpan ke Database
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const masterData = {
        lokasi: @json(array_values($lokasiOptions)),
        jenis_rhk: @json(array_values($rhkOptions)),
        jenis_pekerjaan: @json(array_values($jenisPekerjaanOptions)),
        tim: @json(array_values($timOptions)),
    };

    const routes = {
        preview: @json(route('laporan.import.preview', [], false)),
        processRow: @json(route('laporan.import.process-row', [], false)),
    };

    // 1. Collapsible Source Panel (mirrors #aiSuggestionPanel behavior)
    const sourcePanel = document.getElementById('importSourcePanel');
    const sourceHeaderRow = document.getElementById('importSourceHeaderRow');
    const sourceIcon = document.getElementById('importSourceIcon');
    const sourceHeadingGroup = document.getElementById('importSourceHeadingGroup');
    const sourceBody = document.getElementById('importSourceBody');
    const btnToggleSource = document.getElementById('btnToggleImportSource');
    const sourceToggleLabel = document.getElementById('sourceToggleLabel');
    const sourceEyeHide = document.getElementById('sourceToggleEyeHide');
    const sourceEyeShow = document.getElementById('sourceToggleEyeShow');
    const SOURCE_HIDE_KEY = 'opstik_hide_import_source';
    let isSourceHidden = localStorage.getItem(SOURCE_HIDE_KEY) === '1';

    function applySourceVisibility() {
        if (!sourceBody || !btnToggleSource) return;
        sourceBody.classList.toggle('hidden', isSourceHidden);
        sourceHeadingGroup?.classList.toggle('hidden', isSourceHidden);
        sourceEyeHide?.classList.toggle('hidden', isSourceHidden);
        sourceEyeShow?.classList.toggle('hidden', !isSourceHidden);

        if (sourcePanel) {
            sourcePanel.classList.toggle('p-5', !isSourceHidden);
            sourcePanel.classList.toggle('sm:p-6', !isSourceHidden);
            sourcePanel.classList.toggle('px-4', isSourceHidden);
            sourcePanel.classList.toggle('py-2.5', isSourceHidden);
            sourcePanel.classList.toggle('sm:px-5', isSourceHidden);
            sourcePanel.classList.toggle('sm:py-2.5', isSourceHidden);
        }
        if (sourceHeaderRow) {
            sourceHeaderRow.classList.toggle('items-start', !isSourceHidden);
            sourceHeaderRow.classList.toggle('items-center', isSourceHidden);
        }
        if (sourceIcon) {
            sourceIcon.classList.toggle('w-9', !isSourceHidden);
            sourceIcon.classList.toggle('h-9', !isSourceHidden);
            sourceIcon.classList.toggle('w-7', isSourceHidden);
            sourceIcon.classList.toggle('h-7', isSourceHidden);
        }
        if (sourceToggleLabel) {
            sourceToggleLabel.textContent = isSourceHidden ? 'Tampilkan' : 'Sembunyikan';
        }
        btnToggleSource.setAttribute('aria-expanded', isSourceHidden ? 'false' : 'true');
    }

    btnToggleSource?.addEventListener('click', () => {
        isSourceHidden = !isSourceHidden;
        localStorage.setItem(SOURCE_HIDE_KEY, isSourceHidden ? '1' : '0');
        applySourceVisibility();
    });
    applySourceVisibility();

    // 2. Source Switch (Upload File Excel <-> Link Spreadsheet)
    let activeSourceType = 'file';
    const switchBtns = document.querySelectorAll('[data-source-switch]');
    const paneFile = document.getElementById('sourcePaneFile');
    const paneSheet = document.getElementById('sourcePaneSheet');

    function setSourceType(type) {
        activeSourceType = type === 'sheet' ? 'sheet' : 'file';
        switchBtns.forEach(btn => {
            const isSelected = btn.dataset.sourceSwitch === activeSourceType;
            btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            btn.className = isSelected
                ? 'source-switch-btn min-h-[38px] inline-flex items-center gap-2 px-4 py-1.5 rounded-xl text-xs font-semibold transition-all duration-300 cursor-pointer opstik-maroon-gradient text-white'
                : 'source-switch-btn min-h-[38px] inline-flex items-center gap-2 px-4 py-1.5 rounded-xl text-xs font-semibold transition-all duration-300 cursor-pointer text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white';
        });
        paneFile?.classList.toggle('hidden', activeSourceType !== 'file');
        paneSheet?.classList.toggle('hidden', activeSourceType !== 'sheet');
        hidePreviewError();
    }

    switchBtns.forEach(btn => btn.addEventListener('click', () => setSourceType(btn.dataset.sourceSwitch)));

    // 3. Excel File Dropzone
    const excelDropzone = document.getElementById('excelDropzone');
    const excelFileInput = document.getElementById('excelFileInput');
    const selectedExcelInfo = document.getElementById('selectedExcelInfo');
    const selectedExcelName = document.getElementById('selectedExcelName');
    const selectedExcelSize = document.getElementById('selectedExcelSize');
    const clearExcelFileBtn = document.getElementById('clearExcelFileBtn');
    const sheetUrlInput = document.getElementById('sheetUrlInput');
    let selectedExcelFile = null;

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function setExcelFile(file) {
        if (!file) {
            selectedExcelFile = null;
            if (excelFileInput) excelFileInput.value = '';
            selectedExcelInfo?.classList.add('hidden');
            return;
        }
        const name = String(file.name || '').toLowerCase();
        if (!/\.(xlsx|xls|csv)$/i.test(name)) {
            showPreviewError('Format file harus .xlsx, .xls, atau .csv ya.');
            return;
        }
        hidePreviewError();
        selectedExcelFile = file;
        if (selectedExcelName) selectedExcelName.textContent = file.name;
        if (selectedExcelSize) selectedExcelSize.textContent = formatBytes(file.size);
        selectedExcelInfo?.classList.remove('hidden');
    }

    excelDropzone?.addEventListener('click', () => excelFileInput?.click());
    excelFileInput?.addEventListener('change', (e) => {
        if (e.target.files?.[0]) setExcelFile(e.target.files[0]);
    });
    clearExcelFileBtn?.addEventListener('click', () => setExcelFile(null));
    excelDropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        excelDropzone.classList.add('border-[#8C1B3A]', 'bg-[#F9EFF2]/60');
    });
    excelDropzone?.addEventListener('dragleave', () => {
        excelDropzone.classList.remove('border-[#8C1B3A]', 'bg-[#F9EFF2]/60');
    });
    excelDropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        excelDropzone.classList.remove('border-[#8C1B3A]', 'bg-[#F9EFF2]/60');
        if (e.dataTransfer?.files?.[0]) {
            setExcelFile(e.dataTransfer.files[0]);
        }
    });

    // 4. Dry-Run Preview Fetch & State
    const previewErrorEl = document.getElementById('importPreviewError');
    const btnRunPreview = document.getElementById('btnRunPreview');
    const previewBtnIcon = document.getElementById('previewBtnIcon');
    const previewBtnSpinner = document.getElementById('previewBtnSpinner');
    const previewBtnText = document.getElementById('previewBtnText');

    const previewSection = document.getElementById('previewSection');
    const previewTableBody = document.getElementById('previewTableBody');
    const sumTotalEl = document.getElementById('sumTotal');
    const sumReadyEl = document.getElementById('sumReady');
    const sumIssuesEl = document.getElementById('sumIssues');
    const sumDuplicatesEl = document.getElementById('sumDuplicates');
    const selectedImportCountEl = document.getElementById('selectedImportCount');

    let previewRows = [];
    let isPreviewLoading = false;
    let isExecutingImport = false;

    function getCurrentVisibility() {
        return document.querySelector('input[name="import_visibility"]:checked')?.value === 'private' ? 'private' : 'team';
    }

    function showPreviewError(msg) {
        if (!previewErrorEl) return;
        previewErrorEl.textContent = msg;
        previewErrorEl.classList.remove('hidden');
    }

    function hidePreviewError() {
        if (!previewErrorEl) return;
        previewErrorEl.classList.add('hidden');
        previewErrorEl.textContent = '';
    }

    function isValidDateString(str) {
        return /^\d{4}-\d{2}-\d{2}$/.test(String(str || '').trim());
    }

    function isValidGdriveUrlClient(url) {
        const v = String(url || '').trim();
        if (!v) return true;
        try {
            const parsed = new URL(v);
            return parsed.hostname === 'drive.google.com' || parsed.hostname === 'docs.google.com';
        } catch (_) {
            return false;
        }
    }

    function evaluateRowStatus(row) {
        const vis = getCurrentVisibility();
        const issues = [];
        if (!isValidDateString(row.tanggal_mulai)) issues.push('Tanggal tidak valid');
        if (!String(row.nama_pekerjaan || '').trim()) issues.push('Nama Pekerjaan kosong');
        if (!String(row.lokasi || '').trim()) issues.push('Lokasi belum dipilih');
        if (vis === 'team') {
            if (!String(row.jenis_rhk || '').trim()) issues.push('Jenis RHK wajib (Tim OpsTIK)');
            if (!String(row.lokasi_detail || '').trim()) issues.push('Detail Lokasi kosong');
            if (!String(row.pic || '').trim()) issues.push('Nama PIC kosong');
            if (!String(row.evidence_url || '').trim()) issues.push('Link Evidence GDrive kosong');
        }
        if (String(row.evidence_url || '').trim() && !isValidGdriveUrlClient(row.evidence_url)) {
            issues.push('URL Evidence bukan link Google Drive');
        }
        if (!String(row.uraian || '').trim()) issues.push('Uraian Pekerjaan kosong');

        const blockingMissing = !isValidDateString(row.tanggal_mulai)
            || !String(row.nama_pekerjaan || '').trim()
            || !String(row.lokasi || '').trim()
            || !String(row.uraian || '').trim()
            || (vis === 'team' && !String(row.jenis_rhk || '').trim())
            || (String(row.evidence_url || '').trim() && !isValidGdriveUrlClient(row.evidence_url));

        row.issues = issues;
        if (blockingMissing) {
            row.status = 'error';
        } else if (issues.length > 0 || row.is_duplicate) {
            row.status = 'warning';
        } else {
            row.status = 'ready';
        }
    }

    function updateSummaryCounters() {
        const total = previewRows.length;
        const ready = previewRows.filter(r => r.status === 'ready').length;
        const issues = previewRows.filter(r => r.status !== 'ready').length;
        const duplicates = previewRows.filter(r => Boolean(r.is_duplicate)).length;
        const selected = previewRows.filter(r => r.included && !r.saved).length;

        if (sumTotalEl) sumTotalEl.textContent = String(total);
        if (sumReadyEl) sumReadyEl.textContent = String(ready);
        if (sumIssuesEl) sumIssuesEl.textContent = String(issues);
        if (sumDuplicatesEl) sumDuplicatesEl.textContent = String(duplicates);
        if (selectedImportCountEl) selectedImportCountEl.textContent = `(${selected} baris dipilih)`;
    }

    function makeStatusBadges(row) {
        const wrap = document.createElement('div');
        wrap.className = 'flex flex-wrap gap-1 mt-1.5';

        const statusBadge = document.createElement('span');
        if (row.status === 'ready') {
            statusBadge.className = 'px-2 py-0.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold';
            statusBadge.textContent = 'Siap';
        } else if (row.status === 'warning') {
            statusBadge.className = 'px-2 py-0.5 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-800 dark:text-amber-300 text-[10px] font-bold';
            statusBadge.textContent = 'Peringatan';
        } else {
            statusBadge.className = 'px-2 py-0.5 rounded-lg bg-[#F9EFF2] dark:bg-[#2B1525] border border-[#B91C2E]/40 text-[#6B0F1A] dark:text-[#F8B4C4] text-[10px] font-bold';
            statusBadge.textContent = 'Error';
        }
        wrap.appendChild(statusBadge);

        if (Array.isArray(row.fuzzy_notes) && row.fuzzy_notes.length > 0) {
            const fuzzyBadge = document.createElement('span');
            fuzzyBadge.className = 'px-2 py-0.5 rounded-lg bg-sky-500/15 border border-sky-500/30 text-sky-800 dark:text-sky-300 text-[10px] font-semibold cursor-help';
            fuzzyBadge.textContent = 'Auto-cocok Master';
            fuzzyBadge.title = row.fuzzy_notes.join(' • ');
            wrap.appendChild(fuzzyBadge);
        }

        if (row.is_duplicate) {
            const dupBadge = document.createElement('span');
            dupBadge.className = 'px-2 py-0.5 rounded-lg bg-amber-500/20 border border-amber-500/40 text-amber-900 dark:text-amber-200 text-[10px] font-bold';
            dupBadge.textContent = 'Kemungkinan duplikat';
            dupBadge.title = 'Judul & tanggal ini mirip dengan laporan yang sudah ada';
            wrap.appendChild(dupBadge);
        }

        return wrap;
    }

    function updateRowStatusCell(tr, row) {
        const badgeContainer = tr.querySelector('[data-role="status-badges"]');
        const issuesContainer = tr.querySelector('[data-role="issues-list"]');
        const execContainer = tr.querySelector('[data-role="exec-status"]');
        const cb = tr.querySelector('[data-role="row-checkbox"]');

        if (badgeContainer) {
            badgeContainer.innerHTML = '';
            badgeContainer.appendChild(makeStatusBadges(row));
        }

        if (issuesContainer) {
            issuesContainer.innerHTML = '';
            if (Array.isArray(row.issues) && row.issues.length > 0) {
                row.issues.forEach(msg => {
                    const line = document.createElement('div');
                    line.className = 'text-[11px] text-[#8C1B3A] dark:text-[#F8B4C4] leading-snug';
                    line.textContent = '• ' + msg;
                    issuesContainer.appendChild(line);
                });
            }
        }

        if (execContainer) {
            execContainer.innerHTML = '';
            if (row.execState === 'processing') {
                const s = document.createElement('span');
                s.className = 'inline-block px-2 py-0.5 rounded-lg bg-[#F6F4F8] dark:bg-[#252D4B] text-[#14101A] dark:text-[#F1F3FA] text-[10px] font-semibold';
                s.textContent = 'Memproses...';
                execContainer.appendChild(s);
            } else if (row.execState === 'saved') {
                const s = document.createElement('span');
                s.className = 'inline-block px-2 py-0.5 rounded-lg bg-emerald-500/20 border border-emerald-500/35 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold';
                s.textContent = 'Tersimpan';
                execContainer.appendChild(s);
            } else if (row.execState === 'failed') {
                const s = document.createElement('span');
                s.className = 'inline-block px-2 py-0.5 rounded-lg bg-[#F9EFF2] dark:bg-[#2B1525] border border-[#B91C2E]/45 text-[#6B0F1A] dark:text-[#F8B4C4] text-[10px] font-bold';
                s.textContent = 'Gagal dilewati';
                execContainer.appendChild(s);
                if (row.execReason) {
                    const r = document.createElement('div');
                    r.className = 'mt-1 text-[11px] text-[#6B0F1A] dark:text-[#F8B4C4] leading-snug';
                    r.textContent = row.execReason;
                    execContainer.appendChild(r);
                }
            }
        }

        if (cb) {
            cb.checked = Boolean(row.included);
            cb.disabled = Boolean(row.saved) || isExecutingImport;
        }
    }

    function renderPreviewTable() {
        if (!previewTableBody) return;
        previewTableBody.innerHTML = '';

        previewRows.forEach((row) => {
            const tr = document.createElement('tr');
            tr.className = 'align-top hover:bg-[#F6F4F8]/55 dark:hover:bg-[#212844]/55 transition-colors';
            tr.dataset.rowNumber = String(row.row_number);

            // Col 1: Checkbox + Row # + Status Badges
            const tdStatus = document.createElement('td');
            tdStatus.className = 'p-3 space-y-1.5';

            const topLabel = document.createElement('label');
            topLabel.className = 'inline-flex items-center gap-2 cursor-pointer font-bold text-[#14101A] dark:text-[#F1F3FA]';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.dataset.role = 'row-checkbox';
            cb.checked = Boolean(row.included);
            cb.className = 'rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]';
            cb.addEventListener('change', () => {
                row.included = cb.checked;
                updateSummaryCounters();
            });
            const rowNumSpan = document.createElement('span');
            rowNumSpan.className = 'tabular-nums';
            rowNumSpan.textContent = `Baris #${row.row_number}`;
            topLabel.append(cb, rowNumSpan);

            const badgesDiv = document.createElement('div');
            badgesDiv.dataset.role = 'status-badges';
            const issuesDiv = document.createElement('div');
            issuesDiv.dataset.role = 'issues-list';
            issuesDiv.className = 'space-y-0.5 pt-0.5';
            const execDiv = document.createElement('div');
            execDiv.dataset.role = 'exec-status';
            execDiv.className = 'pt-1';

            tdStatus.append(topLabel, badgesDiv, issuesDiv, execDiv);

            // Col 2: Tanggal
            const tdDate = document.createElement('td');
            tdDate.className = 'p-3';
            const dateInput = document.createElement('input');
            dateInput.type = 'date';
            dateInput.value = row.tanggal_mulai || '';
            dateInput.className = 'opstik-input text-xs tabular-nums';
            dateInput.addEventListener('change', () => {
                row.tanggal_mulai = dateInput.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdDate.appendChild(dateInput);

            // Col 3: Nama Pekerjaan
            const tdNama = document.createElement('td');
            tdNama.className = 'p-3';
            const namaInput = document.createElement('input');
            namaInput.type = 'text';
            namaInput.value = row.nama_pekerjaan || '';
            namaInput.placeholder = 'Nama pekerjaan...';
            namaInput.className = 'opstik-input text-xs';
            namaInput.addEventListener('input', () => {
                row.nama_pekerjaan = namaInput.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdNama.appendChild(namaInput);

            // Col 4: Link Evidence GDrive
            const tdEvidence = document.createElement('td');
            tdEvidence.className = 'p-3 space-y-1.5';
            const evInput = document.createElement('input');
            evInput.type = 'url';
            evInput.value = row.evidence_url || '';
            evInput.placeholder = 'https://drive.google.com/...';
            evInput.className = 'opstik-input text-xs';
            const evHint = document.createElement('div');
            evHint.className = 'text-[11px] text-[#5C546A] dark:text-[#B0B8D4]';
            evHint.textContent = row.evidence_link_status || (row.evidence_url ? 'Link GDrive siap dicek saat simpan' : 'Kosong');
            evInput.addEventListener('input', () => {
                row.evidence_url = evInput.value.trim();
                evHint.textContent = row.evidence_url
                    ? (isValidGdriveUrlClient(row.evidence_url) ? 'Link GDrive valid' : 'Bukan URL Google Drive')
                    : 'Kosong';
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdEvidence.append(evInput, evHint);

            // Col 5: Lokasi & Lokasi Detail
            const tdLokasi = document.createElement('td');
            tdLokasi.className = 'p-3 space-y-2';
            const lokSelect = document.createElement('select');
            lokSelect.className = 'opstik-input text-xs';
            const lokPlaceholder = document.createElement('option');
            lokPlaceholder.value = '';
            lokPlaceholder.textContent = '-- Pilih Lokasi --';
            lokSelect.appendChild(lokPlaceholder);
            masterData.lokasi.forEach(opt => {
                const o = document.createElement('option');
                o.value = opt;
                o.textContent = opt;
                if (row.lokasi === opt) o.selected = true;
                lokSelect.appendChild(o);
            });
            lokSelect.addEventListener('change', () => {
                row.lokasi = lokSelect.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });

            const lokDetailInput = document.createElement('input');
            lokDetailInput.type = 'text';
            lokDetailInput.value = row.lokasi_detail || '';
            lokDetailInput.placeholder = 'Detail lokasi...';
            lokDetailInput.className = 'opstik-input text-xs';
            lokDetailInput.addEventListener('input', () => {
                row.lokasi_detail = lokDetailInput.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdLokasi.append(lokSelect, lokDetailInput);

            // Col 6: Nama PIC
            const tdPic = document.createElement('td');
            tdPic.className = 'p-3';
            const picInput = document.createElement('input');
            picInput.type = 'text';
            picInput.value = row.pic || '';
            picInput.placeholder = 'Nama PIC...';
            picInput.className = 'opstik-input text-xs';
            picInput.addEventListener('input', () => {
                row.pic = picInput.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdPic.appendChild(picInput);

            // Col 7: Jenis RHK
            const tdRhk = document.createElement('td');
            tdRhk.className = 'p-3';
            const rhkSelect = document.createElement('select');
            rhkSelect.className = 'opstik-input text-xs';
            const rhkPlaceholder = document.createElement('option');
            rhkPlaceholder.value = '';
            rhkPlaceholder.textContent = '-- Pilih Jenis RHK --';
            rhkSelect.appendChild(rhkPlaceholder);
            masterData.jenis_rhk.forEach(opt => {
                const o = document.createElement('option');
                o.value = opt;
                o.textContent = opt;
                if (row.jenis_rhk === opt) o.selected = true;
                rhkSelect.appendChild(o);
            });
            rhkSelect.addEventListener('change', () => {
                row.jenis_rhk = rhkSelect.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdRhk.appendChild(rhkSelect);

            // Col 8: Jenis Pekerjaan (Multi-check)
            const tdJp = document.createElement('td');
            tdJp.className = 'p-3';
            const jpWrap = document.createElement('div');
            jpWrap.className = 'space-y-1 max-h-40 overflow-y-auto pr-1';
            const selectedJpSet = new Set((row.jenis_pekerjaan || []).map(v => String(v).toLowerCase()));
            masterData.jenis_pekerjaan.forEach(jp => {
                const lbl = document.createElement('label');
                lbl.className = 'flex items-start gap-1.5 text-[11px] text-[#1E1928] dark:text-[#F1F3FA] cursor-pointer';
                const jcb = document.createElement('input');
                jcb.type = 'checkbox';
                jcb.value = jp;
                jcb.checked = selectedJpSet.has(jp.toLowerCase());
                jcb.className = 'mt-0.5 rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]';
                jcb.addEventListener('change', () => {
                    row.jenis_pekerjaan = Array.from(jpWrap.querySelectorAll('input[type="checkbox"]:checked')).map(el => el.value);
                });
                const span = document.createElement('span');
                span.className = 'leading-snug';
                span.textContent = jp;
                lbl.append(jcb, span);
                jpWrap.appendChild(lbl);
            });
            tdJp.appendChild(jpWrap);

            // Col 9: Uraian Pekerjaan
            const tdUraian = document.createElement('td');
            tdUraian.className = 'p-3';
            const uraianInput = document.createElement('textarea');
            uraianInput.rows = 4;
            uraianInput.value = row.uraian || '';
            uraianInput.placeholder = 'Satu baris satu poin...';
            uraianInput.className = 'opstik-input text-xs leading-relaxed';
            uraianInput.addEventListener('input', () => {
                row.uraian = uraianInput.value;
                evaluateRowStatus(row);
                updateRowStatusCell(tr, row);
                updateSummaryCounters();
            });
            tdUraian.appendChild(uraianInput);

            // Col 10: Tim Checkboxes (Opsi B)
            const tdTim = document.createElement('td');
            tdTim.className = 'p-3';
            const timWrap = document.createElement('div');
            timWrap.className = 'grid grid-cols-2 gap-1.5 max-h-40 overflow-y-auto pr-1';
            const selectedTimSet = new Set((row.tim || []).map(v => String(v).toLowerCase()));
            masterData.tim.forEach(member => {
                const lbl = document.createElement('label');
                lbl.className = 'flex items-center gap-1.5 px-2 py-1 rounded-lg border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/70 dark:bg-[#1E243D] text-[11px] text-[#1E1928] dark:text-[#F1F3FA] cursor-pointer';
                const tcb = document.createElement('input');
                tcb.type = 'checkbox';
                tcb.value = member;
                tcb.checked = selectedTimSet.has(member.toLowerCase());
                tcb.className = 'rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]';
                tcb.addEventListener('change', () => {
                    row.tim = Array.from(timWrap.querySelectorAll('input[type="checkbox"]:checked')).map(el => el.value);
                });
                const span = document.createElement('span');
                span.className = 'truncate';
                span.textContent = member;
                lbl.append(tcb, span);
                timWrap.appendChild(lbl);
            });
            tdTim.appendChild(timWrap);

            tr.append(tdStatus, tdDate, tdNama, tdEvidence, tdLokasi, tdPic, tdRhk, tdJp, tdUraian, tdTim);
            updateRowStatusCell(tr, row);
            previewTableBody.appendChild(tr);
        });

        updateSummaryCounters();
    }

    // Re-evaluate rows when visibility toggles
    document.querySelectorAll('input[name="import_visibility"]').forEach(radio => {
        radio.addEventListener('change', () => {
            if (!previewRows.length) return;
            previewRows.forEach(row => {
                evaluateRowStatus(row);
                const tr = previewTableBody?.querySelector(`tr[data-row-number="${row.row_number}"]`);
                if (tr) updateRowStatusCell(tr, row);
            });
            updateSummaryCounters();
        });
    });

    async function runDryRunPreview() {
        if (isPreviewLoading || isExecutingImport) return;
        hidePreviewError();

        const formData = new FormData();
        formData.append('source_type', activeSourceType);
        formData.append('visibility', getCurrentVisibility());

        if (activeSourceType === 'file') {
            if (!selectedExcelFile) {
                showPreviewError('Pilih file Excel (.xlsx, .xls, atau .csv) terlebih dahulu.');
                return;
            }
            formData.append('excel_file', selectedExcelFile);
        } else {
            const url = sheetUrlInput?.value.trim() || '';
            if (!url) {
                showPreviewError('Masukkan link Google Spreadsheet terlebih dahulu.');
                sheetUrlInput?.focus();
                return;
            }
            formData.append('sheet_url', url);
        }

        isPreviewLoading = true;
        if (btnRunPreview) btnRunPreview.disabled = true;
        previewBtnIcon?.classList.add('hidden');
        previewBtnSpinner?.classList.remove('hidden');
        if (previewBtnText) previewBtnText.textContent = 'Membaca Data...';

        try {
            const res = await fetch(routes.preview, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.ok === false) {
                const errMsg = data.message
                    || data.errors?.excel_file?.[0]
                    || data.errors?.sheet_url?.[0]
                    || 'Gagal membaca sumber data import. Pastikan format dan akses link sudah sesuai.';
                showPreviewError(errMsg);
                return;
            }

            const rawRows = Array.isArray(data.rows) ? data.rows : [];
            if (!rawRows.length) {
                showPreviewError('Tidak ada baris data laporan yang ditemukan di sumber tersebut.');
                return;
            }

            previewRows = rawRows.map((r, index) => {
                const item = {
                    row_number: r.row_number ?? (index + 2),
                    tanggal_mulai: r.tanggal_mulai || '',
                    nama_pekerjaan: r.nama_pekerjaan || '',
                    evidence_url: r.evidence_url || '',
                    evidence_link_status: r.evidence_link_status || r.evidence_status || '',
                    lokasi: r.lokasi || '',
                    lokasi_detail: r.lokasi_detail || '',
                    pic: r.pic || '',
                    jenis_rhk: r.jenis_rhk || '',
                    jenis_pekerjaan: Array.isArray(r.jenis_pekerjaan) ? r.jenis_pekerjaan : [],
                    uraian: r.uraian || '',
                    tim: Array.isArray(r.tim) ? r.tim : [],
                    status: r.status || 'ready',
                    issues: Array.isArray(r.issues) ? r.issues : [],
                    fuzzy_notes: Array.isArray(r.fuzzy_notes) ? r.fuzzy_notes : [],
                    is_duplicate: Boolean(r.is_duplicate),
                    included: (r.status || 'ready') !== 'error',
                    saved: false,
                    execState: null,
                    execReason: '',
                };
                evaluateRowStatus(item);
                return item;
            });

            document.getElementById('importProgressPanel')?.classList.add('hidden');
            document.getElementById('importResultSummary')?.classList.add('hidden');
            previewSection?.classList.remove('hidden');
            renderPreviewTable();
            previewSection?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            showPreviewError('Gagal menghubungi server saat pratinjau data. Coba lagi sebentar ya.');
        } finally {
            isPreviewLoading = false;
            if (btnRunPreview) btnRunPreview.disabled = false;
            previewBtnIcon?.classList.remove('hidden');
            previewBtnSpinner?.classList.add('hidden');
            if (previewBtnText) previewBtnText.textContent = 'Pratinjau Data (Dry Run)';
        }
    }

    btnRunPreview?.addEventListener('click', runDryRunPreview);

    // Selection helpers
    document.getElementById('btnSelectReady')?.addEventListener('click', () => {
        previewRows.forEach(row => {
            if (!row.saved) {
                row.included = row.status === 'ready';
                const tr = previewTableBody?.querySelector(`tr[data-row-number="${row.row_number}"]`);
                if (tr) updateRowStatusCell(tr, row);
            }
        });
        updateSummaryCounters();
    });
    document.getElementById('btnSelectAll')?.addEventListener('click', () => {
        previewRows.forEach(row => {
            if (!row.saved) {
                row.included = true;
                const tr = previewTableBody?.querySelector(`tr[data-row-number="${row.row_number}"]`);
                if (tr) updateRowStatusCell(tr, row);
            }
        });
        updateSummaryCounters();
    });
    document.getElementById('btnDeselectAll')?.addEventListener('click', () => {
        previewRows.forEach(row => {
            if (!row.saved) {
                row.included = false;
                const tr = previewTableBody?.querySelector(`tr[data-row-number="${row.row_number}"]`);
                if (tr) updateRowStatusCell(tr, row);
            }
        });
        updateSummaryCounters();
    });

    // 5. Sequential Row-by-Row Execution
    const btnExecTop = document.getElementById('btnExecuteImport');
    const btnExecBottom = document.getElementById('btnExecuteImportBottom');
    const progressPanel = document.getElementById('importProgressPanel');
    const progressSpinner = document.getElementById('progressSpinner');
    const progressText = document.getElementById('importProgressText');
    const progressPct = document.getElementById('importProgressPct');
    const progressBar = document.getElementById('importProgressBar');
    const resultSummary = document.getElementById('importResultSummary');
    const resultSummaryDesc = document.getElementById('resultSummaryDesc');
    const resultGoLaporanBtn = document.getElementById('resultGoLaporanBtn');
    const failedRowsWrap = document.getElementById('failedRowsWrap');
    const failedRowsList = document.getElementById('failedRowsList');

    function setExecuteButtonsDisabled(disabled) {
        if (btnExecTop) btnExecTop.disabled = disabled;
        if (btnExecBottom) btnExecBottom.disabled = disabled;
        if (btnRunPreview) btnRunPreview.disabled = disabled;
    }

    async function executeImportBatch() {
        if (isExecutingImport) return;
        const targets = previewRows.filter(r => r.included && !r.saved);
        if (!targets.length) {
            if (typeof window.opstikToast === 'function') {
                window.opstikToast('Pilih minimal 1 baris laporan yang belum tersimpan untuk diproses ya.');
            } else {
                alert('Pilih minimal 1 baris laporan yang belum tersimpan untuk diproses ya.');
            }
            return;
        }

        const batchKey = (window.crypto && typeof window.crypto.randomUUID === 'function')
            ? window.crypto.randomUUID()
            : `batch_${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
        const visibility = getCurrentVisibility();

        isExecutingImport = true;
        setExecuteButtonsDisabled(true);
        resultSummary?.classList.add('hidden');
        progressPanel?.classList.remove('hidden');
        progressSpinner?.classList.remove('hidden');

        let succeededCount = 0;
        const failedRows = [];

        for (let i = 0; i < targets.length; i++) {
            const row = targets[i];
            const currentNum = i + 1;
            const pct = Math.round((i / targets.length) * 100);
            if (progressText) progressText.textContent = `Memproses ${currentNum} dari ${targets.length} laporan...`;
            if (progressPct) progressPct.textContent = `${pct}%`;
            if (progressBar) progressBar.style.width = `${pct}%`;

            row.execState = 'processing';
            row.execReason = '';
            const tr = previewTableBody?.querySelector(`tr[data-row-number="${row.row_number}"]`);
            if (tr) updateRowStatusCell(tr, row);

            try {
                const res = await fetch(routes.processRow, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        batch_key: batchKey,
                        visibility,
                        row_number: row.row_number,
                        tanggal_mulai: row.tanggal_mulai,
                        nama_pekerjaan: row.nama_pekerjaan,
                        evidence_url: row.evidence_url,
                        lokasi: row.lokasi,
                        lokasi_detail: row.lokasi_detail,
                        pic: row.pic,
                        jenis_rhk: row.jenis_rhk,
                        jenis_pekerjaan: row.jenis_pekerjaan,
                        uraian: row.uraian,
                        tim: row.tim,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (res.ok && data.ok === true) {
                    succeededCount += 1;
                    row.saved = true;
                    row.included = false;
                    row.execState = 'saved';
                    row.execReason = '';
                } else {
                    const reason = data.reason
                        || data.message
                        || (data.errors ? Object.values(data.errors).flat().join(', ') : '')
                        || 'Gagal memproses baris laporan.';
                    row.execState = 'failed';
                    row.execReason = reason;
                    failedRows.push({
                        row_number: row.row_number,
                        nama_pekerjaan: row.nama_pekerjaan || '(Tanpa Nama Pekerjaan)',
                        reason,
                    });
                }
            } catch (err) {
                const reason = 'Koneksi terputus saat memproses baris ini.';
                row.execState = 'failed';
                row.execReason = reason;
                failedRows.push({
                    row_number: row.row_number,
                    nama_pekerjaan: row.nama_pekerjaan || '(Tanpa Nama Pekerjaan)',
                    reason,
                });
            }

            if (tr) updateRowStatusCell(tr, row);
            updateSummaryCounters();
        }

        if (progressText) progressText.textContent = `Selesai memproses ${targets.length} dari ${targets.length} laporan.`;
        if (progressPct) progressPct.textContent = '100%';
        if (progressBar) progressBar.style.width = '100%';
        progressSpinner?.classList.add('hidden');

        // Render End-of-Import Summary & Failed List
        if (resultSummaryDesc) {
            resultSummaryDesc.textContent = `${succeededCount} laporan berhasil disimpan ke database, ${failedRows.length} baris gagal / dilewati.`;
        }
        resultGoLaporanBtn?.classList.toggle('hidden', succeededCount === 0);

        if (failedRowsWrap && failedRowsList) {
            failedRowsList.innerHTML = '';
            if (failedRows.length > 0) {
                failedRows.forEach(item => {
                    const li = document.createElement('li');
                    li.className = 'rounded-xl bg-white/80 dark:bg-[#1B2138] border border-[#B91C2E]/25 px-3 py-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1';
                    const left = document.createElement('span');
                    left.className = 'font-bold';
                    left.textContent = `Baris #${item.row_number} — ${item.nama_pekerjaan}`;
                    const right = document.createElement('span');
                    right.className = 'text-[11px] opacity-95';
                    right.textContent = item.reason;
                    li.append(left, right);
                    failedRowsList.appendChild(li);
                });
                failedRowsWrap.classList.remove('hidden');
            } else {
                failedRowsWrap.classList.add('hidden');
            }
        }

        resultSummary?.classList.remove('hidden');
        resultSummary?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        if (typeof window.opstikToast === 'function') {
            window.opstikToast(`Import selesai: ${succeededCount} berhasil, ${failedRows.length} gagal.`);
        }

        isExecutingImport = false;
        setExecuteButtonsDisabled(false);
        // Re-lock already saved checkboxes
        previewRows.forEach(row => {
            const tr = previewTableBody?.querySelector(`tr[data-row-number="${row.row_number}"]`);
            if (tr) updateRowStatusCell(tr, row);
        });
    }

    btnExecTop?.addEventListener('click', executeImportBatch);
    btnExecBottom?.addEventListener('click', executeImportBatch);
});
</script>
@endpush
