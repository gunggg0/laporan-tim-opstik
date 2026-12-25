@extends('layouts.app')

@section('title', 'Kalender & Agenda')
@section('page-title', 'Kalender Laporan & Agenda OpsTIK')

@section('content')
<div class="grid lg:grid-cols-12 gap-5 items-start">
    <!-- Left Sidebar Panel -->
    <div class="lg:col-span-4 min-w-0 space-y-5">
        <!-- Selected Date Card -->
        <div class="opstik-card overflow-hidden">
            <div class="p-5 opstik-maroon-gradient text-white flex items-center justify-between gap-3">
                <div>
                    <div id="selectedWeekday" class="text-xs font-semibold text-white/80">Hari Ini</div>
                    <div class="mt-1 flex items-baseline gap-2.5">
                        <span id="selectedDayNum" class="font-display text-4xl font-bold tabular-nums leading-none">{{ now()->format('d') }}</span>
                        <span id="selectedMonthYear" class="text-sm font-semibold text-white/90">{{ now()->translatedFormat('F Y') }}</span>
                    </div>
                </div>
                @if ($canManageAgendas)
                    <button type="button" id="btnNewAgenda" class="min-h-[40px] px-3.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-semibold shrink-0 transition-colors cursor-pointer">
                        + Tambah Agenda
                    </button>
                @endif
            </div>

            <!-- Items on Selected Date -->
            <div class="p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">Jadwal &amp; Laporan Hari Ini</h2>
                    <span id="summaryDateChip" class="text-xs font-medium text-[#5C546A] dark:text-[#B0B8D4]">{{ now()->toDateString() }}</span>
                </div>
                <div id="dailyItemsContainer" class="space-y-2.5">
                    <div class="text-xs text-[#5C546A] dark:text-[#B0B8D4] py-4 text-center">Lagi ngeload jadwal...</div>
                </div>
                @if ($canManageAgendas)
                    <button type="button" id="btnNewAgendaInline" class="opstik-btn-outline w-full text-xs">
                        + Bikin Agenda di Tanggal Ini
                    </button>
                @endif
            </div>
        </div>

        <!-- Monthly Statistics Card -->
        <div class="opstik-card p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3">
                <div>
                    <div class="text-xs font-semibold text-[#8C1B3A] dark:text-[#E28199]">Rekap Periode</div>
                    <h2 class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Statistik Bulan Ini</h2>
                </div>
                <span id="statsMonthLabel" class="text-xs font-semibold text-[#6B0F1A] dark:text-[#F08FA6]">-</span>
            </div>

            <div class="grid grid-cols-3 gap-2.5 text-center">
                <div class="rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8] dark:bg-[#1E243D] p-3">
                    <div class="text-[11px] font-medium text-[#5C546A] dark:text-[#B0B8D4]">Total</div>
                    <div id="statTotalKegiatan" class="font-display text-xl font-bold text-[#14101A] dark:text-[#F1F3FA] tabular-nums">0</div>
                </div>
                <div class="rounded-2xl border border-[#E6D0D7] dark:border-[#8C1B3A]/40 bg-[#F9EFF2] dark:bg-[#8C1B3A]/20 p-3">
                    <div class="text-[11px] font-medium text-[#6B0F1A] dark:text-[#F8C6D3]">Tim</div>
                    <div id="statTeamCount" class="font-display text-xl font-bold text-[#6B0F1A] dark:text-[#F8C6D3] tabular-nums">0</div>
                </div>
                <div class="rounded-2xl bg-[#14101A] dark:bg-[#252D4B] border border-transparent dark:border-[#36416B] p-3 text-white">
                    <div class="text-[11px] font-medium text-[#D0C9DE] dark:text-[#B0B8D4]">Private</div>
                    <div id="statPrivateCount" class="font-display text-xl font-bold tabular-nums">0</div>
                </div>
            </div>

            <div class="space-y-2">
                <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Sebaran Jenis RHK</div>
                <div id="statRhkBars" class="space-y-2 text-xs"></div>
            </div>

            <div class="space-y-2 pt-2 border-t border-[#E6E0EB] dark:border-[#2F385C]">
                <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4]">Sebaran Lokasi</div>
                <div id="statLokasiBars" class="space-y-2 text-xs"></div>
            </div>
        </div>
    </div>

    <!-- Right Calendar Panel -->
    <div class="lg:col-span-8 min-w-0 space-y-4">
        <!-- Legend -->
        <div class="opstik-card px-4 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-[#1E1928] dark:text-[#F1F3FA]">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-md bg-[#8C1B3A] inline-block"></span>
                    <span>Agenda OpsTIK</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-md bg-[#1E293B] dark:bg-[#334155] inline-block"></span>
                    <span>Laporan Tim Opstik</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-md bg-[#DE672F] inline-block"></span>
                    <span>Laporan Private</span>
                </div>
            </div>
        </div>

        <div class="opstik-card p-4 sm:p-5 opstik-fc">
            <div id="opstikCalendar"></div>
        </div>
    </div>
</div>

<!-- Agenda Create / Edit / View Modal -->
<div id="agendaModal" class="opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between">
            <h3 id="agendaModalTitle" class="font-display text-sm font-bold tracking-tight">Bikin Agenda Baru</h3>
            <button type="button" data-close-modal="agendaModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
        </div>

        <form id="agendaForm" class="p-5 overflow-y-auto space-y-4">
            @csrf
            <input type="hidden" name="id" id="agenda_id">

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Judul Agenda <span class="text-[#B91C2E]">*</span></label>
                    <input type="text" name="title" id="agenda_title" class="opstik-input" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tanggal Mulai <span class="text-[#B91C2E]">*</span></label>
                    <input type="text" name="tanggal_mulai" id="agenda_tanggal_mulai" placeholder="dd/mm/yyyy" autocomplete="off" class="opstik-input opstik-datepicker" required>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Tanggal Selesai</label>
                    <input type="text" name="tanggal_selesai" id="agenda_tanggal_selesai" placeholder="dd/mm/yyyy" autocomplete="off" class="opstik-input opstik-datepicker">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Waktu Mulai</label>
                    <select name="start_time" id="start_time" class="opstik-input">
                        <option value="">-- Pilih --</option>
                        @foreach ($timeSlots as $slot)
                            <option value="{{ $slot }}">{{ $slot }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Waktu Selesai</label>
                    <select name="end_time" id="end_time" class="opstik-input">
                        <option value="">-- Pilih --</option>
                        @foreach ($timeSlots as $slot)
                            <option value="{{ $slot }}">{{ $slot }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Lokasi</label>
                    <select name="lokasi" id="agenda_lokasi" class="opstik-input">
                        <option value="">-- Pilih Lokasi --</option>
                        @foreach ($lokasiOptions as $lok)
                            <option value="{{ $lok }}">{{ $lok }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Detail Lokasi</label>
                    <input type="text" name="lokasi_detail" id="agenda_lokasi_detail" class="opstik-input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Jenis RHK</label>
                    <select name="jenis_rhk" id="agenda_jenis_rhk" class="opstik-input">
                        <option value="">-- Pilih Jenis RHK --</option>
                        @foreach ($jenisRhkOptions as $rhk)
                            <option value="{{ $rhk }}">{{ $rhk }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">PIC</label>
                    <input type="text" name="pic" id="agenda_pic" class="opstik-input">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Uraian Agenda</label>
                    <textarea name="uraian" id="agenda_uraian" rows="3" class="opstik-input"></textarea>
                </div>

                @if ($canManageAgendas)
                    <div>
                        <label for="agenda_evidence" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Evidence (Multi-gambar, ukuran bebas)</label>
                        <div class="rounded-2xl border border-dashed border-[#D6CEE0] dark:border-[#36416B] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] bg-[#F6F4F8]/70 dark:bg-[#1E243D] p-3.5 transition-colors">
                            <input type="file" name="evidence[]" id="agenda_evidence" multiple accept="image/*,.heic,.heif,.avif,.jfif,.tiff,.tif,.webp,.bmp,.svg,.ico"
                                   class="block w-full text-xs text-[#5C546A] dark:text-[#B0B8D4] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#14101A] dark:file:bg-[#252D4B] file:text-white hover:file:bg-[#6B0F1A] cursor-pointer">
                        </div>
                    </div>
                    <div>
                        <label for="agenda_bukti" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Bukti Permintaan</label>
                        <div class="rounded-2xl border border-dashed border-[#D6CEE0] dark:border-[#36416B] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] bg-[#F6F4F8]/70 dark:bg-[#1E243D] p-3.5 transition-colors">
                            <input type="file" name="bukti_permintaan" id="agenda_bukti" accept="image/*,.pdf"
                                   class="block w-full text-xs text-[#5C546A] dark:text-[#B0B8D4] file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#14101A] dark:file:bg-[#252D4B] file:text-white hover:file:bg-[#6B0F1A] cursor-pointer">
                        </div>
                    </div>
                @endif
            </div>

            <div id="agendaErrorBox" class="hidden rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2A121C] px-3.5 py-2.5 text-xs text-[#6B0F1A] dark:text-[#F8B4C4]"></div>
        </form>

        <div class="px-5 py-3.5 bg-[#F6F4F8] dark:bg-[#151A2E] border-t border-[#E6E0EB] dark:border-[#2F385C] flex items-center justify-between gap-2">
            @if ($canManageAgendas)
                <button type="button" id="btnDeleteAgenda" class="hidden min-h-[40px] px-3.5 rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2A121C] text-[#6B0F1A] dark:text-[#F8B4C4] hover:bg-[#6B0F1A] hover:text-white text-xs font-semibold cursor-pointer transition-colors">
                    Hapus Agenda
                </button>
                <div class="ml-auto flex items-center gap-2">
                    <button type="button" data-close-modal="agendaModal" class="opstik-btn-outline">Batal</button>
                    <button type="button" id="btnSaveAgenda" class="opstik-btn-primary">Simpan Agenda</button>
                </div>
            @else
                <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Cuma bisa lihat aja ya (khusus pengelola agenda)</span>
                <button type="button" data-close-modal="agendaModal" class="opstik-btn-outline">Tutup</button>
            @endif
        </div>
    </div>
</div>

<!-- Report Quick-Preview Modal -->
<div id="reportQuickModal" class="opstik-modal" role="dialog" aria-modal="true">
    <div class="opstik-modal-panel max-w-lg overflow-hidden">
        <div class="px-5 py-4 opstik-maroon-gradient text-white flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span id="rqBadge" class="px-2.5 py-0.5 rounded-xl text-[11px] font-semibold bg-white/20 text-white">Tim Opstik</span>
                <h3 id="rqTitle" class="font-display mt-1.5 text-sm font-bold truncate">-</h3>
            </div>
            <button type="button" data-close-modal="reportQuickModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-lg leading-none cursor-pointer">&times;</button>
        </div>
        <div class="p-5 space-y-3.5 text-xs">
            <div class="grid grid-cols-2 gap-3 bg-[#F6F4F8] dark:bg-[#1E243D] border border-[#E6E0EB] dark:border-[#2F385C] rounded-2xl p-3.5">
                <div>
                    <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">Tanggal</div>
                    <div id="rqDate" class="font-semibold text-[#14101A] dark:text-[#F1F3FA] mt-0.5">-</div>
                </div>
                <div>
                    <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">Jenis RHK</div>
                    <div id="rqRhk" class="font-semibold text-[#14101A] dark:text-[#F1F3FA] mt-0.5">-</div>
                </div>
                <div class="col-span-2">
                    <div class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">Lokasi</div>
                    <div id="rqLocation" class="font-semibold text-[#14101A] dark:text-[#F1F3FA] mt-0.5">-</div>
                </div>
            </div>
            <div>
                <div class="text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">Uraian</div>
                <p id="rqUraian" class="text-xs text-[#1E1928] dark:text-[#F1F3FA] whitespace-pre-line leading-relaxed max-h-48 overflow-y-auto"></p>
            </div>
        </div>
        <div class="px-5 py-3.5 bg-[#F6F4F8] dark:bg-[#151A2E] border-t border-[#E6E0EB] dark:border-[#2F385C] flex justify-end gap-2">
            <button type="button" data-close-modal="reportQuickModal" class="opstik-btn-outline">Tutup</button>
            <a id="rqPreviewBtn" href="#" class="opstik-btn-primary">Lihat Preview Lengkap</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const libs = window.OpstikLibs;
    if (!libs || !libs.Calendar) return;

    const canManage = @json((bool) $canManageAgendas);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const summaryUrl = @json(route('agenda.summary', [], false));
    const eventsUrl = @json(route('agenda.events', [], false));
    const storeUrl = @json(route('agenda.store', [], false));
    const showTemplateUrl = @json(route('agenda.show', ['agenda' => '__ID__'], false));
    const destroyTemplateUrl = @json(route('agenda.destroy', ['agenda' => '__ID__'], false));

    let activeDate = @json(now()->toDateString());

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function formatHeaderDate(dateStr) {
        const dt = new Date(dateStr + 'T00:00:00');
        document.getElementById('selectedDayNum').textContent = String(dt.getDate()).padStart(2, '0');
        document.getElementById('selectedMonthYear').textContent = dt.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        document.getElementById('selectedWeekday').textContent = dt.toLocaleDateString('id-ID', { weekday: 'long' });
        document.getElementById('summaryDateChip').textContent = dateStr;
    }

    function renderBars(containerId, items, barColorClass) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (!items || !items.length) {
            el.innerHTML = '<div class="text-xs italic text-[#8C83A0] dark:text-[#B0B8D4]">Belum ada data bulan ini, nih.</div>';
            return;
        }
        el.innerHTML = items.map(item => `
            <div>
                <div class="flex items-center justify-between text-[11px] mb-1">
                    <span class="font-medium text-[#1E1928] dark:text-[#F1F3FA] truncate">${escapeHtml(item.label)}</span>
                    <span class="text-[#5C546A] dark:text-[#B0B8D4] tabular-nums">${item.count} (${item.percentage}%)</span>
                </div>
                <div class="h-2 w-full rounded-full bg-[#EFEBF4] dark:bg-[#252D4B] overflow-hidden">
                    <div class="h-full rounded-full ${barColorClass}" style="width: ${Math.min(100, Number(item.percentage) || 0)}%"></div>
                </div>
            </div>
        `).join('');
    }

    async function loadSummary(dateStr) {
        activeDate = dateStr;
        formatHeaderDate(dateStr);
        const container = document.getElementById('dailyItemsContainer');
        container.innerHTML = '<div class="text-xs text-[#5C546A] dark:text-[#B0B8D4] py-4 text-center">Lagi dimuat...</div>';

        try {
            const res = await fetch(`${summaryUrl}?date=${encodeURIComponent(dateStr)}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await res.json();

            const agendas = data.agendas || [];
            const laporans = data.laporans || [];

            if (!agendas.length && !laporans.length) {
                container.innerHTML = '<div class="rounded-2xl border border-dashed border-[#E6E0EB] dark:border-[#2F385C] p-4 text-center text-xs text-[#5C546A] dark:text-[#B0B8D4]">Kosong nih, belum ada agenda atau laporan di tanggal ini.</div>';
            } else {
                const cards = [];

                agendas.forEach(a => {
                    cards.push(`
                        <button type="button" data-open-agenda="${a.id}"
                                class="w-full text-left rounded-2xl border border-[#B91C2E]/35 bg-[#F9EFF2] dark:bg-[#8C1B3A]/15 hover:brightness-95 p-3.5 transition-all cursor-pointer">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-lg opstik-maroon-gradient text-white text-[10px] font-semibold">Agenda</span>
                                <span class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">${escapeHtml(a.time || '')}</span>
                            </div>
                            <div class="mt-1.5 text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">${escapeHtml(a.title)}</div>
                            ${a.lokasi ? `<div class="mt-0.5 text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">${escapeHtml(a.lokasi)}</div>` : ''}
                        </button>
                    `);
                });

                laporans.forEach(l => {
                    const isPrivate = l.visibility === 'private';
                    cards.push(`
                        <a href="${escapeHtml(l.preview_url)}"
                           class="block rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-white dark:bg-[#1E243D] hover:border-[#8C1B3A] p-3.5 transition-colors">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-lg ${isPrivate ? 'bg-[#DE672F] text-white' : 'bg-[#1E293B] text-white'} text-[10px] font-semibold">
                                    ${isPrivate ? 'Laporan Private' : 'Laporan Tim'}
                                </span>
                                <span class="text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">${escapeHtml(l.jenis_rhk || 'Opsional')}</span>
                            </div>
                            <div class="mt-1.5 text-xs font-bold text-[#14101A] dark:text-[#F1F3FA]">${escapeHtml(l.title)}</div>
                            ${l.lokasi ? `<div class="mt-0.5 text-[11px] text-[#5C546A] dark:text-[#B0B8D4]">${escapeHtml(l.lokasi)}</div>` : ''}
                        </a>
                    `);
                });

                container.innerHTML = cards.join('');
                container.querySelectorAll('[data-open-agenda]').forEach(btn => {
                    btn.addEventListener('click', () => openAgendaDetail(btn.dataset.openAgenda));
                });
            }

            if (data.stats) {
                document.getElementById('statsMonthLabel').textContent = data.stats.month_label || '-';
                document.getElementById('statTotalKegiatan').textContent = data.stats.total_kegiatan ?? 0;
                document.getElementById('statTeamCount').textContent = data.stats.team_count ?? 0;
                document.getElementById('statPrivateCount').textContent = data.stats.private_count ?? 0;
                renderBars('statRhkBars', data.stats.jenis_rhk || [], 'bg-[#8C1B3A]');
                renderBars('statLokasiBars', data.stats.lokasi || [], 'bg-[#3B3054] dark:bg-[#5A6B9C]');
            }
        } catch (err) {
            container.innerHTML = '<div class="text-xs text-[#8C1B3A] dark:text-[#F08FA6] py-3">Waduh, gagal muat ringkasan tanggal.</div>';
        }
    }

    // Agenda Modal Helpers
    const agendaForm = document.getElementById('agendaForm');
    const agendaErrorBox = document.getElementById('agendaErrorBox');
    const btnDeleteAgenda = document.getElementById('btnDeleteAgenda');

    function setAgendaDates(startYmd, endYmd) {
        const startEl = document.getElementById('agenda_tanggal_mulai');
        const endEl = document.getElementById('agenda_tanggal_selesai');
        if (typeof window.syncOpstikDatepicker === 'function') {
            window.syncOpstikDatepicker(startEl, startYmd || '');
            window.syncOpstikDatepicker(endEl, endYmd || '');
        } else {
            if (startEl) startEl.value = startYmd || '';
            if (endEl) endEl.value = endYmd || '';
        }
    }

    function resetAgendaModal(dateStr) {
        agendaForm.reset();
        document.getElementById('agenda_id').value = '';
        const targetDate = dateStr || activeDate;
        setAgendaDates(targetDate, targetDate);
        document.getElementById('agendaModalTitle').textContent = 'Bikin Agenda Baru';
        agendaErrorBox.classList.add('hidden');
        btnDeleteAgenda?.classList.add('hidden');
        setFormReadOnly(false);
    }

    function setFormReadOnly(disabled) {
        agendaForm.querySelectorAll('input, select, textarea').forEach(el => {
            if (el.type !== 'hidden') el.disabled = disabled;
            if (el._flatpickr?.altInput) {
                el._flatpickr.altInput.disabled = disabled;
            }
        });
    }

    async function openAgendaDetail(agendaId) {
        try {
            const url = showTemplateUrl.replace('__ID__', agendaId);
            const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const { agenda } = await res.json();

            agendaForm.reset();
            agendaErrorBox.classList.add('hidden');
            document.getElementById('agendaModalTitle').textContent = canManage ? 'Detail / Edit Agenda' : 'Detail Agenda';
            document.getElementById('agenda_id').value = agenda.id;
            document.getElementById('agenda_title').value = agenda.title || '';
            setAgendaDates(agenda.tanggal_mulai || '', agenda.tanggal_selesai || agenda.tanggal_mulai || '');
            document.getElementById('start_time').value = agenda.start_time || '';
            document.getElementById('end_time').value = agenda.end_time || '';
            document.getElementById('agenda_lokasi').value = agenda.lokasi || '';
            document.getElementById('agenda_lokasi_detail').value = agenda.lokasi_detail || '';
            document.getElementById('agenda_jenis_rhk').value = agenda.jenis_rhk || '';
            document.getElementById('agenda_pic').value = agenda.pic || '';
            document.getElementById('agenda_uraian').value = agenda.uraian || '';

            setFormReadOnly(!canManage);
            if (canManage && btnDeleteAgenda) {
                btnDeleteAgenda.classList.remove('hidden');
            }
            window.opstikModal.open('agendaModal');
        } catch (err) {
            if (typeof window.opstikToast === 'function') {
                window.opstikToast('Gagal ambil detail agenda nih.');
            } else {
                alert('Gagal ambil detail agenda nih.');
            }
        }
    }

    const openCreateAgendaForSelectedDate = () => {
        resetAgendaModal(activeDate);
        window.opstikModal.open('agendaModal');
    };
    document.getElementById('btnNewAgenda')?.addEventListener('click', openCreateAgendaForSelectedDate);
    document.getElementById('btnNewAgendaInline')?.addEventListener('click', openCreateAgendaForSelectedDate);

    function highlightSelectedCalendarDate(dateStr) {
        document.querySelectorAll('#opstikCalendar .fc-daygrid-day.opstik-day-selected')
            .forEach(el => el.classList.remove('opstik-day-selected'));
        const target = document.querySelector(`#opstikCalendar .fc-daygrid-day[data-date="${CSS.escape(dateStr)}"]`);
        target?.classList.add('opstik-day-selected');
    }

    // Initialize FullCalendar
    const calEl = document.getElementById('opstikCalendar');
    const calendar = new libs.Calendar(calEl, {
        plugins: libs.fullCalendarPlugins,
        initialView: 'dayGridMonth',
        locale: 'id',
        height: 'auto',
        dayMaxEvents: 3,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay',
        },
        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            week: 'Minggu',
            day: 'Hari',
        },
        events: async (fetchInfo, successCallback, failureCallback) => {
            try {
                const params = new URLSearchParams({
                    start: fetchInfo.startStr,
                    end: fetchInfo.endStr,
                });
                const res = await fetch(`${eventsUrl}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.status === 401) {
                    window.opstikModal?.open('sessionExpiredModal');
                    failureCallback(new Error('HTTP 401'));
                    return;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                successCallback(Array.isArray(data) ? data : []);
            } catch (err) {
                if (typeof window.opstikToast === 'function') {
                    window.opstikToast('Gagal memuat event kalender & agenda.');
                }
                failureCallback(err);
            }
        },
        datesSet() {
            highlightSelectedCalendarDate(activeDate);
        },
        eventDidMount(info) {
            const props = info.event.extendedProps || {};
            let bg = '#1E293B';
            let border = '#0F172A';
            const text = '#FFFFFF';

            if (props.type === 'agenda') {
                bg = '#8C1B3A';
                border = '#6B0F1A';
            } else if (props.visibility === 'private') {
                bg = '#DE672F';
                border = '#B84F1E';
            }

            info.el.style.backgroundColor = bg;
            info.el.style.borderColor = border;
            info.el.style.color = text;
            info.el.style.setProperty('--fc-event-bg-color', bg);
            info.el.style.setProperty('--fc-event-border-color', border);
            info.el.style.setProperty('--fc-event-text-color', text);
            const mainEl = info.el.querySelector('.fc-event-main');
            if (mainEl) {
                mainEl.style.color = text;
            }
        },
        eventContent(arg) {
            const props = arg.event.extendedProps || {};
            const prefix = props.type === 'agenda'
                ? (props.time ? `${props.time} ` : '')
                : (props.visibility === 'private' ? '[Private] ' : '[Tim] ');
            return {
                html: `<div class="truncate font-medium text-white"><span class="text-[10px] opacity-90">${escapeHtml(prefix)}</span>${escapeHtml(arg.event.title)}</div>`,
            };
        },
        dateClick(info) {
            highlightSelectedCalendarDate(info.dateStr);
            loadSummary(info.dateStr);
        },
        eventClick(info) {
            const props = info.event.extendedProps || {};
            if (props.type === 'agenda') {
                openAgendaDetail(props.entity_id);
                return;
            }

            // Report Quick-Preview Modal
            const isPrivate = props.visibility === 'private';
            const badge = document.getElementById('rqBadge');
            badge.textContent = isPrivate ? 'Laporan Private' : 'Tim Opstik';
            badge.className = isPrivate
                ? 'px-2.5 py-0.5 rounded-xl text-[11px] font-semibold bg-[#14101A]/75 border border-white/20 text-white'
                : 'px-2.5 py-0.5 rounded-xl text-[11px] font-semibold bg-white/20 text-white';

            document.getElementById('rqTitle').textContent = info.event.title;
            document.getElementById('rqDate').textContent = info.event.startStr;
            document.getElementById('rqRhk').textContent = props.jenis_rhk || 'Opsional / -';
            document.getElementById('rqLocation').textContent = props.lokasi || '-';
            document.getElementById('rqUraian').textContent = props.uraian || 'Belum ada uraiannya.';
            document.getElementById('rqPreviewBtn').href = props.preview_url || '#';
            window.opstikModal.open('reportQuickModal');
        },
    });

    calendar.render();
    loadSummary(activeDate);

    // Save Agenda
    document.getElementById('btnSaveAgenda')?.addEventListener('click', async () => {
        agendaErrorBox.classList.add('hidden');
        const fd = new FormData(agendaForm);
        const startT = document.getElementById('start_time').value;
        const endT = document.getElementById('end_time').value;
        if (startT || endT) {
            fd.set('perkiraan_waktu', `${startT || '00:00'} - ${endT || '00:00'}`);
        }

        try {
            const res = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            });
            const data = await res.json();
            if (!res.ok) {
                const msg = data.message || 'Waduh, gagal nyimpan agenda.';
                agendaErrorBox.textContent = msg;
                agendaErrorBox.classList.remove('hidden');
                return;
            }
            window.opstikModal.close('agendaModal');
            calendar.refetchEvents();
            loadSummary(document.getElementById('agenda_tanggal_mulai').value || activeDate);
        } catch (err) {
            agendaErrorBox.textContent = 'Koneksi lagi bermasalah pas nyimpan agenda, coba lagi ya.';
            agendaErrorBox.classList.remove('hidden');
        }
    });

    // Delete Agenda
    btnDeleteAgenda?.addEventListener('click', async () => {
        const id = document.getElementById('agenda_id').value;
        if (!id || !confirm('Serius mau hapus agenda ini?')) return;

        try {
            const url = destroyTemplateUrl.replace('__ID__', id);
            const res = await fetch(url, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            window.opstikModal.close('agendaModal');
            calendar.refetchEvents();
            loadSummary(activeDate);
        } catch (err) {
            agendaErrorBox.textContent = 'Gagal hapus agenda nih.';
            agendaErrorBox.classList.remove('hidden');
        }
    });
});
</script>
@endpush
