@php
    $isEdit = isset($laporan) && $laporan?->exists;
    $currentVisibility = old('visibility', $laporan->visibility ?? 'team');
    $selectedJenisPekerjaan = old('jenis_pekerjaan', $laporan->jenis_pekerjaan ?? []);
    if (!is_array($selectedJenisPekerjaan)) {
        $selectedJenisPekerjaan = array_filter(array_map('trim', explode(',', (string) $selectedJenisPekerjaan)));
    }
    $selectedJenisPekerjaanLower = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $selectedJenisPekerjaan);
    $selectedTim = old('tim', $laporan->tim ?? []);
    if (!is_array($selectedTim)) {
        $selectedTim = array_filter(array_map('trim', explode(',', (string) $selectedTim)));
    }
    $selectedTimLower = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $selectedTim);
    $existingEvidence = is_array($laporan?->evidence) ? $laporan->evidence : [];
    $oldGdrivePaths = old('gdrive_evidence_paths', []);
    $initialGdriveEvidence = [];
    if (is_array($oldGdrivePaths)) {
        foreach ($oldGdrivePaths as $gPath) {
            if (is_string($gPath) && $gPath !== '') {
                $initialGdriveEvidence[] = [
                    'path' => $gPath,
                    'url' => \App\Services\ReportUploadService::resolvePublicUrl($gPath),
                    'name' => basename($gPath),
                ];
            }
        }
    }
    $lokasiOptions = $lokasiOptions ?? \App\Services\MasterDataService::options('lokasi');
    $rhkOptions = $jenisRhkOptions ?? \App\Services\MasterDataService::options('jenis_rhk');
    $jenisPekerjaanOptions = $jenisPekerjaanOptions ?? \App\Services\MasterDataService::options('jenis_pekerjaan');
    $timOptions = $timOptions ?? \App\Services\MasterDataService::options('tim');

    if ($isEdit) {
        if (is_string($laporan->lokasi) && $laporan->lokasi !== '' && ! in_array($laporan->lokasi, $lokasiOptions, true)) {
            $lokasiOptions[] = $laporan->lokasi;
        }
        if (is_string($laporan->jenis_rhk) && $laporan->jenis_rhk !== '' && ! in_array($laporan->jenis_rhk, $rhkOptions, true)) {
            $rhkOptions[] = $laporan->jenis_rhk;
        }
        foreach ((array) ($laporan->jenis_pekerjaan ?? []) as $legacyJp) {
            if (is_string($legacyJp) && $legacyJp !== '' && ! in_array($legacyJp, $jenisPekerjaanOptions, true)) {
                $jenisPekerjaanOptions[] = $legacyJp;
            }
        }
        foreach ((array) ($laporan->tim ?? []) as $legacyTim) {
            if (is_string($legacyTim) && $legacyTim !== '' && ! in_array($legacyTim, $timOptions, true)) {
                $timOptions[] = $legacyTim;
            }
        }
    }
@endphp

<div class="space-y-6" id="laporanFormRoot" data-is-edit="{{ $isEdit ? '1' : '0' }}" data-laporan-id="{{ $isEdit ? $laporan->id : '' }}" data-has-existing-evidence="{{ count($existingEvidence) > 0 ? '1' : '0' }}">
    @if (!empty($isDuplicate))
        <div class="rounded-2xl border border-[#E6D0D7] dark:border-[#8C1B3A]/45 bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 px-4 py-3.5 flex items-start gap-3">
            <span class="mt-0.5 inline-flex w-6 h-6 rounded-xl opstik-maroon-gradient text-white items-center justify-center shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
            </span>
            <div class="text-xs text-[#6B0F1A] dark:text-[#F8C6D3] space-y-0.5">
                <div class="font-semibold">
                    Mode Duplikat: Data udah disalin dari laporan sebelumnya. Tinggal sesuaikan tanggal dan upload foto evidence barunya ya.
                </div>
                @if (!empty($duplicateSourceTitle))
                    <div class="text-[11px] opacity-85">Sumber laporan: <span class="font-semibold">{{ $duplicateSourceTitle }}</span></div>
                @endif
            </div>
        </div>
    @endif

    <!-- Visibility Segmented Selector -->
    <div class="opstik-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Pilih Visibilitas Laporan</h2>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-3.5" id="visibilitySelector">
            <label class="relative cursor-pointer block">
                <input type="radio" name="visibility" value="team" class="peer sr-only" {{ $currentVisibility === 'team' ? 'checked' : '' }}>
                <div class="h-full rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] p-4 transition-all duration-300 peer-checked:border-[#8C1B3A] peer-checked:bg-[#F9EFF2] dark:peer-checked:bg-[#8C1B3A]/15 peer-checked:ring-1 peer-checked:ring-[#8C1B3A]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl bg-[#F3DFE5] dark:bg-[#8C1B3A]/30 border border-[#B91C2E]/25 text-[#6B0F1A] dark:text-[#F8C6D3] text-[11px] font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Tim Opstik
                        </span>
                    </div>
                    <div class="mt-2.5 text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Tim Opstik &mdash; Masuk Data Tim</div>
                    <p class="mt-1 text-xs text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">Bakal muncul di daftar tim, statistik Dashboard, dan Kalender bareng. RHK &amp; foto evidence wajib diisi ya.</p>
                </div>
            </label>

            <label class="relative cursor-pointer block">
                <input type="radio" name="visibility" value="private" class="peer sr-only" {{ $currentVisibility === 'private' ? 'checked' : '' }}>
                <div class="h-full rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] p-4 transition-all duration-300 peer-checked:border-[#14101A] dark:peer-checked:border-[#C43A5B] peer-checked:bg-[#F6F4F8] dark:peer-checked:bg-[#252D4B] peer-checked:ring-1 peer-checked:ring-[#14101A] dark:peer-checked:ring-[#C43A5B]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#252D4B] text-white text-[11px] font-bold">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Private
                        </span>
                    </div>
                    <div class="mt-2.5 text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Private &mdash; Cuma Buat Kamu</div>
                    <p class="mt-1 text-xs text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed">Cuma bisa dilihat, diedit, dan diekspor sama akun kamu aja. Jenis RHK &amp; foto evidence nggak wajib, opsional kok!</p>
                </div>
            </label>
        </div>
    </div>

    <!-- Main Work Details & AI Recommender -->
    <div class="opstik-card p-5 sm:p-6 space-y-5">
        <div class="border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3.5 flex items-center justify-between">
            <div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Detail Pekerjaan &amp; Uraian Kerja</h2>
            </div>
        </div>

        <div class="grid md:grid-cols-12 gap-4">
            <div class="md:col-span-12">
                <label for="nama_pekerjaan" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    Nama Pekerjaan <span class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="nama_pekerjaan" name="nama_pekerjaan"
                       value="{{ old('nama_pekerjaan', $laporan->nama_pekerjaan ?? '') }}"
                       placeholder="Contoh: Benerin jaringan Wi-Fi dan setting Zoom hybrid Ruang Rapat Lantai 3"
                       class="opstik-input text-sm font-medium" required>
                <div id="duplicateWarningBanner" class="hidden mt-2.5 rounded-xl border border-amber-300 dark:border-amber-500/40 bg-amber-50/95 dark:bg-amber-950/40 px-3.5 py-2.5 flex items-start justify-between gap-3" role="status" aria-live="polite">
                    <div class="flex items-start gap-2.5 text-xs text-amber-900 dark:text-amber-200">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div>
                            <span id="duplicateWarningText" class="font-semibold">Kemungkinan duplikat laporan nich, soalnya udah ada yang sama laporannya</span>
                            <span class="block text-[11px] opacity-85 mt-0.5">Tetap bisa disimpan kok kalau memang laporan baru.</span>
                        </div>
                    </div>
                    <button type="button" id="dismissDuplicateWarningBtn" class="text-amber-800 dark:text-amber-200 hover:opacity-75 p-0.5 rounded-lg cursor-pointer shrink-0" aria-label="Tutup peringatan duplikat">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            <!-- AI Description Suggestion Panel -->
            <div class="md:col-span-12 rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8] dark:bg-[#1B2138] p-4 sm:p-5 transition-all duration-200" id="aiSuggestionPanel">
                <div id="aiPanelHeaderRow" class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0 flex-1">
                        <span id="aiPanelIcon" class="inline-flex items-center justify-center w-9 h-9 rounded-full opstik-maroon-gradient text-white text-base shadow-sm shrink-0" aria-hidden="true">&#10024;</span>
                        <div id="aiPanelHeadingGroup" class="min-w-0 flex-1">
                            <div id="aiTitleRow" class="flex flex-wrap items-center gap-2">
                                <span id="aiPanelTitle" class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">Rekomendasi Deskripsi Pekerjaan</span>
                                <span id="aiSourceBadge" class="px-2.5 py-0.5 rounded-xl bg-white dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C] text-[11px] font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                                    Local AI Engine
                                </span>
                            </div>
                            <p id="aiPanelSubtitle" class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">Bisa bikinin 4 pilihan uraian kerja rapi yang pas sama tugas dirimu, nih.</p>
                        </div>
                    </div>
                    <button type="button" id="btnToggleAiPanel" aria-expanded="true" aria-controls="aiPanelBody" class="opstik-btn-outline text-xs shrink-0 ml-auto">
                        <svg id="aiToggleEyeHide" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        <svg id="aiToggleEyeShow" class="w-3.5 h-3.5 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span id="aiToggleLabel">Sembunyikan</span>
                    </button>
                </div>

                <div id="aiPanelActions" class="mt-3 flex flex-wrap items-center gap-2">
                    <button type="button" id="btnFetchAi" class="opstik-btn-obsidian text-xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        Buat Rekomendasi AI
                    </button>
                    <button type="button" id="btnRefreshAi" class="opstik-btn-outline text-xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Refresh Ide Lain
                    </button>
                </div>

                <div id="aiPanelBody">
                    <div id="aiStatusMessage" class="mt-3 text-xs text-[#5C546A] dark:text-[#B0B8D4] hidden"></div>
                    <div id="aiCardsGrid" class="mt-3.5 grid md:grid-cols-2 gap-3 hidden transition-opacity duration-300"></div>
                </div>
            </div>

            <div class="md:col-span-12">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label for="uraian" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                        Uraian Pekerjaan <span class="text-[#B91C2E]">*</span>
                    </label>
                    <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Satu baris = satu poin pas di-preview &amp; Word, ya</span>
                </div>
                <textarea id="uraian" name="uraian" rows="6"
                          placeholder="Tulis poin kerjanya per baris di sini, atau klik aja 'Pakai Deskripsi' dari panel AI di atas..."
                          class="opstik-input leading-relaxed" required>{{ old('uraian', $laporan->uraian ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <!-- Schedule, Location & RHK -->
    <div class="opstik-card p-5 sm:p-6 space-y-5">
        <div class="border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3.5">
            <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Jadwal, Lokasi &amp; Kategori RHK</h2>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label for="tanggal_mulai" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    Tanggal Mulai <span class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="tanggal_mulai" name="tanggal_mulai"
                       value="{{ old('tanggal_mulai', $laporan?->tanggal_mulai?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                       placeholder="dd/mm/yyyy" autocomplete="off"
                       class="opstik-input opstik-datepicker" required>
            </div>

            <div>
                <label for="tanggal_selesai" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    Tanggal Selesai <span class="text-[11px] font-normal text-[#8C83A0] dark:text-[#9AA3C2]">(Opsional)</span>
                </label>
                <input type="text" id="tanggal_selesai" name="tanggal_selesai"
                       value="{{ old('tanggal_selesai', $laporan?->tanggal_selesai?->format('Y-m-d') ?? '') }}"
                       placeholder="dd/mm/yyyy" autocomplete="off"
                       class="opstik-input opstik-datepicker">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="jenis_rhk" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                        Jenis RHK <span id="rhkRequiredMark" class="text-[#B91C2E]">*</span>
                    </label>
                    <span id="rhkOptionalBadge" class="hidden px-2 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#252D4B] text-white text-[10px] font-semibold">Opsional</span>
                </div>
                <select id="jenis_rhk" name="jenis_rhk" class="opstik-input" {{ $currentVisibility === 'team' ? 'required' : '' }}>
                    <option value="">-- Pilih Jenis RHK --</option>
                    @foreach ($rhkOptions as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_rhk', $laporan->jenis_rhk ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
                <div class="mt-1.5 flex items-center justify-between gap-2">
                    <p id="rhkHelperText" class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Wajib diisi nih buat laporan Tim Opstik.</p>
                    <button type="button" id="clearRhkBtn" class="hidden text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199] hover:underline cursor-pointer">Kosongkan</button>
                </div>
            </div>

            <div>
                <label for="lokasi" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    Lokasi <span class="text-[#B91C2E]">*</span>
                </label>
                <select id="lokasi" name="lokasi" class="opstik-input" required>
                    <option value="">-- Pilih Lokasi --</option>
                    @foreach ($lokasiOptions as $lok)
                        <option value="{{ $lok }}" {{ old('lokasi', $laporan->lokasi ?? '') === $lok ? 'selected' : '' }}>{{ $lok }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="lokasi_detail" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    Detail Lokasi <span id="lokasiDetailRequiredMark" class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="lokasi_detail" name="lokasi_detail"
                       value="{{ old('lokasi_detail', $laporan->lokasi_detail ?? '') }}"
                       placeholder="Contoh: Ruang Rapat Lt. 2 / Aula"
                       class="opstik-input">
            </div>

            <div>
                <label for="pic" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    PIC / Pemohon <span id="picRequiredMark" class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="pic" name="pic"
                       value="{{ old('pic', $laporan->pic ?? '') }}"
                       placeholder="Nama PIC atau unit yang minta"
                       class="opstik-input">
            </div>
        </div>

        <!-- Jenis Pekerjaan & Tim -->
        <div class="grid md:grid-cols-2 gap-6 pt-3 border-t border-[#E6E0EB] dark:border-[#2F385C]">
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-2.5">Jenis Pekerjaan</label>
                <div class="space-y-2">
                    @foreach ($jenisPekerjaanOptions as $jp)
                        @php
                            $jpLower = mb_strtolower($jp);
                            $isJpChecked = in_array($jpLower, $selectedJenisPekerjaanLower, true)
                                || ($jp === 'Supporting Jaringan dan Perangkat TIK' && in_array('support jaringan(hanya pasang jaringan)', $selectedJenisPekerjaanLower, true));
                        @endphp
                        <label class="flex items-start gap-2.5 p-2.5 min-h-[42px] rounded-xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/60 dark:bg-[#1E243D] hover:border-[#8C1B3A] cursor-pointer text-xs transition-colors">
                            <input type="checkbox" name="jenis_pekerjaan[]" value="{{ $jp }}"
                                   {{ $isJpChecked ? 'checked' : '' }}
                                   class="mt-0.5 rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                            <span class="font-medium text-[#1E1928] dark:text-[#F1F3FA]">{{ $jp }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-2.5">Anggota Tim yang Ikut</label>
                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach ($timOptions as $member)
                        <label class="flex items-center gap-2.5 p-2.5 min-h-[42px] rounded-xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/60 dark:bg-[#1E243D] hover:border-[#8C1B3A] cursor-pointer text-xs transition-colors">
                            <input type="checkbox" name="tim[]" value="{{ $member }}"
                                   {{ in_array(mb_strtolower($member), $selectedTimLower, true) ? 'checked' : '' }}
                                   class="rounded border-[#DDD5E4] dark:border-[#36416B] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                            <span class="font-medium text-[#1E1928] dark:text-[#F1F3FA] truncate">{{ $member }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Unlimited Evidence & Bukti Permintaan Upload -->
    <div class="opstik-card p-5 sm:p-6 space-y-5">
        <div class="border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3.5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">Foto Kegiatan &amp; Bukti Permintaan</h2>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/40 text-[#6B0F1A] dark:text-[#F8C6D3] text-xs font-semibold">
                Ukuran file bebas, nggak dibatesin!
            </span>
        </div>

        @if ($isEdit)
            <input type="hidden" name="evidence_sync" value="1">
        @endif

        @if ($isEdit && count($existingEvidence) > 0)
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <span class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Foto Evidence yang Udah Kesimpan ({{ count($existingEvidence) }})</span>
                    <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Lepas centangnya aja kalau mau hapus foto dari laporan ini</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                    @foreach ($existingEvidence as $path)
                        @php
                            $imgUrl = \App\Services\ReportUploadService::resolvePublicUrl($path);
                        @endphp
                        <label class="group relative border border-[#E6E0EB] dark:border-[#2F385C] rounded-2xl overflow-hidden bg-white dark:bg-[#1E243D] cursor-pointer">
                            <input type="checkbox" name="keep_evidence[]" value="{{ $path }}" checked
                                   class="peer sr-only existing-evidence-checkbox">
                            <div class="aspect-square bg-[#F6F4F8] dark:bg-[#171C31] overflow-hidden peer-checked:opacity-100 opacity-35 transition-opacity">
                                <img src="{{ $imgUrl }}" alt="Evidence" class="w-full h-full object-cover">
                            </div>
                            <div class="p-2 bg-white dark:bg-[#1E243D] border-t border-[#E6E0EB] dark:border-[#2F385C] flex items-center justify-between text-[11px]">
                                <span class="truncate text-[#5C546A] dark:text-[#B0B8D4]">{{ basename($path) }}</span>
                                <span class="text-[#8C1B3A] dark:text-[#F08FA6] font-bold peer-checked:inline hidden">Simpan</span>
                            </div>
                            <div class="absolute top-2 right-2 w-6 h-6 rounded-lg opstik-maroon-gradient text-white text-xs font-bold hidden peer-checked:flex items-center justify-center shadow">&check;</div>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid md:grid-cols-12 gap-5">
            <div class="md:col-span-8">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label for="evidenceInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">
                        Upload Foto Kegiatan (Evidence) <span id="evidenceRequiredMark" class="text-[#B91C2E]">*</span>
                    </label>
                    <span id="evidenceHint" class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Bisa upload banyak sekaligus, ukuran file bebas!</span>
                </div>

                <div id="evidenceDropzone"
                     class="rounded-2xl border-2 border-dashed border-[#D6CEE0] dark:border-[#36416B] bg-[#F6F4F8]/70 dark:bg-[#1B2138] hover:border-[#8C1B3A] hover:bg-[#F9EFF2]/50 dark:hover:bg-[#8C1B3A]/10 transition-all duration-300 p-6 sm:p-8 text-center cursor-pointer">
                    <input type="file" id="evidenceInput" name="evidence[]" multiple accept="image/*,.heic,.heif,.avif,.jfif,.tiff,.tif,.webp,.bmp,.svg,.ico" class="hidden">
                    <svg class="mx-auto w-9 h-9 text-[#8C83A0] dark:text-[#9AA3C2]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <div class="mt-2.5 text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">Klik aja buat pilih foto atau seret gambarnya ke sini (bisa juga seret link Google Drive)</div>
                    <div class="mt-1 text-xs text-[#5C546A] dark:text-[#B0B8D4]">Support semua format gambar (JPG, PNG, WEBP, AVIF, HEIC, GIF, BMP, TIFF, SVG) &mdash; <strong class="text-[#8C1B3A] dark:text-[#F08FA6]">Ukuran file bebas</strong> (file PDF, Word, ZIP, dan EXE ditolak)</div>
                </div>

                <div class="mt-3 rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/70 dark:bg-[#1B2138] p-3.5 space-y-2.5 transition-colors" id="gdriveEvidenceBox">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="gdriveEvidenceUrl" class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#8C1B3A] dark:text-[#E28199]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                            <span>Ambil Foto Evidence dari Google Drive <span class="font-normal text-[#8C83A0] dark:text-[#9AA3C2]">(Opsional)</span></span>
                        </label>
                        <span class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">Tempel atau seret link file/folder GDrive</span>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="url" id="gdriveEvidenceUrl" name="gdrive_evidence_url"
                               value="{{ old('gdrive_evidence_url', '') }}"
                               placeholder="https://drive.google.com/file/d/... atau .../drive/folders/..."
                               class="opstik-input flex-1 text-xs">
                        <button type="button" id="btnFetchGdrive" class="opstik-btn-obsidian text-xs shrink-0 whitespace-nowrap">
                            <svg id="gdriveFetchIcon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <svg id="gdriveFetchSpinner" class="w-3.5 h-3.5 animate-spin hidden" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                            <span id="gdriveFetchBtnText">Ambil Foto GDrive</span>
                        </button>
                    </div>
                    <div id="gdriveStatusMessage" class="hidden text-xs rounded-xl px-3 py-2 border"></div>
                    <div id="gdriveHiddenInputs" class="hidden"></div>
                </div>

                <div id="evidencePreviewGrid" class="mt-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3 hidden"></div>
            </div>

            <div class="md:col-span-4">
                <label for="bukti_permintaan" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                    Bukti Tiket/Surat/Instruksi/Pesan Permintaan <span class="text-[11px] font-normal text-[#8C83A0] dark:text-[#9AA3C2]">(Opsional)</span>
                </label>
                <div class="rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/70 dark:bg-[#1B2138] p-4 space-y-2.5">
                    <input type="file" id="bukti_permintaan" name="bukti_permintaan" accept="image/*,.pdf"
                           class="block w-full text-xs text-[#5C546A] dark:text-[#B0B8D4] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#14101A] dark:file:bg-[#252D4B] file:text-white hover:file:bg-[#6B0F1A] cursor-pointer">
                    <div id="buktiPreviewInfo" class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Belum ada file yang dipilih</div>
                    @if ($isEdit && $laporan->bukti_permintaan)
                        <div class="pt-2.5 border-t border-[#E6E0EB] dark:border-[#2F385C] text-xs">
                            <span class="text-[#5C546A] dark:text-[#B0B8D4]">Udah kesimpan:</span>
                            <a href="{{ \App\Services\ReportUploadService::resolvePublicUrl($laporan->bukti_permintaan) }}" target="_blank"
                               class="font-semibold text-[#8C1B3A] dark:text-[#E28199] hover:underline break-all">
                                {{ basename($laporan->bukti_permintaan) }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('laporanFormRoot');
    const isEdit = root?.dataset.isEdit === '1';
    const hasExistingEvidence = root?.dataset.hasExistingEvidence === '1';

    // 1. Visibility Toggle Rules
    const visRadios = document.querySelectorAll('input[name="visibility"]');
    const rhkSelect = document.getElementById('jenis_rhk');
    const rhkRequiredMark = document.getElementById('rhkRequiredMark');
    const rhkOptionalBadge = document.getElementById('rhkOptionalBadge');
    const rhkHelperText = document.getElementById('rhkHelperText');
    const clearRhkBtn = document.getElementById('clearRhkBtn');
    const lokasiDetailInput = document.getElementById('lokasi_detail');
    const lokasiDetailMark = document.getElementById('lokasiDetailRequiredMark');
    const picInput = document.getElementById('pic');
    const picMark = document.getElementById('picRequiredMark');
    const evidenceInput = document.getElementById('evidenceInput');
    const evidenceRequiredMark = document.getElementById('evidenceRequiredMark');
    const evidenceHint = document.getElementById('evidenceHint');

    function syncVisibilityUI() {
        const selected = document.querySelector('input[name="visibility"]:checked')?.value || 'team';
        const isPrivate = selected === 'private';

        if (isPrivate) {
            rhkSelect.removeAttribute('required');
            rhkRequiredMark.classList.add('hidden');
            rhkOptionalBadge.classList.remove('hidden');
            rhkHelperText.textContent = 'Opsional buat laporan Private (boleh dikosongin aja).';
            clearRhkBtn.classList.toggle('hidden', !rhkSelect.value);

            lokasiDetailInput.removeAttribute('required');
            lokasiDetailMark.classList.add('hidden');
            picInput.removeAttribute('required');
            picMark.classList.add('hidden');

            evidenceRequiredMark.classList.add('hidden');
            evidenceHint.textContent = 'Opsional buat laporan Private • Ukuran file bebas';
        } else {
            rhkSelect.setAttribute('required', 'required');
            rhkRequiredMark.classList.remove('hidden');
            rhkOptionalBadge.classList.add('hidden');
            rhkHelperText.textContent = 'Wajib diisi nih buat laporan Tim Opstik.';
            clearRhkBtn.classList.add('hidden');

            if (!isEdit) {
                lokasiDetailInput.setAttribute('required', 'required');
                picInput.setAttribute('required', 'required');
                lokasiDetailMark.classList.remove('hidden');
                picMark.classList.remove('hidden');
            }

            if (!isEdit && !hasExistingEvidence) {
                evidenceRequiredMark.classList.remove('hidden');
            }
            evidenceHint.textContent = 'Bisa upload banyak sekaligus, ukuran file bebas!';
        }
    }

    visRadios.forEach(r => r.addEventListener('change', syncVisibilityUI));
    rhkSelect.addEventListener('change', () => {
        const isPrivate = (document.querySelector('input[name="visibility"]:checked')?.value || 'team') === 'private';
        clearRhkBtn.classList.toggle('hidden', !isPrivate || !rhkSelect.value);
    });
    clearRhkBtn.addEventListener('click', () => {
        rhkSelect.value = '';
        clearRhkBtn.classList.add('hidden');
    });
    syncVisibilityUI();

    // 2. AI Description Recommender with Refresh Ide Lain (variant + exclude_texts)
    const namaInput = document.getElementById('nama_pekerjaan');
    const uraianInput = document.getElementById('uraian');
    const lokasiInput = document.getElementById('lokasi');
    const aiSuggestionPanel = document.getElementById('aiSuggestionPanel');
    const aiPanelHeaderRow = document.getElementById('aiPanelHeaderRow');
    const aiPanelIcon = document.getElementById('aiPanelIcon');
    const aiPanelHeadingGroup = document.getElementById('aiPanelHeadingGroup');
    const aiTitleRow = document.getElementById('aiTitleRow');
    const aiPanelTitle = document.getElementById('aiPanelTitle');
    const aiPanelActions = document.getElementById('aiPanelActions');
    const btnFetchAi = document.getElementById('btnFetchAi');
    const btnRefreshAi = document.getElementById('btnRefreshAi');
    const btnToggleAiPanel = document.getElementById('btnToggleAiPanel');
    const aiPanelBody = document.getElementById('aiPanelBody');
    const aiPanelSubtitle = document.getElementById('aiPanelSubtitle');
    const aiToggleLabel = document.getElementById('aiToggleLabel');
    const aiToggleEyeHide = document.getElementById('aiToggleEyeHide');
    const aiToggleEyeShow = document.getElementById('aiToggleEyeShow');
    const aiStatus = document.getElementById('aiStatusMessage');
    const aiCardsGrid = document.getElementById('aiCardsGrid');
    const aiSourceBadge = document.getElementById('aiSourceBadge');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const AI_HIDE_STORAGE_KEY = 'opstik_hide_ai_panel';

    let isAiPanelHidden = localStorage.getItem(AI_HIDE_STORAGE_KEY) === '1';

    function applyAiPanelVisibility() {
        if (!btnToggleAiPanel || !aiPanelBody) return;
        aiPanelBody.classList.toggle('hidden', isAiPanelHidden);
        aiPanelActions?.classList.toggle('hidden', isAiPanelHidden);
        aiPanelHeadingGroup?.classList.toggle('hidden', isAiPanelHidden);
        aiTitleRow?.classList.toggle('hidden', isAiPanelHidden);
        aiPanelTitle?.classList.toggle('hidden', isAiPanelHidden);
        aiSourceBadge?.classList.toggle('hidden', isAiPanelHidden);
        aiPanelSubtitle?.classList.toggle('hidden', isAiPanelHidden);
        btnFetchAi?.classList.toggle('hidden', isAiPanelHidden);
        btnRefreshAi?.classList.toggle('hidden', isAiPanelHidden);
        aiToggleEyeHide?.classList.toggle('hidden', isAiPanelHidden);
        aiToggleEyeShow?.classList.toggle('hidden', !isAiPanelHidden);

        if (aiSuggestionPanel) {
            aiSuggestionPanel.classList.toggle('p-4', !isAiPanelHidden);
            aiSuggestionPanel.classList.toggle('sm:p-5', !isAiPanelHidden);
            aiSuggestionPanel.classList.toggle('px-4', isAiPanelHidden);
            aiSuggestionPanel.classList.toggle('py-2.5', isAiPanelHidden);
            aiSuggestionPanel.classList.toggle('sm:px-5', isAiPanelHidden);
            aiSuggestionPanel.classList.toggle('sm:py-2.5', isAiPanelHidden);
        }
        if (aiPanelHeaderRow) {
            aiPanelHeaderRow.classList.toggle('items-start', !isAiPanelHidden);
            aiPanelHeaderRow.classList.toggle('items-center', isAiPanelHidden);
        }
        if (aiPanelIcon) {
            aiPanelIcon.classList.toggle('w-9', !isAiPanelHidden);
            aiPanelIcon.classList.toggle('h-9', !isAiPanelHidden);
            aiPanelIcon.classList.toggle('w-7', isAiPanelHidden);
            aiPanelIcon.classList.toggle('h-7', isAiPanelHidden);
            aiPanelIcon.classList.toggle('text-[11px]', isAiPanelHidden);
            aiPanelIcon.classList.toggle('text-xs', !isAiPanelHidden);
        }
        if (aiToggleLabel) {
            aiToggleLabel.textContent = isAiPanelHidden ? 'Tampilkan' : 'Sembunyikan';
        }
        btnToggleAiPanel.setAttribute('aria-expanded', isAiPanelHidden ? 'false' : 'true');
    }

    btnToggleAiPanel?.addEventListener('click', () => {
        isAiPanelHidden = !isAiPanelHidden;
        localStorage.setItem(AI_HIDE_STORAGE_KEY, isAiPanelHidden ? '1' : '0');
        applyAiPanelVisibility();
    });
    applyAiPanelVisibility();

    let aiDebounceTimer = null;
    let lastFetchedQuery = '';
    let aiVariant = 0;
    let currentAiTexts = [];

    function renderAiCards(suggestions) {
        aiCardsGrid.style.opacity = '0.35';
        aiCardsGrid.innerHTML = '';
        aiCardsGrid.classList.remove('hidden');
        currentAiTexts = [];

        suggestions.forEach((item) => {
            if (item.text) {
                currentAiTexts.push(item.text);
            }

            const card = document.createElement('div');
            card.className = 'bg-white dark:bg-[#1E243D] border border-[#E6E0EB] dark:border-[#2F385C] rounded-2xl p-4 flex flex-col justify-between gap-3 hover:border-[#8C1B3A] transition-all duration-300';

            const header = document.createElement('div');
            const title = document.createElement('div');
            title.className = 'text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]';
            title.textContent = item.title || 'Pilihan Uraian';

            const summary = document.createElement('div');
            summary.className = 'text-[11px] text-[#5C546A] dark:text-[#B0B8D4] mt-0.5';
            summary.textContent = item.summary || '';

            const preview = document.createElement('pre');
            preview.className = 'mt-2.5 text-xs font-sans text-[#1E1928] dark:text-[#F1F3FA] whitespace-pre-wrap bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C] rounded-xl p-3 leading-relaxed max-h-36 overflow-y-auto';
            preview.textContent = item.text || '';

            header.append(title, summary, preview);

            const actions = document.createElement('div');
            actions.className = 'flex items-center gap-2 pt-1';

            const useBtn = document.createElement('button');
            useBtn.type = 'button';
            useBtn.className = 'opstik-btn-primary text-xs py-1.5 px-3 flex-1';
            useBtn.textContent = 'Pakai Deskripsi';
            useBtn.addEventListener('click', () => {
                uraianInput.value = item.text || '';
                uraianInput.focus();
            });

            const appendBtn = document.createElement('button');
            appendBtn.type = 'button';
            appendBtn.className = 'opstik-btn-outline text-xs py-1.5 px-3';
            appendBtn.textContent = '+ Tambahkan';
            appendBtn.addEventListener('click', () => {
                const current = uraianInput.value.trim();
                uraianInput.value = current ? `${current}\n${item.text || ''}` : (item.text || '');
                uraianInput.focus();
            });

            actions.append(useBtn, appendBtn);
            card.append(header, actions);
            aiCardsGrid.appendChild(card);
        });

        requestAnimationFrame(() => {
            aiCardsGrid.style.opacity = '1';
        });
    }

    async function fetchAiRecommendations(mode = 'auto') {
        const nama = namaInput.value.trim();
        if (nama.length < 4) {
            if (mode !== 'auto') {
                aiStatus.textContent = 'Isi minimal 4 huruf dulu di Nama Pekerjaan ya, biar AI-nya jalan.';
                aiStatus.classList.remove('hidden');
            }
            return;
        }

        if (mode === 'auto' && nama === lastFetchedQuery) return;

        if (mode === 'refresh') {
            aiVariant += 1;
        } else {
            aiVariant = 0;
            currentAiTexts = [];
        }

        lastFetchedQuery = nama;
        const checkedJenis = Array.from(document.querySelectorAll('input[name="jenis_pekerjaan[]"]:checked')).map(el => el.value);

        aiStatus.textContent = mode === 'refresh'
            ? 'Lagi nyari ide uraian lain yang lebih pas...'
            : 'Lagi nyiapin rekomendasi deskripsi buat kamu...';
        aiStatus.classList.remove('hidden');
        btnFetchAi.disabled = true;
        btnRefreshAi.disabled = true;

        try {
            const payload = {
                nama_pekerjaan: nama,
                jenis_rhk: rhkSelect.value || null,
                jenis_pekerjaan: checkedJenis,
                lokasi: lokasiInput.value || null,
                lokasi_detail: lokasiDetailInput.value || null,
                variant: aiVariant,
            };
            if (mode === 'refresh' && currentAiTexts.length) {
                payload.exclude_texts = currentAiTexts;
            }

            const res = await fetch(@json(route('ai.recommend', [], false)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });

            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            const suggestions = data.suggestions || [];

            aiSourceBadge.textContent = data.source === 'ollama' ? 'Ollama Local' : 'Local AI Engine';
            aiSourceBadge.className = data.source === 'ollama'
                ? 'px-2.5 py-0.5 rounded-xl opstik-maroon-gradient text-white text-[11px] font-semibold'
                : 'px-2.5 py-0.5 rounded-xl bg-white dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C] text-[11px] font-semibold text-[#5C546A] dark:text-[#B0B8D4]';
            aiSourceBadge.classList.toggle('hidden', isAiPanelHidden);

            if (!suggestions.length) {
                aiStatus.textContent = 'Waduh, belum nemu rekomendasi yang pas nih.';
                aiCardsGrid.classList.add('hidden');
                return;
            }

            aiStatus.classList.add('hidden');
            renderAiCards(suggestions);
        } catch (err) {
            aiStatus.textContent = 'AI-nya lagi nggak bisa dimuat nih, coba bentar lagi ya.';
            aiStatus.classList.remove('hidden');
        } finally {
            btnFetchAi.disabled = false;
            btnRefreshAi.disabled = false;
        }
    }

    namaInput.addEventListener('input', () => {
        clearTimeout(aiDebounceTimer);
        if (isAiPanelHidden) return;
        if (namaInput.value.trim().length >= 4) {
            aiDebounceTimer = setTimeout(() => fetchAiRecommendations('auto'), 700);
        }
    });
    btnFetchAi.addEventListener('click', () => fetchAiRecommendations('fresh'));
    btnRefreshAi.addEventListener('click', () => fetchAiRecommendations('refresh'));

    // 3. Unlimited Multi-Image Upload + Google Drive Fetch with Drag & Drop + Live Preview
    const dropzone = document.getElementById('evidenceDropzone');
    const previewGrid = document.getElementById('evidencePreviewGrid');
    const gdriveBox = document.getElementById('gdriveEvidenceBox');
    const gdriveUrlInput = document.getElementById('gdriveEvidenceUrl');
    const btnFetchGdrive = document.getElementById('btnFetchGdrive');
    const gdriveFetchIcon = document.getElementById('gdriveFetchIcon');
    const gdriveFetchSpinner = document.getElementById('gdriveFetchSpinner');
    const gdriveFetchBtnText = document.getElementById('gdriveFetchBtnText');
    const gdriveStatusMsg = document.getElementById('gdriveStatusMessage');
    const gdriveHiddenInputs = document.getElementById('gdriveHiddenInputs');
    const tanggalMulaiInput = document.getElementById('tanggal_mulai');
    let queuedFiles = [];
    let gdriveFiles = @json($initialGdriveEvidence);
    let isFetchingGdrive = false;

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function setGdriveStatus(message, type = 'info') {
        if (!gdriveStatusMsg) return;
        if (!message) {
            gdriveStatusMsg.classList.add('hidden');
            gdriveStatusMsg.textContent = '';
            return;
        }
        const styleMap = {
            error: 'text-xs rounded-xl px-3 py-2 border border-[#B91C2E]/45 bg-[#F9EFF2] dark:bg-[#2B1525] text-[#6B0F1A] dark:text-[#F8B4C4]',
            success: 'text-xs rounded-xl px-3 py-2 border border-emerald-500/35 bg-emerald-50/90 dark:bg-emerald-950/35 text-emerald-800 dark:text-emerald-200',
            info: 'text-xs rounded-xl px-3 py-2 border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#171C31] text-[#5C546A] dark:text-[#B0B8D4]',
        };
        gdriveStatusMsg.className = styleMap[type] || styleMap.info;
        gdriveStatusMsg.textContent = message;
        gdriveStatusMsg.classList.remove('hidden');
    }

    function syncGdriveHiddenInputs() {
        if (!gdriveHiddenInputs) return;
        gdriveHiddenInputs.innerHTML = '';
        gdriveFiles.forEach((item) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'gdrive_evidence_paths[]';
            input.value = item.path;
            gdriveHiddenInputs.appendChild(input);
        });
    }

    function syncInputFiles() {
        const dt = new DataTransfer();
        queuedFiles.forEach(file => dt.items.add(file));
        evidenceInput.files = dt.files;
        syncGdriveHiddenInputs();
        renderPreviews();
    }

    function renderPreviews() {
        previewGrid.innerHTML = '';
        if (!queuedFiles.length && !gdriveFiles.length) {
            previewGrid.classList.add('hidden');
            return;
        }
        previewGrid.classList.remove('hidden');

        gdriveFiles.forEach((item, idx) => {
            const card = document.createElement('div');
            card.className = 'border border-[#E6E0EB] dark:border-[#2F385C] rounded-2xl overflow-hidden bg-white dark:bg-[#1E243D] flex flex-col';

            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'aspect-square bg-[#F6F4F8] dark:bg-[#171C31] relative overflow-hidden';

            const img = document.createElement('img');
            img.className = 'w-full h-full object-cover';
            img.alt = item.name || 'Google Drive Evidence';
            img.src = item.url;

            const badge = document.createElement('span');
            badge.className = 'absolute top-2 left-2 px-2 py-0.5 rounded-lg bg-[#14101A]/80 text-white text-[10px] font-semibold';
            badge.textContent = 'GDrive';

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'absolute top-2 right-2 w-7 h-7 rounded-xl bg-[#14101A]/85 text-white text-xs font-bold hover:bg-[#8C1B3A] cursor-pointer transition-colors';
            removeBtn.textContent = '×';
            removeBtn.title = 'Hapus foto Google Drive dari daftar';
            removeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                gdriveFiles.splice(idx, 1);
                syncGdriveHiddenInputs();
                renderPreviews();
            });

            thumbWrap.append(img, badge, removeBtn);

            const meta = document.createElement('div');
            meta.className = 'p-2.5 border-t border-[#E6E0EB] dark:border-[#2F385C]';
            const nameEl = document.createElement('div');
            nameEl.className = 'text-xs font-medium text-[#14101A] dark:text-[#F1F3FA] truncate';
            nameEl.textContent = item.name || 'Foto GDrive';
            const sourceEl = document.createElement('div');
            sourceEl.className = 'text-[11px] text-[#5C546A] dark:text-[#B0B8D4]';
            sourceEl.textContent = 'Google Drive';
            meta.append(nameEl, sourceEl);

            card.append(thumbWrap, meta);
            previewGrid.appendChild(card);
        });

        queuedFiles.forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'border border-[#E6E0EB] dark:border-[#2F385C] rounded-2xl overflow-hidden bg-white dark:bg-[#1E243D] flex flex-col';

            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'aspect-square bg-[#F6F4F8] dark:bg-[#171C31] relative overflow-hidden';

            const img = document.createElement('img');
            img.className = 'w-full h-full object-cover';
            img.alt = file.name;
            const reader = new FileReader();
            reader.onload = e => { img.src = e.target.result; };
            reader.readAsDataURL(file);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'absolute top-2 right-2 w-7 h-7 rounded-xl bg-[#14101A]/85 text-white text-xs font-bold hover:bg-[#8C1B3A] cursor-pointer transition-colors';
            removeBtn.textContent = '×';
            removeBtn.title = 'Hapus dari daftar upload';
            removeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                queuedFiles.splice(idx, 1);
                syncInputFiles();
            });

            thumbWrap.append(img, removeBtn);

            const meta = document.createElement('div');
            meta.className = 'p-2.5 border-t border-[#E6E0EB] dark:border-[#2F385C]';
            const nameEl = document.createElement('div');
            nameEl.className = 'text-xs font-medium text-[#14101A] dark:text-[#F1F3FA] truncate';
            nameEl.textContent = file.name;
            const sizeEl = document.createElement('div');
            sizeEl.className = 'text-[11px] text-[#5C546A] dark:text-[#B0B8D4]';
            sizeEl.textContent = formatBytes(file.size);
            meta.append(nameEl, sizeEl);

            card.append(thumbWrap, meta);
            previewGrid.appendChild(card);
        });
    }

    syncGdriveHiddenInputs();
    if (gdriveFiles.length > 0) {
        renderPreviews();
    }

    function extractDroppedUrl(dataTransfer) {
        if (!dataTransfer) return '';
        const uriList = dataTransfer.getData('text/uri-list') || '';
        const plain = dataTransfer.getData('text/plain') || '';
        const raw = uriList || plain;
        const lines = raw.split(/\r?\n/).map(l => l.trim()).filter(l => l && !l.startsWith('#'));
        return lines[0] || '';
    }

    async function fetchGdrivePhotos(overrideUrl = null) {
        if (!gdriveUrlInput || isFetchingGdrive) return;
        const url = (overrideUrl ?? gdriveUrlInput.value).trim();
        if (!url) {
            setGdriveStatus('Tempel link file atau folder Google Drive dulu ya.', 'error');
            gdriveUrlInput.focus();
            return;
        }
        gdriveUrlInput.value = url;

        isFetchingGdrive = true;
        if (btnFetchGdrive) btnFetchGdrive.disabled = true;
        gdriveFetchIcon?.classList.add('hidden');
        gdriveFetchSpinner?.classList.remove('hidden');
        if (gdriveFetchBtnText) gdriveFetchBtnText.textContent = 'Mengambil foto...';
        setGdriveStatus('Sedang mengunduh foto dari Google Drive...', 'info');

        try {
            const res = await fetch(@json(route('laporan.gdrive-fetch', [], false)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    url,
                    tanggal_mulai: tanggalMulaiInput?.value || null,
                }),
            });

            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.ok === false) {
                const errMsg = data.message || data.errors?.url?.[0] || 'Gagal mengambil foto dari link Google Drive tersebut.';
                setGdriveStatus(errMsg, 'error');
                if (typeof window.opstikToast === 'function') {
                    window.opstikToast(errMsg);
                }
                return;
            }

            const fetched = Array.isArray(data.files) ? data.files : [];
            if (!fetched.length) {
                const emptyMsg = 'Tidak ada file gambar valid yang ditemukan di link Google Drive tersebut.';
                setGdriveStatus(emptyMsg, 'error');
                if (typeof window.opstikToast === 'function') {
                    window.opstikToast(emptyMsg);
                }
                return;
            }

            const existingPaths = new Set(gdriveFiles.map(f => f.path));
            let addedCount = 0;
            fetched.forEach((f) => {
                if (f && f.path && !existingPaths.has(f.path)) {
                    existingPaths.add(f.path);
                    gdriveFiles.push({
                        path: f.path,
                        url: f.url,
                        name: f.name || f.path.split('/').pop(),
                    });
                    addedCount += 1;
                }
            });

            gdriveUrlInput.value = '';
            syncGdriveHiddenInputs();
            renderPreviews();

            const okMsg = `${addedCount || fetched.length} foto Google Drive berhasil ditambahkan ke evidence.`;
            setGdriveStatus(okMsg, 'success');
            if (typeof window.opstikToast === 'function') {
                window.opstikToast(okMsg);
            }
        } catch (err) {
            const netMsg = 'Koneksi ke server gagal saat mengambil foto Google Drive. Coba lagi ya.';
            setGdriveStatus(netMsg, 'error');
            if (typeof window.opstikToast === 'function') {
                window.opstikToast(netMsg);
            }
        } finally {
            isFetchingGdrive = false;
            if (btnFetchGdrive) btnFetchGdrive.disabled = false;
            gdriveFetchIcon?.classList.remove('hidden');
            gdriveFetchSpinner?.classList.add('hidden');
            if (gdriveFetchBtnText) gdriveFetchBtnText.textContent = 'Ambil Foto GDrive';
        }
    }

    btnFetchGdrive?.addEventListener('click', () => fetchGdrivePhotos());
    gdriveUrlInput?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            fetchGdrivePhotos();
        }
    });
    gdriveUrlInput?.addEventListener('dragover', (e) => {
        e.preventDefault();
        gdriveUrlInput.classList.add('border-[#8C1B3A]');
        gdriveBox?.classList.add('border-[#8C1B3A]');
    });
    gdriveUrlInput?.addEventListener('dragleave', () => {
        gdriveUrlInput.classList.remove('border-[#8C1B3A]');
        gdriveBox?.classList.remove('border-[#8C1B3A]');
    });
    gdriveUrlInput?.addEventListener('drop', (e) => {
        const droppedUrl = extractDroppedUrl(e.dataTransfer);
        gdriveUrlInput.classList.remove('border-[#8C1B3A]');
        gdriveBox?.classList.remove('border-[#8C1B3A]');
        if (droppedUrl) {
            e.preventDefault();
            fetchGdrivePhotos(droppedUrl);
        }
    });

    const allowedImgExt = new Set(['jpg','jpeg','jfif','pjpeg','pjp','png','apng','gif','webp','bmp','dib','svg','tif','tiff','avif','heic','heif','ico','cur','xbm']);
    const blockedDocExt = new Set(['pdf','doc','docx','xls','xlsx','ppt','pptx','odt','ods','odp','rtf','txt','csv','zip','rar','7z','exe','php','html','js']);

    function isImageFile(file) {
        const name = String(file.name || '').toLowerCase();
        const ext = name.includes('.') ? name.split('.').pop() : '';
        if (blockedDocExt.has(ext)) return false;
        if (file.type && file.type.startsWith('image/')) return true;
        return allowedImgExt.has(ext);
    }

    function addFiles(fileList) {
        const rejected = [];
        Array.from(fileList).forEach(file => {
            if (isImageFile(file)) {
                queuedFiles.push(file);
            } else {
                rejected.push(file.name);
            }
        });
        if (rejected.length > 0) {
            const msg = `Cuma file gambar aja yang boleh masuk ya (PDF, Word, ZIP, dan EXE ditolak): ${rejected.join(', ')}`;
            if (window.opstikToast) {
                window.opstikToast(msg, 'error');
            } else {
                alert(msg);
            }
        }
        syncInputFiles();
    }

    dropzone.addEventListener('click', () => evidenceInput.click());
    evidenceInput.addEventListener('change', (e) => addFiles(e.target.files));
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('border-[#8C1B3A]', 'bg-[#F9EFF2]');
    });
    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-[#8C1B3A]', 'bg-[#F9EFF2]');
    });
    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('border-[#8C1B3A]', 'bg-[#F9EFF2]');
        if (e.dataTransfer?.files?.length) {
            addFiles(e.dataTransfer.files);
            return;
        }
        const droppedUrl = extractDroppedUrl(e.dataTransfer);
        if (droppedUrl) {
            fetchGdrivePhotos(droppedUrl);
        }
    });

    // 4. Realtime Duplicate Detection on Nama Pekerjaan blur & Tanggal Mulai change
    const duplicateBanner = document.getElementById('duplicateWarningBanner');
    const duplicateWarningText = document.getElementById('duplicateWarningText');
    const dismissDuplicateBtn = document.getElementById('dismissDuplicateWarningBtn');
    const ignoreReportId = root?.dataset.laporanId ? Number(root.dataset.laporanId) : null;
    let duplicateDismissedKey = '';
    let lastCheckedKey = '';

    function hideDuplicateBanner() {
        duplicateBanner?.classList.add('hidden');
    }

    dismissDuplicateBtn?.addEventListener('click', () => {
        duplicateDismissedKey = `${namaInput.value.trim().toLowerCase()}|${tanggalMulaiInput?.value || ''}`;
        hideDuplicateBanner();
    });

    async function checkRealtimeDuplicate() {
        const nama = namaInput?.value.trim() || '';
        const tgl = tanggalMulaiInput?.value.trim() || '';
        if (!nama || !tgl) {
            hideDuplicateBanner();
            return;
        }

        const key = `${nama.toLowerCase()}|${tgl}`;
        if (key === duplicateDismissedKey) {
            return;
        }
        lastCheckedKey = key;

        try {
            const res = await fetch(@json(route('laporan.check-duplicate', [], false)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    nama_pekerjaan: nama,
                    tanggal_mulai: tgl,
                    ignore_id: ignoreReportId,
                }),
            });
            if (!res.ok) return;
            const data = await res.json();
            if (lastCheckedKey !== key) return;

            if (data.duplicate === true) {
                if (duplicateWarningText) {
                    duplicateWarningText.textContent = data.message || 'Kemungkinan duplikat laporan nich, soalnya udah ada yang sama laporannya';
                }
                duplicateBanner?.classList.remove('hidden');
            } else {
                hideDuplicateBanner();
            }
        } catch (_) {}
    }

    namaInput?.addEventListener('input', () => {
        const currentKey = `${namaInput.value.trim().toLowerCase()}|${tanggalMulaiInput?.value || ''}`;
        if (currentKey !== duplicateDismissedKey) {
            duplicateDismissedKey = '';
        }
        if (!namaInput.value.trim()) {
            hideDuplicateBanner();
        }
    });
    namaInput?.addEventListener('blur', checkRealtimeDuplicate);
    tanggalMulaiInput?.addEventListener('change', () => {
        duplicateDismissedKey = '';
        checkRealtimeDuplicate();
    });

    // Validate team evidence requirement nicely on submit without file size restriction
    const formEl = root.closest('form');
    formEl?.addEventListener('submit', (e) => {
        const visibility = document.querySelector('input[name="visibility"]:checked')?.value || 'team';
        if (visibility === 'team') {
            const keptCount = document.querySelectorAll('.existing-evidence-checkbox:checked').length;
            const hasFallbackGdriveUrl = Boolean(gdriveUrlInput && gdriveUrlInput.value.trim() !== '');
            if (!isEdit && queuedFiles.length === 0 && gdriveFiles.length === 0 && keptCount === 0 && !hasFallbackGdriveUrl) {
                e.preventDefault();
                if (typeof window.opstikToast === 'function') {
                    window.opstikToast('Buat laporan Tim Opstik, upload minimal 1 foto kegiatan (evidence) atau ambil dari Google Drive dulu ya.');
                } else {
                    alert('Buat laporan Tim Opstik, upload minimal 1 foto kegiatan (evidence) atau ambil dari Google Drive dulu ya.');
                }
                dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });

    // Bukti Permintaan file display
    document.getElementById('bukti_permintaan')?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        const info = document.getElementById('buktiPreviewInfo');
        if (file) {
            info.textContent = `${file.name} (${formatBytes(file.size)})`;
        } else {
            info.textContent = 'Belum ada file yang dipilih';
        }
    });
});
</script>
@endpush
