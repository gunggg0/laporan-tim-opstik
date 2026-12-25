@extends('layouts.app')

@section('title', 'Master Data OpsTIK')
@section('page-title', 'Master Data OpsTIK')
@section('page-subtitle', 'Atur daftar Lokasi, Jenis RHK, Jenis Pekerjaan, dan Anggota Tim buat form laporan & kalender')

@section('content')
@php
    $categoryList = $categories ?? \App\Services\MasterDataService::categoryMeta();
    $initialTab = old('category', $activeTab ?? 'lokasi');
    if (! array_key_exists($initialTab, $categoryList)) {
        $initialTab = array_key_first($categoryList) ?? 'lokasi';
    }
@endphp

<div class="space-y-5" id="masterDataRoot" data-active-tab="{{ $initialTab }}">
    <!-- Category Tab Selector -->
    <div class="opstik-card p-3 sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex flex-wrap gap-1.5 p-1.5 rounded-2xl bg-[#F6F4F8] dark:bg-[#171C31] border border-[#E6E0EB] dark:border-[#2F385C]" role="tablist" aria-label="Kategori Master Data">
                @foreach ($categoryList as $catKey => $meta)
                    @php
                        $catItems = $itemsByCategory->get($catKey, collect());
                        $activeCount = $catItems->where('is_active', true)->count();
                        $totalCount = $catItems->count();
                        $isCurrent = $initialTab === $catKey;
                    @endphp
                    <button type="button"
                            role="tab"
                            aria-selected="{{ $isCurrent ? 'true' : 'false' }}"
                            data-master-tab="{{ $catKey }}"
                            class="master-tab-btn min-h-[40px] inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold transition-all duration-300 cursor-pointer {{ $isCurrent ? 'opstik-maroon-gradient text-white shadow-sm' : 'text-[#5C546A] dark:text-[#B0B8D4] hover:text-[#14101A] dark:hover:text-white' }}">
                        <span>{{ $meta['label'] }}</span>
                        <span class="master-tab-badge text-[11px] px-2 py-0.5 rounded-lg tabular-nums {{ $isCurrent ? 'bg-white/20 text-white' : 'bg-white dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4]' }}">
                            {{ $activeCount }}/{{ $totalCount }}
                        </span>
                    </button>
                @endforeach
            </div>

            <div class="text-xs text-[#5C546A] dark:text-[#B0B8D4] px-1">
                Data yang aktif langsung muncul di dropdown &amp; checklist laporan
            </div>
        </div>
    </div>

    <!-- Category Panels -->
    @foreach ($categoryList as $catKey => $meta)
        @php
            $catItems = $itemsByCategory->get($catKey, collect());
            $activeCount = $catItems->where('is_active', true)->count();
            $inactiveCount = $catItems->where('is_active', false)->count();
            $isCurrent = $initialTab === $catKey;
            $isOldForThisCat = old('category') === $catKey;
        @endphp

        <section data-master-panel="{{ $catKey }}"
                 role="tabpanel"
                 class="master-tab-panel space-y-5 {{ $isCurrent ? '' : 'hidden' }}">
            <!-- Quick Add Card -->
            <div class="opstik-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E0EB] dark:border-[#2F385C] pb-3.5">
                    <div>
                        <h2 class="font-display text-base font-bold text-[#14101A] dark:text-[#F1F3FA]">
                            {{ $meta['label'] }}
                        </h2>
                        <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4] mt-0.5">
                            {{ $meta['description'] }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 dark:text-emerald-300 font-semibold tabular-nums">
                            {{ $activeCount }} aktif
                        </span>
                        @if ($inactiveCount > 0)
                            <span class="px-2.5 py-1 rounded-xl bg-[#F6F4F8] dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4] font-semibold tabular-nums">
                                {{ $inactiveCount }} nonaktif
                            </span>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('master-data.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <input type="hidden" name="category" value="{{ $catKey }}">

                    <div class="sm:col-span-7">
                        <label for="add-name-{{ $catKey }}" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                            Tambah {{ $meta['label'] }} Baru <span class="text-[#B91C2E]">*</span>
                        </label>
                        <input id="add-name-{{ $catKey }}"
                               type="text"
                               name="name"
                               maxlength="255"
                               required
                               value="{{ $isOldForThisCat ? old('name') : '' }}"
                               placeholder="{{ $meta['placeholder'] }}"
                               class="opstik-input">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="add-order-{{ $catKey }}" class="block text-xs font-semibold text-[#5C546A] dark:text-[#B0B8D4] mb-1.5">
                            Urutan
                        </label>
                        <input id="add-order-{{ $catKey }}"
                               type="number"
                               name="sort_order"
                               min="0"
                               max="99999"
                               value="{{ $isOldForThisCat ? old('sort_order') : '' }}"
                               placeholder="Otomatis"
                               class="opstik-input tabular-nums">
                    </div>

                    <div class="sm:col-span-3 flex justify-end">
                        <button type="submit" class="opstik-btn-primary w-full">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Tambah {{ $meta['label'] }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Items List Card -->
            <div class="opstik-card overflow-hidden">
                <div class="px-5 py-3.5 bg-[#F6F4F8] dark:bg-[#171C31] border-b border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-semibold text-[#14101A] dark:text-[#F1F3FA]">
                        Daftar {{ $meta['label'] }} (<span class="tabular-nums font-bold">{{ $catItems->count() }}</span> item)
                    </div>
                    <div class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">
                        Ubah nama atau urutan lalu klik Simpan, atau nonaktifin aja biar laporan lama tetap aman
                    </div>
                </div>

                @if ($catItems->isEmpty())
                    <div class="p-10 text-center space-y-2">
                        <div class="font-display text-sm font-bold text-[#14101A] dark:text-[#F1F3FA]">Belum ada item {{ $meta['label'] }} nih</div>
                        <p class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Tambah item baru di form atas biar langsung bisa dipakai di form laporan.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-[#14101A] dark:bg-[#151A2E] text-white text-xs font-semibold">
                                    <th class="py-3 px-3.5 w-24">Urutan</th>
                                    <th class="py-3 px-3">Nama Item</th>
                                    <th class="py-3 px-3 w-28">Status</th>
                                    <th class="py-3 px-3.5 text-right whitespace-nowrap">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E6E0EB] dark:divide-[#2F385C] text-xs">
                                @foreach ($catItems as $item)
                                    <tr class="hover:bg-[#F6F4F8]/80 dark:hover:bg-[#252D4B]/70 transition-colors {{ $item->is_active ? '' : 'opacity-80' }}">
                                        <td class="py-2.5 px-3.5">
                                            <input type="number"
                                                   form="update-master-{{ $item->id }}"
                                                   name="sort_order"
                                                   min="0"
                                                   max="99999"
                                                   value="{{ $item->sort_order }}"
                                                   aria-label="Urutan {{ $item->name }}"
                                                   class="opstik-input w-20 text-center tabular-nums">
                                        </td>
                                        <td class="py-2.5 px-3">
                                            <input type="text"
                                                   form="update-master-{{ $item->id }}"
                                                   name="name"
                                                   maxlength="255"
                                                   required
                                                   value="{{ $item->name }}"
                                                   aria-label="Nama {{ $item->name }}"
                                                   class="opstik-input min-w-[200px] font-medium">
                                        </td>
                                        <td class="py-2.5 px-3 whitespace-nowrap">
                                            @if ($item->is_active)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-emerald-500/10 border border-emerald-500/25 text-emerald-700 dark:text-emerald-300 text-[11px] font-semibold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    Aktif
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-[#F6F4F8] dark:bg-[#212844] border border-[#E6E0EB] dark:border-[#36416B] text-[#5C546A] dark:text-[#B0B8D4] text-[11px] font-semibold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-[#8C83A0]"></span>
                                                    Nonaktif
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <form id="update-master-{{ $item->id }}" method="POST" action="{{ route('master-data.update', $item) }}" class="inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit"
                                                            class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#E6E0EB] dark:border-[#36416B] bg-white dark:bg-[#212844] hover:border-[#8C1B3A] dark:hover:border-[#C43A5B] hover:text-[#8C1B3A] dark:hover:text-[#F08FA6] text-xs font-semibold text-[#14101A] dark:text-[#F1F3FA] transition-colors cursor-pointer">
                                                        Simpan
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('master-data.update', $item) }}" class="inline">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="name" value="{{ $item->name }}">
                                                    <input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
                                                    <input type="hidden" name="is_active" value="{{ $item->is_active ? '0' : '1' }}">
                                                    <button type="submit"
                                                            class="min-h-[38px] px-3 py-1.5 rounded-xl border text-xs font-semibold transition-colors cursor-pointer {{ $item->is_active ? 'border-amber-500/35 bg-amber-500/10 text-amber-800 dark:text-amber-300 hover:bg-amber-500/20' : 'border-emerald-500/35 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-500/20' }}">
                                                        {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>

                                                <form method="POST" action="{{ route('master-data.destroy', $item) }}" class="inline"
                                                      onsubmit="return confirm('Yakin nih mau hapus item ini dari Master Data?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#B91C2E]/40 bg-[#F9EFF2] dark:bg-[#2B1525] hover:bg-[#6B0F1A] text-[#6B0F1A] dark:text-[#F8B4C4] hover:text-white text-xs font-semibold transition-colors cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabButtons = Array.from(document.querySelectorAll('.master-tab-btn'));
    const panels = Array.from(document.querySelectorAll('.master-tab-panel'));
    if (!tabButtons.length || !panels.length) return;

    function activateTab(tabKey, updateUrl = true) {
        tabButtons.forEach((btn) => {
            const active = btn.dataset.masterTab === tabKey;
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
            btn.classList.toggle('opstik-maroon-gradient', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-[#5C546A]', !active);
            btn.classList.toggle('dark:text-[#B0B8D4]', !active);

            const badge = btn.querySelector('.master-tab-badge');
            if (badge) {
                badge.classList.toggle('bg-white/20', active);
                badge.classList.toggle('text-white', active);
                badge.classList.toggle('bg-white', !active);
                badge.classList.toggle('dark:bg-[#212844]', !active);
                badge.classList.toggle('border', !active);
                badge.classList.toggle('border-[#E6E0EB]', !active);
                badge.classList.toggle('dark:border-[#36416B]', !active);
                badge.classList.toggle('text-[#5C546A]', !active);
                badge.classList.toggle('dark:text-[#B0B8D4]', !active);
            }
        });

        panels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.masterPanel !== tabKey);
        });

        if (updateUrl && window.history?.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('category', tabKey);
            window.history.replaceState({}, '', url.toString());
        }
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activateTab(btn.dataset.masterTab, true);
        });
    });
});
</script>
@endpush
