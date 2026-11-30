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
    $lokasiOptions = config('opstik.lokasi', ['Mersela', 'Salemba', 'Luar Gedung']);
    $rhkOptions = config('opstik.jenis_rhk', ['Supporting', 'Troubleshooting', 'Relayout Jaringan']);
    $jenisPekerjaanOptions = config('opstik.jenis_pekerjaan', []);
    $timOptions = config('opstik.tim', []);
@endphp

<div class="space-y-6" id="laporanFormRoot" data-is-edit="{{ $isEdit ? '1' : '0' }}" data-has-existing-evidence="{{ count($existingEvidence) > 0 ? '1' : '0' }}">
    <!-- Visibility Segmented Selector -->
    <div class="opstik-card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Klasifikasi Laporan</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F3EFF7]">Pilih Visibilitas &amp; Ruang Simpan</h2>
            </div>
            <span class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Menentukan isolasi akses &amp; kewajiban RHK</span>
        </div>

        <div class="grid sm:grid-cols-2 gap-3.5" id="visibilitySelector">
            <label class="relative cursor-pointer block">
                <input type="radio" name="visibility" value="team" class="peer sr-only" {{ $currentVisibility === 'team' ? 'checked' : '' }}>
                <div class="h-full rounded-2xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] p-4 transition-all duration-300 peer-checked:border-[#8C1B3A] peer-checked:bg-[#F9EFF2] dark:peer-checked:bg-[#8C1B3A]/15 peer-checked:ring-1 peer-checked:ring-[#8C1B3A]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl bg-[#F3DFE5] dark:bg-[#8C1B3A]/30 border border-[#B91C2E]/25 text-[#6B0F1A] dark:text-[#F8C6D3] text-[11px] font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Tim Opstik
                        </span>
                        <span class="text-[11px] font-medium text-[#5C546A] dark:text-[#A69FB5]">Default</span>
                    </div>
                    <div class="mt-2.5 text-sm font-bold text-[#14101A] dark:text-[#F3EFF7]">Tim Opstik &mdash; Masuk Database Tim</div>
                    <p class="mt-1 text-xs text-[#5C546A] dark:text-[#A69FB5] leading-relaxed">Tampil di daftar tim, statistik dashboard, dan kalender bersama. RHK &amp; foto evidence wajib diisi.</p>
                </div>
            </label>

            <label class="relative cursor-pointer block">
                <input type="radio" name="visibility" value="private" class="peer sr-only" {{ $currentVisibility === 'private' ? 'checked' : '' }}>
                <div class="h-full rounded-2xl border border-[#E6E0EB] dark:border-[#2E2740] bg-white dark:bg-[#1A1626] p-4 transition-all duration-300 peer-checked:border-[#14101A] dark:peer-checked:border-[#C43A5B] peer-checked:bg-[#F6F4F8] dark:peer-checked:bg-[#231D34] peer-checked:ring-1 peer-checked:ring-[#14101A] dark:peer-checked:ring-[#C43A5B]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#2D2540] text-white text-[11px] font-bold">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Private
                        </span>
                        <span class="text-[11px] font-medium text-[#5C546A] dark:text-[#A69FB5]">Terisolasi</span>
                    </div>
                    <div class="mt-2.5 text-sm font-bold text-[#14101A] dark:text-[#F3EFF7]">Private &mdash; Hanya Untuk Saya</div>
                    <p class="mt-1 text-xs text-[#5C546A] dark:text-[#A69FB5] leading-relaxed">Hanya dapat dilihat, diedit, dan diekspor oleh akun Anda sendiri. Jenis RHK &amp; foto evidence bersifat opsional.</p>
                </div>
            </label>
        </div>
    </div>

    <!-- Main Work Details & AI Recommender -->
    <div class="opstik-card p-5 sm:p-6 space-y-5">
        <div class="border-b border-[#E6E0EB] dark:border-[#272136] pb-3.5 flex items-center justify-between">
            <div>
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Bagian Pertama</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F3EFF7]">Identitas Pekerjaan &amp; Uraian Operasional</h2>
            </div>
        </div>

        <div class="grid md:grid-cols-12 gap-4">
            <div class="md:col-span-12">
                <label for="nama_pekerjaan" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
                    Nama Pekerjaan <span class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="nama_pekerjaan" name="nama_pekerjaan"
                       value="{{ old('nama_pekerjaan', $laporan->nama_pekerjaan ?? '') }}"
                       placeholder="Contoh: Troubleshooting jaringan Wi-Fi dan Zoom hybrid Ruang Rapat Lantai 3"
                       class="opstik-input text-sm font-medium" required>
                <p class="mt-1.5 text-xs text-[#5C546A] dark:text-[#A69FB5]">Ketik minimal 4 karakter untuk memicu rekomendasi deskripsi AI secara otomatis.</p>
            </div>

            <!-- AI Description Suggestion Panel -->
            <div class="md:col-span-12 rounded-2xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8] dark:bg-[#191525] p-4 sm:p-5" id="aiSuggestionPanel">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl opstik-maroon-gradient text-white text-xs font-bold shadow-sm">AI</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-[#14101A] dark:text-[#F3EFF7]">Rekomendasi Deskripsi Pekerjaan</span>
                                <span id="aiSourceBadge" class="px-2.5 py-0.5 rounded-xl bg-white dark:bg-[#14111D] border border-[#E6E0EB] dark:border-[#2E2740] text-[11px] font-semibold text-[#5C546A] dark:text-[#A69FB5]">
                                    Local AI Engine
                                </span>
                            </div>
                            <p class="text-xs text-[#5C546A] dark:text-[#A69FB5] mt-0.5">Menghasilkan 4 opsi uraian kerja terstruktur sesuai konteks OpsTIK.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="btnFetchAi" class="opstik-btn-obsidian text-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            Buat Rekomendasi AI
                        </button>
                        <button type="button" id="btnRefreshAi" class="opstik-btn-outline text-xs">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Refresh Ide Lain
                        </button>
                    </div>
                </div>

                <div id="aiStatusMessage" class="mt-3 text-xs text-[#5C546A] dark:text-[#A69FB5] hidden"></div>
                <div id="aiCardsGrid" class="mt-3.5 grid md:grid-cols-2 gap-3 hidden transition-opacity duration-300"></div>
            </div>

            <div class="md:col-span-12">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                    <label for="uraian" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5]">
                        Uraian Pekerjaan <span class="text-[#B91C2E]">*</span>
                    </label>
                    <span class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Satu baris = satu poin di preview &amp; Word</span>
                </div>
                <textarea id="uraian" name="uraian" rows="6"
                          placeholder="Tuliskan poin-poin pekerjaan per baris, atau klik 'Pakai Deskripsi' dari panel AI di atas..."
                          class="opstik-input leading-relaxed" required>{{ old('uraian', $laporan->uraian ?? '') }}</textarea>
            </div>
        </div>
    </div>

    <!-- Schedule, Location & RHK -->
    <div class="opstik-card p-5 sm:p-6 space-y-5">
        <div class="border-b border-[#E6E0EB] dark:border-[#272136] pb-3.5">
            <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Bagian Kedua</div>
            <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F3EFF7]">Waktu, Lokasi &amp; Kategori RHK</h2>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label for="tanggal_mulai" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
                    Tanggal Mulai <span class="text-[#B91C2E]">*</span>
                </label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai"
                       value="{{ old('tanggal_mulai', $laporan?->tanggal_mulai?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                       class="opstik-input" required>
            </div>

            <div>
                <label for="tanggal_selesai" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
                    Tanggal Selesai <span class="text-[11px] font-normal text-[#8C83A0]">(Opsional)</span>
                </label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai"
                       value="{{ old('tanggal_selesai', $laporan?->tanggal_selesai?->format('Y-m-d') ?? '') }}"
                       class="opstik-input">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="jenis_rhk" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5]">
                        Jenis RHK <span id="rhkRequiredMark" class="text-[#B91C2E]">*</span>
                    </label>
                    <span id="rhkOptionalBadge" class="hidden px-2 py-0.5 rounded-xl bg-[#14101A] dark:bg-[#2D2540] text-white text-[10px] font-semibold">Opsional</span>
                </div>
                <select id="jenis_rhk" name="jenis_rhk" class="opstik-input" {{ $currentVisibility === 'team' ? 'required' : '' }}>
                    <option value="">-- Pilih Jenis RHK --</option>
                    @foreach ($rhkOptions as $opt)
                        <option value="{{ $opt }}" {{ old('jenis_rhk', $laporan->jenis_rhk ?? '') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
                <div class="mt-1.5 flex items-center justify-between gap-2">
                    <p id="rhkHelperText" class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Wajib diisi untuk laporan Tim Opstik.</p>
                    <button type="button" id="clearRhkBtn" class="hidden text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199] hover:underline cursor-pointer">Kosongkan</button>
                </div>
            </div>

            <div>
                <label for="lokasi" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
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
                <label for="lokasi_detail" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
                    Detail Lokasi <span id="lokasiDetailRequiredMark" class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="lokasi_detail" name="lokasi_detail"
                       value="{{ old('lokasi_detail', $laporan->lokasi_detail ?? '') }}"
                       placeholder="Contoh: Ruang Rapat Lt. 2 / Aula"
                       class="opstik-input">
            </div>

            <div>
                <label for="pic" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
                    PIC / Pemohon <span id="picRequiredMark" class="text-[#B91C2E]">*</span>
                </label>
                <input type="text" id="pic" name="pic"
                       value="{{ old('pic', $laporan->pic ?? '') }}"
                       placeholder="Nama PIC atau unit pemohon"
                       class="opstik-input">
            </div>
        </div>

        <!-- Jenis Pekerjaan & Tim -->
        <div class="grid md:grid-cols-2 gap-6 pt-3 border-t border-[#E6E0EB] dark:border-[#272136]">
            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-2.5">Jenis Pekerjaan</label>
                <div class="space-y-2">
                    @foreach ($jenisPekerjaanOptions as $jp)
                        <label class="flex items-start gap-2.5 p-2.5 min-h-[42px] rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8]/60 dark:bg-[#1A1626] hover:border-[#8C1B3A] cursor-pointer text-xs transition-colors">
                            <input type="checkbox" name="jenis_pekerjaan[]" value="{{ $jp }}"
                                   {{ in_array(mb_strtolower($jp), $selectedJenisPekerjaanLower, true) ? 'checked' : '' }}
                                   class="mt-0.5 rounded border-[#DDD5E4] dark:border-[#3A3150] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                            <span class="font-medium text-[#1E1928] dark:text-[#EAE4F2]">{{ $jp }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-2.5">Anggota Tim Terlibat</label>
                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach ($timOptions as $member)
                        <label class="flex items-center gap-2.5 p-2.5 min-h-[42px] rounded-xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8]/60 dark:bg-[#1A1626] hover:border-[#8C1B3A] cursor-pointer text-xs transition-colors">
                            <input type="checkbox" name="tim[]" value="{{ $member }}"
                                   {{ in_array(mb_strtolower($member), $selectedTimLower, true) ? 'checked' : '' }}
                                   class="rounded border-[#DDD5E4] dark:border-[#3A3150] text-[#8C1B3A] focus:ring-[#8C1B3A]">
                            <span class="font-medium text-[#1E1928] dark:text-[#EAE4F2] truncate">{{ $member }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Unlimited Evidence & Bukti Permintaan Upload -->
    <div class="opstik-card p-5 sm:p-6 space-y-5">
        <div class="border-b border-[#E6E0EB] dark:border-[#272136] pb-3.5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Bagian Ketiga</div>
                <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F3EFF7]">Dokumentasi Foto Kegiatan &amp; Bukti Permintaan</h2>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 border border-[#E6D0D7] dark:border-[#8C1B3A]/40 text-[#6B0F1A] dark:text-[#F8C6D3] text-xs font-semibold">
                Tanpa batas ukuran file
            </span>
        </div>

        @if ($isEdit)
            <input type="hidden" name="evidence_sync" value="1">
        @endif

        @if ($isEdit && count($existingEvidence) > 0)
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <span class="text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5]">Foto Evidence Tersimpan ({{ count($existingEvidence) }})</span>
                    <span class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Hilangkan centang untuk menghapus foto dari laporan ini</span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                    @foreach ($existingEvidence as $path)
                        @php
                            $imgUrl = \App\Services\ReportUploadService::resolvePublicUrl($path);
                        @endphp
                        <label class="group relative border border-[#E6E0EB] dark:border-[#2E2740] rounded-2xl overflow-hidden bg-white dark:bg-[#1A1626] cursor-pointer">
                            <input type="checkbox" name="keep_evidence[]" value="{{ $path }}" checked
                                   class="peer sr-only existing-evidence-checkbox">
                            <div class="aspect-square bg-[#F6F4F8] dark:bg-[#14111D] overflow-hidden peer-checked:opacity-100 opacity-35 transition-opacity">
                                <img src="{{ $imgUrl }}" alt="Evidence" class="w-full h-full object-cover">
                            </div>
                            <div class="p-2 bg-white dark:bg-[#1A1626] border-t border-[#E6E0EB] dark:border-[#2E2740] flex items-center justify-between text-[11px]">
                                <span class="truncate text-[#5C546A] dark:text-[#A69FB5]">{{ basename($path) }}</span>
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
                    <label for="evidenceInput" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5]">
                        Upload Foto Kegiatan (Evidence) <span id="evidenceRequiredMark" class="text-[#B91C2E]">*</span>
                    </label>
                    <span id="evidenceHint" class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Multi-upload, tanpa batas ukuran file</span>
                </div>

                <div id="evidenceDropzone"
                     class="rounded-2xl border-2 border-dashed border-[#D6CEE0] dark:border-[#3A3150] bg-[#F6F4F8]/70 dark:bg-[#191525] hover:border-[#8C1B3A] hover:bg-[#F9EFF2]/50 dark:hover:bg-[#8C1B3A]/10 transition-all duration-300 p-6 sm:p-8 text-center cursor-pointer">
                    <input type="file" id="evidenceInput" name="evidence[]" multiple accept="image/*,.heic,.heif,.avif,.jfif,.tiff,.tif,.webp,.bmp,.svg,.ico" class="hidden">
                    <svg class="mx-auto w-9 h-9 text-[#8C83A0]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <div class="mt-2.5 text-xs font-bold text-[#14101A] dark:text-[#F3EFF7]">Klik untuk memilih foto atau seret gambar ke area ini</div>
                    <div class="mt-1 text-xs text-[#5C546A] dark:text-[#A69FB5]">Mendukung semua format gambar (JPG, PNG, WEBP, AVIF, HEIC, GIF, BMP, TIFF, SVG) &mdash; <strong class="text-[#8C1B3A] dark:text-[#F08FA6]">Tanpa batas ukuran file</strong> (PDF/Word ditolak)</div>
                </div>

                <div id="evidencePreviewGrid" class="mt-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3 hidden"></div>
            </div>

            <div class="md:col-span-4">
                <label for="bukti_permintaan" class="block text-xs font-semibold text-[#5C546A] dark:text-[#A69FB5] mb-1.5">
                    Bukti Permintaan <span class="text-[11px] font-normal text-[#8C83A0]">(Opsional)</span>
                </label>
                <div class="rounded-2xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8]/70 dark:bg-[#191525] p-4 space-y-2.5">
                    <input type="file" id="bukti_permintaan" name="bukti_permintaan" accept="image/*,.pdf"
                           class="block w-full text-xs text-[#5C546A] dark:text-[#A69FB5] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#14101A] dark:file:bg-[#2E2740] file:text-white hover:file:bg-[#6B0F1A] cursor-pointer">
                    <div id="buktiPreviewInfo" class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Belum ada file dipilih (tanpa batas ukuran file).</div>
                    @if ($isEdit && $laporan->bukti_permintaan)
                        <div class="pt-2.5 border-t border-[#E6E0EB] dark:border-[#272136] text-xs">
                            <span class="text-[#5C546A] dark:text-[#A69FB5]">Tersimpan:</span>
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
            rhkHelperText.textContent = 'Opsional untuk laporan private (boleh dikosongkan).';
            clearRhkBtn.classList.toggle('hidden', !rhkSelect.value);

            lokasiDetailInput.removeAttribute('required');
            lokasiDetailMark.classList.add('hidden');
            picInput.removeAttribute('required');
            picMark.classList.add('hidden');

            evidenceRequiredMark.classList.add('hidden');
            evidenceHint.textContent = 'Opsional untuk laporan private • Tanpa batas ukuran file';
        } else {
            rhkSelect.setAttribute('required', 'required');
            rhkRequiredMark.classList.remove('hidden');
            rhkOptionalBadge.classList.add('hidden');
            rhkHelperText.textContent = 'Wajib diisi untuk laporan Tim Opstik.';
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
            evidenceHint.textContent = 'Multi-upload, tanpa batas ukuran file';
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
    const btnFetchAi = document.getElementById('btnFetchAi');
    const btnRefreshAi = document.getElementById('btnRefreshAi');
    const aiStatus = document.getElementById('aiStatusMessage');
    const aiCardsGrid = document.getElementById('aiCardsGrid');
    const aiSourceBadge = document.getElementById('aiSourceBadge');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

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
            card.className = 'bg-white dark:bg-[#14111D] border border-[#E6E0EB] dark:border-[#2E2740] rounded-2xl p-4 flex flex-col justify-between gap-3 hover:border-[#8C1B3A] transition-all duration-300';

            const header = document.createElement('div');
            const title = document.createElement('div');
            title.className = 'text-xs font-bold text-[#14101A] dark:text-[#F3EFF7]';
            title.textContent = item.title || 'Opsi Uraian';

            const summary = document.createElement('div');
            summary.className = 'text-[11px] text-[#5C546A] dark:text-[#A69FB5] mt-0.5';
            summary.textContent = item.summary || '';

            const preview = document.createElement('pre');
            preview.className = 'mt-2.5 text-xs font-sans text-[#1E1928] dark:text-[#EAE4F2] whitespace-pre-wrap bg-[#F6F4F8] dark:bg-[#1A1626] border border-[#E6E0EB] dark:border-[#2E2740] rounded-xl p-3 leading-relaxed max-h-36 overflow-y-auto';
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
                aiStatus.textContent = 'Masukkan minimal 4 karakter pada Nama Pekerjaan terlebih dahulu.';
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
            ? 'Menyusun alternatif ide uraian lainnya...'
            : 'Menyusun rekomendasi deskripsi pekerjaan...';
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

            const res = await fetch(@json(route('ai.recommend')), {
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
                : 'px-2.5 py-0.5 rounded-xl bg-white dark:bg-[#14111D] border border-[#E6E0EB] dark:border-[#2E2740] text-[11px] font-semibold text-[#5C546A] dark:text-[#A69FB5]';

            if (!suggestions.length) {
                aiStatus.textContent = 'Belum ada rekomendasi yang cocok.';
                aiCardsGrid.classList.add('hidden');
                return;
            }

            aiStatus.classList.add('hidden');
            renderAiCards(suggestions);
        } catch (err) {
            aiStatus.textContent = 'Tidak dapat memuat rekomendasi AI saat ini.';
            aiStatus.classList.remove('hidden');
        } finally {
            btnFetchAi.disabled = false;
            btnRefreshAi.disabled = false;
        }
    }

    namaInput.addEventListener('input', () => {
        clearTimeout(aiDebounceTimer);
        if (namaInput.value.trim().length >= 4) {
            aiDebounceTimer = setTimeout(() => fetchAiRecommendations('auto'), 700);
        }
    });
    btnFetchAi.addEventListener('click', () => fetchAiRecommendations('fresh'));
    btnRefreshAi.addEventListener('click', () => fetchAiRecommendations('refresh'));

    // 3. Unlimited Multi-Image Upload with Drag & Drop + Live Preview (Zero client-side size limit)
    const dropzone = document.getElementById('evidenceDropzone');
    const previewGrid = document.getElementById('evidencePreviewGrid');
    let queuedFiles = [];

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(2) + ' MB';
    }

    function syncInputFiles() {
        const dt = new DataTransfer();
        queuedFiles.forEach(file => dt.items.add(file));
        evidenceInput.files = dt.files;
        renderPreviews();
    }

    function renderPreviews() {
        previewGrid.innerHTML = '';
        if (!queuedFiles.length) {
            previewGrid.classList.add('hidden');
            return;
        }
        previewGrid.classList.remove('hidden');

        queuedFiles.forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'border border-[#E6E0EB] dark:border-[#2E2740] rounded-2xl overflow-hidden bg-white dark:bg-[#1A1626] flex flex-col';

            const thumbWrap = document.createElement('div');
            thumbWrap.className = 'aspect-square bg-[#F6F4F8] dark:bg-[#14111D] relative overflow-hidden';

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
            removeBtn.title = 'Hapus dari antrean';
            removeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                queuedFiles.splice(idx, 1);
                syncInputFiles();
            });

            thumbWrap.append(img, removeBtn);

            const meta = document.createElement('div');
            meta.className = 'p-2.5 border-t border-[#E6E0EB] dark:border-[#2E2740]';
            const nameEl = document.createElement('div');
            nameEl.className = 'text-xs font-medium text-[#14101A] dark:text-[#F3EFF7] truncate';
            nameEl.textContent = file.name;
            const sizeEl = document.createElement('div');
            sizeEl.className = 'text-[11px] text-[#5C546A] dark:text-[#A69FB5]';
            sizeEl.textContent = formatBytes(file.size);
            meta.append(nameEl, sizeEl);

            card.append(thumbWrap, meta);
            previewGrid.appendChild(card);
        });
    }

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
            const msg = `Hanya file gambar yang diperbolehkan (PDF/Word/dokumen ditolak): ${rejected.join(', ')}`;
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
        if (e.dataTransfer?.files?.length) addFiles(e.dataTransfer.files);
    });

    // Validate team evidence requirement nicely on submit without file size restriction
    const formEl = root.closest('form');
    formEl?.addEventListener('submit', (e) => {
        const visibility = document.querySelector('input[name="visibility"]:checked')?.value || 'team';
        if (visibility === 'team') {
            const keptCount = document.querySelectorAll('.existing-evidence-checkbox:checked').length;
            if (!isEdit && queuedFiles.length === 0 && keptCount === 0) {
                e.preventDefault();
                if (typeof window.opstikToast === 'function') {
                    window.opstikToast('Untuk laporan Tim Opstik, unggah minimal 1 foto kegiatan (evidence).');
                } else {
                    alert('Untuk laporan Tim Opstik, unggah minimal 1 foto kegiatan (evidence).');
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
            info.textContent = 'Belum ada file dipilih (tanpa batas ukuran file).';
        }
    });
});
</script>
@endpush
