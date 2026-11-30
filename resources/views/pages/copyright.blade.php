@extends('layouts.app')

@section('title', 'Hak Cipta')
@section('page-title', 'Hak Cipta')
@section('page-subtitle', 'Perlindungan kekayaan intelektual dan aset aplikasi Laporan OpsTIK')

@section('content')
<div class="max-w-4xl mx-auto opstik-card overflow-hidden">
    <div class="px-6 py-5 opstik-maroon-gradient text-white">
        <div class="text-xs font-semibold text-white/80">Pemberitahuan Legal</div>
        <h2 class="font-display mt-1 text-xl font-bold tracking-tight">Hak Cipta</h2>
    </div>

    <div class="p-6 space-y-5 text-sm text-[#1E1928] dark:text-[#EAE4F2] leading-relaxed">
        <p>
            Seluruh konten, desain antarmuka, kode program, struktur basis data, dokumentasi, dan data operasional pada aplikasi <strong>Laporan OpsTIK</strong> dilindungi oleh Undang-Undang Hak Cipta Republik Indonesia serta peraturan perundang-undangan yang berlaku.
        </p>

        <div class="rounded-2xl border border-[#E6E0EB] dark:border-[#2E2740] bg-[#F6F4F8] dark:bg-[#191525] p-5 space-y-2.5">
            <div class="text-xs font-bold text-[#8C1B3A] dark:text-[#F08FA6]">Larangan Penggunaan Tanpa Izin</div>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#A69FB5] text-xs sm:text-sm">
                <li>Menyalin, menggandakan, atau mendistribusikan sebagian atau seluruh isi aplikasi tanpa izin tertulis dari pengelola OpsTIK.</li>
                <li>Melakukan modifikasi tidak sah, peretasan, atau upaya lain yang bertujuan mengganggu ketersediaan dan keamanan sistem.</li>
                <li>Menggunakan aplikasi atau aset dokumentasi di dalamnya untuk tujuan komersial tanpa persetujuan resmi.</li>
            </ul>
        </div>

        <p class="text-[#5C546A] dark:text-[#A69FB5]">
            Hak cipta ini berlaku penuh dan setiap pelanggaran terhadap ketentuan di atas dapat diproses sesuai ketentuan hukum dan kebijakan organisasi yang berlaku.
        </p>

        <div class="pt-4 border-t border-[#E6E0EB] dark:border-[#272136] flex flex-wrap items-center justify-between gap-2 text-xs text-[#5C546A] dark:text-[#A69FB5]">
            <span>&copy; 2025 Team OpsTIK - PUSDATIN. Semua Hak Dilindungi.</span>
            <a href="{{ route('laporan.index') }}" class="text-[#8C1B3A] dark:text-[#F08FA6] font-semibold hover:underline">Kembali ke Laporan</a>
        </div>
    </div>
</div>
@endsection
