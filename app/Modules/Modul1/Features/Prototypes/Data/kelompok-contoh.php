<?php

declare(strict_types=1);

/*
 * Data contoh kelompok S1IF untuk halaman prototipe Koordinator Modul 2 (Figma K11, K12, K13, K14, K32–K42).
 * Hanya untuk tampilan; bukan dari database.
 *
 * kode => [judul, anggota (NIM => nama), pembimbing 1, status Seminar Proposal, bimbingan valid, penanda|null]
 * penanda = [jenis (warning|danger), teks]
 */
return [
    'TAIF-1' => ['Sistem Rekomendasi Topik Tugas Akhir Berbasis Kemiripan Semantik pada Repositori FITE', ['11322001' => 'Nadia Siregar', '11322015' => 'Yosua Hutapea', '11322027' => 'Grace Simanjuntak'], 'Dr. Rosni Panjaitan, M.T.', 'Siap diajukan', 8, null],
    'TAIF-2' => ['Analisis Sentimen Ulasan Wisata Danau Toba Menggunakan IndoBERT', ['113221000' => 'Joel Sihombing', '113221001' => 'Rina Pasaribu', '113221002' => 'Samuel Lubis'], 'Dr. Tiur Gultom, M.Sc.', 'Menunggu Pembimbing', 9, null],
    'TAIF-3' => ['Chatbot Layanan Akademik Berbasis Retrieval-Augmented Generation', ['11322030' => 'Daniel Sitorus'], null, 'Belum siap maju', 0, ['warning', 'Belum memiliki pembimbing · bimbingan 0/8']],
    'TAIF-4' => ['Deteksi Hama Daun Kopi Menggunakan CNN Ringan pada Perangkat Seluler', ['11322033' => 'Rudi Manurung', '11322034' => 'Sarah Tambunan'], 'Samuel Pardede, S.T., M.Kom.', 'Revisi', 11, ['danger', 'Revisi lewat tenggat 2 hari · eskalasi ke Koordinator']],
    'TAIF-5' => ['Sistem Antrean Layanan Akademik Berbasis Web dengan Notifikasi WhatsApp', ['11322036' => 'Paskah Siahaan', '11322037' => 'Dewi Lumban Gaol'], null, 'Belum siap maju', 0, ['warning', 'Belum memiliki pembimbing · bimbingan 0/8']],
    'TAIF-7' => ['Klasifikasi Berita Hoaks Berbahasa Batak Toba', ['11322040' => 'Andreas Simbolon', '11322041' => 'Maria Hutabarat'], 'Dr. Rosni Panjaitan, M.T.', 'Terjadwal', 10, null],
    'TAIF-8' => ['Prediksi Hasil Panen Padi Berbasis Data Cuaca', ['11322043' => 'Kevin Situmorang', '11322044' => 'Ruth Gultom'], 'Samuel Pardede, S.T., M.Kom.', 'Terjadwal', 9, null],
    'TAIF-9' => ['Deteksi Kemiripan Kode Program Tugas Mahasiswa', ['11322046' => 'Yohana Sinaga'], 'Dr. Tiur Gultom, M.Sc.', 'Menunggu Approval Koordinator', 8, null],
    'TAIF-10' => ['Sistem Informasi Inventaris Laboratorium FITE', ['11322048' => 'Paulus Tambunan', '11322049' => 'Ester Manik'], 'Dr. Tiur Gultom, M.Sc.', 'Menunggu Approval Koordinator', 9, null],
    'TAIF-11' => ['Optimasi Rute Angkutan Kota Balige', ['11322051' => 'Benny Napitupulu'], 'Dr. Arnaldo Sinaga, M.T.', 'Terjadwal', 12, null],
    'TAIF-12' => ['Aplikasi Peminjaman Buku Perpustakaan Berbasis Mobile', ['11322053' => 'Kristin Sihotang'], 'Samuel Pardede, S.T., M.Kom.', 'Siap diajukan', 5, ['warning', 'Kurang bimbingan · 5/8']],
];
