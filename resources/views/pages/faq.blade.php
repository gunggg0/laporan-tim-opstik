@extends('layouts.app')

@section('title', 'FAQ')
@section('page-title', 'Pertanyaan yang Sering Ditanya (FAQ)')
@section('page-subtitle', 'Panduan simpel soal bikin laporan, mode Private, AI rekomendasi, sampai upload foto')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div class="opstik-card overflow-hidden">
        <div class="px-6 py-5 opstik-maroon-gradient text-white">
            <div class="text-xs font-semibold text-white/80">Pusat Bantuan</div>
            <h2 class="font-display mt-1 text-xl font-bold tracking-tight">Frequently Asked Questions</h2>
            <p class="mt-1 text-xs text-white/80">Biar makin paham sama alur kerja di Portal OpsTIK, cek info penting di bawah ini ya.</p>
        </div>
    </div>

    <div class="space-y-3">
        @php
            $faqs = [
                [
                    'q' => 'Gimana cara bikin laporan baru?',
                    'a' => 'Login dulu pakai akun kamu, terus buka menu Tambah Laporan. Pilih visibilitasnya (Tim Opstik atau Private), isi nama pekerjaan, manfaatin panel Rekomendasi AI atau klik Refresh Ide Lain kalau butuh inspirasi uraian, lengkapi tanggal sama lokasi, lalu upload foto dokumentasinya. Sip, tinggal simpan!',
                ],
                [
                    'q' => 'Bedanya laporan Tim Opstik sama laporan Private apa sih?',
                    'a' => 'Laporan Tim Opstik masuk ke data tim, kehitung di statistik Dashboard, dan nongol di Kalender bareng. Nah, kalau laporan Private itu beneran cuma buat kamu: cuma bisa dilihat, diedit, dicetak, dan diekspor sama akun kamu sendiri (Administrator, Pimpinan, atau Member lain nggak bisa lihat). Plus, di mode Private kolom Jenis RHK dan foto evidence opsional kok, nggak wajib diisi.',
                ],
                [
                    'q' => 'Cara kerja Rekomendasi Deskripsi Pekerjaan (AI) itu gimana?',
                    'a' => 'Pas kamu ketik minimal 4 huruf di kolom Nama Pekerjaan (atau klik tombol "Buat Rekomendasi AI"), sistem bakal manggil AI lokal buat bikinin 4 opsi uraian kerja siap pakai. Kalau kurang sreg, tinggal klik "Refresh Ide Lain" biar dapet variasi deskripsi baru.',
                ],
                [
                    'q' => 'Upload foto kegiatan ada batas ukuran filenya nggak?',
                    'a' => 'Nggak ada batas ukuran file dari sisi aplikasi, lho! Kamu bebas upload banyak foto resolusi penuh sekaligus (JPG, PNG, WEBP, AVIF, HEIC, GIF, BMP, TIFF, SVG) lewat drag-and-drop atau pilih file biasa.',
                ],
                [
                    'q' => 'Gimana cara cetak atau download laporan ke Microsoft Word?',
                    'a' => 'Klik tombol Preview buat lihat tampilan cetak/PDF, atau centang laporan yang dimau lalu klik "Download Word Terpilih". Bisa juga pakai "Download Word (Sesuai Filter)" buat langsung unduh file .docx sesuai format standar OpsTIK.',
                ],
                [
                    'q' => 'Halaman Kalender & Agenda gunanya buat apa?',
                    'a' => 'Di halaman Kalender kamu bisa cek jadwal Agenda dan catatan Laporan jadi satu dalam tampilan bulan, minggu, atau hari. Klik tanggalnya buat lihat detail hari itu, cek statistik bulanan, atau atur agenda bareng (khusus Administrator, Pimpinan, dan Member).',
                ],
            ];
        @endphp

        @foreach ($faqs as $faq)
            <details class="opstik-card group overflow-hidden" {{ $loop->first ? 'open' : '' }}>
                <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-4 font-bold text-sm text-[#14101A] dark:text-[#F1F3FA] hover:bg-[#F6F4F8] dark:hover:bg-[#252D4B]/70 transition-colors">
                    <span>{{ $faq['q'] }}</span>
                    <span class="text-base font-bold text-[#8C1B3A] dark:text-[#F08FA6] group-open:rotate-45 transition-transform">+</span>
                </summary>
                <div class="px-5 pb-4 pt-3 text-sm text-[#5C546A] dark:text-[#B0B8D4] leading-relaxed border-t border-[#E6E0EB] dark:border-[#2F385C] bg-[#F6F4F8]/50 dark:bg-[#171C31]/70">
                    {{ $faq['a'] }}
                </div>
            </details>
        @endforeach
    </div>
</div>
@endsection
