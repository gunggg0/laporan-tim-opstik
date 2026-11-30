@extends('layouts.app')

@section('title', 'Tambah Laporan')
@section('page-title', 'Tambah Laporan Baru')
@section('page-subtitle', 'Buat laporan Tim Opstik atau catatan Private dengan bantuan rekomendasi AI lokal')

@section('content')
<div class="max-w-5xl mx-auto">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('laporan.index') }}" class="opstik-btn-outline text-xs">
            &larr; Kembali ke Daftar Laporan
        </a>
        <span class="text-xs font-medium text-[#5C546A] dark:text-[#A69FB5]">Formulir Pelaporan OpsTIK</span>
    </div>

    <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @include('laporan._form')

        <div class="opstik-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <span class="text-xs text-[#5C546A] dark:text-[#A69FB5]">Pastikan visibilitas dan uraian pekerjaan sudah sesuai sebelum menyimpan.</span>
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
