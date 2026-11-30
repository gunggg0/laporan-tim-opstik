@extends('layouts.app')

@section('title', 'FAQ')
@section('page-title', 'Pertanyaan yang Sering Diajukan (FAQ)')
@section('page-subtitle', 'Panduan cepat fitur pelaporan, mode Private, AI rekomendasi, dan upload gambar')

@section('content')
<div class="max-w-4xl mx-auto space-y-4">
    <div class="opstik-card px-6 py-5 opstik-maroon-gradient text-white">
        <div class="text-xs font-semibold text-white/80">Pusat Bantuan</div>
        <h2 class="font-display mt-1 text-xl font-bold tracking-tight">Frequently Asked Questions</h2>
        <p class="mt-1 text-xs text-white/80">Informasi penting mengenai alur kerja di Laporan OpsTIK.</p>
    </div>

    <div class="space-y-3">
        @php
            $faqs = [
                [
                    'q' => 'Bagaimana cara membuat laporan baru?',
                    'a' => 'Masuk ke sistem menggunakan akun Anda, lalu buka menu Tambah Laporan. Pilih visibilitas (Tim Opstik atau Private), isi nama pekerjaan, manfaatkan panel Rekomendasi AI atau Refresh Ide Lain jika diperlukan, lengkapi tanggal dan lokasi, lalu unggah foto dokumentasi.',
                ],
                [
                    'q' => 'Apa perbedaan laporan Tim Opstik dan laporan Private?',
                    'a' => 'Laporan Tim Opstik masuk ke database tim, dihitung pada statistik Dashboard, dan tampil di Kalender bersama. Laporan Private terisolasi penuh: hanya dapat dilihat, diedit, dicetak, dan diekspor oleh akun pembuatnya sendiri (tidak terlihat oleh admin, pimpinan, maupun anggota lain). Selain itu, pada mode Private kolom Jenis RHK dan Foto Evidence bersifat opsional.',
                ],
                [
                    'q' => 'Bagaimana cara kerja Rekomendasi Deskripsi Pekerjaan (AI)?',
                    'a' => 'Saat Anda mengetik minimal 4 karakter pada kolom Nama Pekerjaan (atau menekan tombol "Buat Rekomendasi AI"), sistem memanggil mesin AI lokal untuk menghasilkan 4 pilihan uraian pekerjaan siap pakai. Gunakan tombol "Refresh Ide Lain" untuk mendapatkan variasi deskripsi baru.',
                ],
                [
                    'q' => 'Apakah ada batasan ukuran file saat mengunggah foto kegiatan?',
                    'a' => 'Tidak ada batas ukuran file pada sisi aplikasi. Anda dapat mengunggah banyak foto resolusi penuh sekaligus (JPG, PNG, WEBP, GIF, BMP) melalui drag-and-drop maupun pemilih file.',
                ],
                [
                    'q' => 'Bagaimana cara mencetak atau mengunduh laporan ke Microsoft Word?',
                    'a' => 'Gunakan tombol Preview untuk melihat tampilan cetak/PDF, atau klik "Download Word Terpilih" setelah mencentang baris laporan maupun "Download Word (Sesuai Filter)" untuk mengunduh berkas .docx berformat standar OpsTIK.',
                ],
                [
                    'q' => 'Apa fungsi halaman Kalender & Agenda?',
                    'a' => 'Halaman Kalender menampilkan jadwal Agenda dan catatan Laporan secara terintegrasi dalam tampilan bulan, minggu, dan hari. Klik tanggal untuk melihat rincian item pada hari tersebut, meninjau statistik bulanan, atau membuat/mengelola agenda (untuk Admin & Pimpinan).',
                ],
            ];
        @endphp

        @foreach ($faqs as $faq)
            <details class="opstik-card group overflow-hidden" {{ $loop->first ? 'open' : '' }}>
                <summary class="px-5 py-4 cursor-pointer list-none flex items-center justify-between gap-4 font-bold text-sm text-[#14101A] dark:text-[#F3EFF7] hover:bg-[#F6F4F8] dark:hover:bg-[#191525] transition-colors">
                    <span>{{ $faq['q'] }}</span>
                    <span class="text-base font-bold text-[#8C1B3A] dark:text-[#F08FA6] group-open:rotate-45 transition-transform">+</span>
                </summary>
                <div class="px-5 pb-4 pt-3 text-sm text-[#5C546A] dark:text-[#A69FB5] leading-relaxed border-t border-[#E6E0EB] dark:border-[#272136] bg-[#F6F4F8]/50 dark:bg-[#191525]/60">
                    {{ $faq['a'] }}
                </div>
            </details>
        @endforeach
    </div>
</div>
@endsection
