@extends('layouts.app')

@section('title', 'Syarat & Ketentuan')
@section('page-title', 'Syarat & Ketentuan Penggunaan')
@section('page-subtitle', 'Ketentuan operasional dan tata kelola sistem Laporan OpsTIK')

@section('content')
<div class="max-w-4xl mx-auto opstik-card overflow-hidden">
    <div class="px-6 py-5 opstik-maroon-gradient text-white">
        <div class="text-xs font-semibold text-white/80">Dokumen Kebijakan</div>
        <h2 class="font-display mt-1 text-xl font-bold tracking-tight">Syarat &amp; Ketentuan Penggunaan</h2>
        <p class="mt-1 text-xs text-white/80">Berlaku untuk seluruh pengguna terdaftar di lingkungan operasional OpsTIK.</p>
    </div>

    <div class="p-6 space-y-6 text-sm text-[#1E1928] dark:text-[#EAE4F2] leading-relaxed">
        <p>
            Halaman ini menjelaskan syarat dan ketentuan penggunaan sistem <strong>Laporan OpsTIK</strong>. Dengan mengakses dan menggunakan sistem ini, Anda dianggap telah membaca, memahami, dan menyetujui seluruh poin di bawah ini.
        </p>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">1. Definisi</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#A69FB5]">
                <li><strong>Laporan OpsTIK</strong> adalah aplikasi web terpadu untuk mengelola laporan kerja tim, laporan private, agenda kalender, analitik RHK, dan ekspor dokumen resmi.</li>
                <li><strong>Pengguna</strong> adalah personel OpsTIK atau pimpinan yang memiliki kredensial akun aktif.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">2. Akses dan Penggunaan</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#A69FB5]">
                <li>Pengguna wajib memiliki akun terdaftar untuk dapat mengakses sistem.</li>
                <li>Data login bersifat pribadi dan tidak boleh dibagikan kepada pihak lain.</li>
                <li>Penggunaan sistem hanya diperuntukkan bagi kepentingan operasional resmi.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">3. Hak dan Kewajiban Pengguna</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#A69FB5]">
                <li>Memberikan informasi yang benar, akurat, dan terkini saat mengisi formulir laporan maupun agenda.</li>
                <li>Tidak menggunakan sistem untuk tujuan yang melanggar hukum atau merusak integritas data.</li>
                <li>Bertanggung jawab penuh atas setiap aktivitas yang tercatat pada akun masing-masing.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">4. Pengelolaan Data &amp; Privasi Laporan</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#A69FB5]">
                <li>Laporan berstatus <strong>Tim Opstik</strong> masuk ke basis data operasional bersama dan dapat dipantau sesuai peran.</li>
                <li>Laporan berstatus <strong>Private</strong> terisolasi penuh dan hanya dapat dilihat, diubah, maupun diekspor oleh pembuatnya sendiri.</li>
                <li>Pengelola berhak melakukan pemeliharaan dan pengamanan data sesuai kebijakan internal.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">5. Perubahan Ketentuan &amp; Batasan Tanggung Jawab</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#A69FB5]">
                <li>Pengelola berhak memperbarui syarat dan ketentuan ini sewaktu-waktu sesuai kebutuhan operasional.</li>
                <li>Pengelola tidak bertanggung jawab atas penyalahgunaan akun akibat kelalaian pengguna menjaga kerahasiaan kata sandi.</li>
            </ul>
        </section>

        <div class="pt-4 border-t border-[#E6E0EB] dark:border-[#272136] flex flex-wrap items-center justify-between gap-2 text-xs text-[#5C546A] dark:text-[#A69FB5]">
            <span>&copy; 2025 Team OpsTIK - PUSDATIN. Semua Hak Dilindungi.</span>
            <a href="{{ route('laporan.index') }}" class="text-[#8C1B3A] dark:text-[#F08FA6] font-semibold hover:underline">Kembali ke Laporan</a>
        </div>
    </div>
</div>
@endsection
