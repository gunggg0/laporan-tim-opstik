@extends('layouts.app')

@section('title', 'Edit Laporan')
@section('page-title', 'Edit Laporan Kerja')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('laporan.index') }}" class="opstik-btn-outline text-xs">
            &larr; Balik ke Daftar Laporan
        </a>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('laporan.preview', ['id' => $laporan->id]) }}" class="opstik-btn-outline text-xs">Cek Preview Cetak</a>
            <span class="text-xs font-medium text-[#5C546A] dark:text-[#B0B8D4]">Lagi Mode Edit, nih</span>
        </div>
    </div>

    <form method="POST" action="{{ route('laporan.update', $laporan) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        @include('laporan._form', ['laporan' => $laporan])

        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Tenang aja, setiap update bakal otomatis kecatat di log aktivitas, lho.</span>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('laporan.index') }}" class="opstik-btn-outline">Batal</a>
                <button type="submit" class="opstik-btn-primary">
                    Simpan Perubahan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
