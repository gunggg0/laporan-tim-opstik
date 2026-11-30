@extends('layouts.app')

@section('title', 'Edit Laporan')
@section('page-title', 'Edit Laporan Operasional')
@section('page-subtitle', 'Perbarui detail pekerjaan, visibilitas, atau kelola dokumentasi foto')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('laporan.index') }}" class="opstik-btn-outline text-xs">
            &larr; Kembali ke Daftar Laporan
        </a>
        <div class="flex items-center gap-2.5">
            <a href="{{ route('laporan.preview', ['id' => $laporan->id]) }}" class="opstik-btn-outline text-xs">Preview Cetak</a>
            <span class="text-xs font-medium text-[#5C546A] dark:text-[#A69FB5]">Mode Penyuntingan</span>
        </div>
    </div>

    <form method="POST" action="{{ route('laporan.update', $laporan) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        @include('laporan._form', ['laporan' => $laporan])

        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Perubahan akan dicatat pada log aktivitas sistem.</span>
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
