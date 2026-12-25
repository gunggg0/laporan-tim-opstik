@extends('layouts.app')

@section('title', 'Syarat & Ketentuan')
@section('page-title', 'Syarat & Ketentuan Penggunaan')
@section('page-subtitle', 'Aturan main dan tata kelola biar pemakaian Portal OpsTIK tetap aman dan nyaman')

@section('content')
<div class="max-w-4xl mx-auto opstik-card overflow-hidden">
    <div class="px-6 py-5 opstik-maroon-gradient text-white">
        <div class="text-xs font-semibold text-white/80">Aturan Kebijakan</div>
        <h2 class="font-display mt-1 text-xl font-bold tracking-tight">Syarat &amp; Ketentuan Penggunaan</h2>
        <p class="mt-1 text-xs text-white/80">Berlaku buat semua pengguna terdaftar di lingkungan kerja OpsTIK.</p>
    </div>

    <div class="p-6 space-y-6 text-sm text-[#1E1928] dark:text-[#F1F3FA] leading-relaxed">
        <p>
            Halaman ini ngebahas syarat dan ketentuan pakai sistem <strong>Portal OpsTIK</strong>. Dengan login dan pakai aplikasi ini, kamu udah dianggap baca, paham, dan setuju sama semua poin di bawah ini ya.
        </p>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">1. Definisi</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#B0B8D4]">
                <li><strong>Portal OpsTIK</strong> adalah aplikasi web buat ngelola laporan kerja Tim Opstik, catatan Private, agenda Kalender, analitik RHK, dan ekspor dokumen resmi ke Word.</li>
                <li><strong>Pengguna</strong> adalah personel OpsTIK (Administrator, Member) maupun Pimpinan yang punya akun aktif.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">2. Akses dan Pemakaian</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#B0B8D4]">
                <li>Kamu wajib punya akun terdaftar buat bisa masuk dan akses fitur sistem.</li>
                <li>Username dan password itu sifatnya pribadi banget, jangan dibagikan ke orang lain ya.</li>
                <li>Sistem ini cuma boleh dipakai buat keperluan kerja dan operasional resmi.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">3. Hak dan Tanggung Jawab Pengguna</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#B0B8D4]">
                <li>Isi data laporan maupun agenda dengan info yang bener, akurat, dan update.</li>
                <li>Nggak boleh pakai sistem buat hal yang melanggar hukum atau merusak keutuhan data.</li>
                <li>Setiap aktivitas yang tercatat di akun masing-masing jadi tanggung jawab penuh pemilik akunnya.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">4. Pengelolaan Data &amp; Privasi Laporan</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#B0B8D4]">
                <li>Laporan berstatus <strong>Tim Opstik</strong> masuk ke basis data tim bersama dan bisa dicek sesuai hak akses peran masing-masing.</li>
                <li>Laporan berstatus <strong>Private</strong> terisolasi penuh dan cuma bisa dilihat, diedit, atau diekspor sama pembuatnya aja.</li>
                <li>Pengelola berhak ngelakuin maintenance dan pengamanan data sesuai kebijakan internal.</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h3 class="font-display text-sm font-bold text-[#8C1B3A] dark:text-[#F08FA6]">5. Perubahan Aturan &amp; Batas Tanggung Jawab</h3>
            <ul class="list-disc list-inside space-y-1 text-[#5C546A] dark:text-[#B0B8D4]">
                <li>Pengelola bisa memperbarui syarat dan ketentuan ini sewaktu-waktu sesuai kebutuhan operasional.</li>
                <li>Pengelola nggak bertanggung jawab kalau ada penyalahgunaan akun gara-gara pengguna lalai jaga kerahasiaan password sendiri.</li>
            </ul>
        </section>

        <div class="pt-4 border-t border-[#E6E0EB] dark:border-[#2F385C] flex flex-wrap items-center justify-between gap-2 text-xs text-[#5C546A] dark:text-[#B0B8D4]">
            <span>&copy; 2025 Team OpsTIK - PUSDATIN. Semua Hak Dilindungi.</span>
            <a href="{{ route('laporan.index') }}" class="text-[#8C1B3A] dark:text-[#F08FA6] font-semibold hover:underline">Balik ke Laporan</a>
        </div>
    </div>
</div>
@endsection
