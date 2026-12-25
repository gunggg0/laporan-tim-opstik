@extends('layouts.app')

@section('title', 'Hak Cipta')
@section('page-title', 'Hak Cipta')
@section('page-subtitle', 'Perlindungan hak kekayaan intelektual dan aset aplikasi Portal OpsTIK')

@section('content')
<div class="max-w-4xl mx-auto opstik-card overflow-hidden">
    <div class="px-6 py-5 opstik-maroon-gradient text-white">
        <div class="text-xs font-semibold text-white/80">Info Legal</div>
        <h2 class="font-display mt-1 text-xl font-bold tracking-tight">Hak Cipta</h2>
    </div>

    <div class="p-6 space-y-5 text-sm text-[#1E1928] dark:text-[#F1F3FA] leading-relaxed">
        <p>
            Semua konten, desain tampilan, kode program, struktur database, dokumentasi, dan data operasional di aplikasi <strong>Portal OpsTIK</strong> dilindungi oleh Undang-Undang Hak Cipta Republik Indonesia beserta peraturan hukum yang berlaku, lho.
        </p>

        <div class="rounded-2xl border border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8] dark:bg-[#1E243D] p-5 space-y-2.5">
            <div class="text-xs font-bold text-[#8C1B3A] dark:text-[#F08FA6]">Yang Nggak Boleh Dilakukan Tanpa Izin</div>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#B0B8D4] text-xs sm:text-sm">
                <li>Nyalin, menggandakan, atau nyebarin sebagian maupun seluruh isi aplikasi tanpa izin tertulis dari pengelola OpsTIK.</li>
                <li>Ngelakuin modifikasi ilegal, peretasan, atau aksi apa pun yang bisa ganggu ketersediaan dan keamanan sistem.</li>
                <li>Pakai aplikasi atau aset dokumentasi di dalamnya buat keperluan komersial tanpa persetujuan resmi.</li>
            </ul>
        </div>

        <p class="text-[#5C546A] dark:text-[#B0B8D4]">
            Hak cipta ini berlaku penuh, dan pelanggaran terhadap aturan di atas bisa diproses sesuai ketentuan hukum dan kebijakan organisasi yang berlaku.
        </p>

        <div class="pt-4 border-t border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-2 text-xs text-[#5C546A] dark:text-[#B0B8D4]">
            <span>&copy; 2025 Team OpsTIK - PUSDATIN. Semua Hak Dilindungi.</span>
            <a href="{{ route('laporan.index') }}" class="text-[#8C1B3A] dark:text-[#F08FA6] font-semibold hover:underline">Balik ke Laporan</a>
        </div>
    </div>
</div>
@endsection
