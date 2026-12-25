@extends('layouts.app')

@section('title', !empty($isDuplicate) ? 'Duplikat Laporan' : 'Tambah Laporan')
@section('page-title', !empty($isDuplicate) ? 'Duplikat Laporan' : 'Bikin Laporan Baru')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('laporan.index') }}" class="opstik-btn-outline text-xs">
            &larr; Balik ke Daftar Laporan
        </a>
        @if (!empty($isDuplicate))
            <span class="text-xs font-medium text-[#5C546A] dark:text-[#B0B8D4]">Lagi Mode Duplikat, nih</span>
        @endif
    </div>

    <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @include('laporan._form')

        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-[#5C546A] dark:text-[#B0B8D4]">Cek lagi visibilitas dan uraian kerjanya sebelum disimpan, biar langsung sip!</span>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('laporan.index') }}" class="opstik-btn-outline">Batal</a>
                <button type="submit" class="opstik-btn-primary">
                    Simpan Laporan
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
