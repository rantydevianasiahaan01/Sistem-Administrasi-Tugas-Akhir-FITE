# Project Overview — SITA FITE Modul 2

> **Sistem Administrasi Tugas Akhir FITE (Paperless)**
> **Modul 2: Asesmen, Penilaian, dan Kelulusan**
> Tim B · Kelompok 5 · Analisis dan Perancangan Perangkat Lunak (APPL) 2026
> Program Studi Informatika · Fakultas Informatika dan Teknik Elektro · Institut Teknologi Del

| Atribut | Keterangan |
|---|---|
| Versi dokumen | 1.0 — 1 Desember 2026 |
| Acuan utama | SRS Modul 2 Kelompok 5 (rev5), Product Backlog Tim B (final), Kandidat Modul dan Usulan Pembagian, Analisis M06–M11 |
| Status proyek | Validasi dan verifikasi prototipe interaktif Modul 2; perapian artefak yang belum konsisten |
| Metodologi | Scrum (7 sprint + presentasi); backlog dan pekerjaan sprint dilacak di Coda |
| Prioritisasi | MoSCoW (Must / Should) |

---

## Daftar Isi

1. [Ringkasan Eksekutif](#1-ringkasan-eksekutif)
2. [Tim Proyek dan Peran](#2-tim-proyek-dan-peran)
3. [Latar Belakang dan Tujuan](#3-latar-belakang-dan-tujuan)
4. [Ruang Lingkup](#4-ruang-lingkup)
5. [Aktor Sistem](#5-aktor-sistem)
6. [Arsitektur Sub-Modul dan Alur Utama](#6-arsitektur-sub-modul-dan-alur-utama)
7. [Daftar Fitur per Sub-Modul](#7-daftar-fitur-per-sub-modul)
8. [Aturan Bisnis](#8-aturan-bisnis)
9. [Model Data](#9-model-data)
10. [Integrasi dengan Modul 1](#10-integrasi-dengan-modul-1)
11. [Teknologi dan Lingkungan](#11-teknologi-dan-lingkungan)
12. [Kebutuhan Non-Fungsional](#12-kebutuhan-non-fungsional)
13. [Rencana Sprint dan Story Point](#13-rencana-sprint-dan-story-point)
14. [Perbedaan Antarprodi (Dikonfigurasi)](#14-perbedaan-antarprodi-dikonfigurasi)
15. [Temuan Analisis (T1–T8)](#15-temuan-analisis-t1t8)
16. [Risiko dan Mitigasi](#16-risiko-dan-mitigasi)
17. [Definition of Ready dan Definition of Done](#17-definition-of-ready-dan-definition-of-done)
18. [Daftar Artefak Proyek](#18-daftar-artefak-proyek)
19. [Hasil Analisis Konsistensi Artefak](#19-hasil-analisis-konsistensi-artefak)
20. [Isu Terbuka dan Tindak Lanjut](#20-isu-terbuka-dan-tindak-lanjut)
21. [Glosarium Singkat](#21-glosarium-singkat)

---

## 1. Ringkasan Eksekutif

Modul 2 mendigitalkan seluruh proses Tugas Akhir **setelah** mahasiswa menyelesaikan bimbingan dan dokumen kerja di Modul 1: mulai dari **pengajuan seminar/sidang** hingga **penerbitan Surat Keterangan Lulus (SKL)**. Formulir kertas seperti Formulir Siap Maju, Lembar Kelayakan, dan Formulir Revisi/Perbaikan diganti dengan alur digital yang dapat dilacak, dokumen PDF bernomor otomatis, dan tanda tangan digital yang dapat diverifikasi lewat QR.

| Metrik | Nilai |
|---|---|
| Sub-modul | 7 (M06–M12) |
| Fitur / Use case / Item backlog | 50 / 50 (UC-01–UC-50) / 50 (PB-B01–PB-B50) |
| Prioritas | 39 Must · 11 Should |
| Total story point | 194 (155 Must + 39 Should) |
| Kegiatan asesmen yang ditangani | 4 — Seminar Proposal, Seminar/Sidang TA-I, Seminar Hasil/Pra-Sidang, Sidang TA-II |
| Program studi yang dilayani | 3 — S1 Informatika, S1 Sistem Informasi, S1 Teknik Elektro |
| Aturan bisnis | 15 (BR-01–BR-15) |
| Kebutuhan non-fungsional | 13 (SRS-NFR-01–SRS-NFR-13) |
| Fitur yang **tidak boleh dipotong** | F00.9 (tanda tangan digital) dan F08.8 (kunci nilai dengan hash) |

Prinsip desain utama:

- **Satu alur untuk empat asesmen** — perbedaan nama, minggu, dan jendela waktu dibaca dari konfigurasi (BR-01).
- **Universal untuk tiga prodi** — bobot, rubrik, skala nilai, label hasil, rantai approval, dan checklist artefak adalah konfigurasi di Modul 1, bukan kode terpisah (BR-08, SRS-NFR-08).
- **Paperless** — semua dokumen resmi dibuat sistem dalam PDF (SRS-NFR-07).
- **Keamanan dan integritas sebagai prioritas** — tanda tangan digital SHA-256 + QR, nilai terkunci dengan hash, audit trail di setiap perubahan status.

---

## 2. Tim Proyek dan Peran

Sistem Administrasi TA FITE dikerjakan oleh dua tim: **Tim A** untuk Modul 1 dan **Tim B** untuk Modul 2.

### 2.1 Tim B — Modul 2: Asesmen, Penilaian, dan Kelulusan

| No | Nama | NIM | Role | Tanggung jawab utama di Modul 2 |
|---|---|---|---|---|
| 1 | Immanuel Parasian Lumbantobing | 11S24035 | **Project Manager (PM)** | Memimpin perencanaan sprint, pembagian modul, dan pemantauan velocity; penyusun dokumen *Kandidat Modul dan Usulan Pembagian*; **PIC analisis M06** (Pengajuan dan Approval). |
| 2 | Wahyu Nainggolan | 11S24032 | **System Analyst (SA)** | Analisis kebutuhan, user story, use case, dan SRS (peran utama Sprint 2); penyusun bersama *Kandidat Modul*; **PIC analisis M08 dan F00.9** (Pelaksanaan Sidang, Penilaian, Keamanan Dokumen). |
| 3 | Amanda Sitorus | 11S24048 | **UI/UX Designer** | Desain seluruh halaman Modul 2 (peran utama Sprint 3), konsistensi visual dengan Modul 1, mockup dan prototipe. |
| 4 | Manuel Santana Sirait | 11S24016 | **Developer** | Implementasi front end (Blade/Livewire), back end, dan API Modul 2 (Sprint 4–6). |
| 5 | Jose Simon Haris Purba | 11S24012 | **Developer** | Implementasi front end (Blade/Livewire), back end, dan API Modul 2 (Sprint 4–6). |
| 6 | Anggi Silalahi | 11S24025 | **Software Quality Assurance (SQA)** | Test plan, skenario uji tiap fitur Must, uji fungsional, uji integrasi dengan Modul 1, dan verifikasi fitur keamanan (peran utama Sprint 7). |

**Pemetaan role ke sprint (dari rencana pemenuhan SRS 4.2.1):**

| Sprint | Peran utama | Fokus |
|---|---|---|
| Sprint 1 | PM + SA | Perumusan modul dan pembagian kerja |
| Sprint 2 | SA (Analyst) | User story, use case diagram, use case scenario M06–M12 dan F00.9 |
| Sprint 3 | UI/UX Designer | Desain semua halaman Modul 2; kontrak integrasi dengan Tim A |
| Sprint 4 | Designer + Developer | 13 item, 55 SP |
| Sprint 5 | Developer | 11 item, 47 SP |
| Sprint 6 | Developer | 15 item, 53 SP |
| Sprint 7 | SQA (Tester) | Uji Modul 2 dan uji integrasi; tampilkan tanda tangan digital, QR, dan hash nilai |
| Presentasi | Seluruh tim | Demo satu siklus TA penuh |

**PIC analisis per sub-modul (Sprint 2):**

| Sub-modul | PIC |
|---|---|
| M06 Pengajuan dan Approval | Immanuel |
| M07 Penjadwalan dan Penetapan Penguji | *belum tercantum* |
| M08 + F00.9 Pelaksanaan Sidang dan Keamanan | Wahyu |
| M09–M10 Revisi dan Nilai Akhir | *belum tercantum* |
| M11 Artefak Akhir dan Kelulusan | *belum tercantum* |
| M12 Dashboard, Monitoring, Laporan | *belum ada dokumen analisis* |

### 2.2 Tim A — Modul 1: Platform, Konfigurasi, Pendaftaran, Bimbingan

| No | Nama | NIM | Role |
|---|---|---|---|
| — | *Belum tercantum di dokumen proyek* | — | — |

> ⚠️ **Perlu dilengkapi.** Tidak ada satu pun artefak proyek yang memuat nama, NIM, atau role anggota Tim A. Selain itu, ada dua versi tentang siapa pemilik Modul 1: SRS menyebut "Tim A, Kelompok 5", sedangkan catatan koordinasi tim menyebut Modul 1 dibangun **Kelompok 4**. Konfirmasi dan isi tabel ini sebelum dokumen dibagikan.

Cakupan Tim A (Modul 1, M00–M05): platform, konfigurasi, pendaftaran, topik dan pembimbing, bimbingan dan laporan mingguan, serta dokumen kerja. Tim A menjadi **penyedia** layanan yang dipakai Modul 2 (lihat bagian 10).

### 2.3 Pemangku Kepentingan Lain

| Pihak | Peran |
|---|---|
| Product Owner / Dosen pengampu APPL | Meninjau dan menyetujui dokumen, menerima demo tiap sprint |
| Dosen PABWE | Menyetujui susunan teknis (satu repositori Laravel, satu basis data) |
| Klien (FITE: Koordinator TA, BAAF, Kaprodi) | Sumber kebutuhan dan pedoman TA tiap prodi |

---

## 3. Latar Belakang dan Tujuan

**Masalah.** Administrasi TA di FITE bergantung pada banyak formulir kertas. Proses pengajuan, penjadwalan, penilaian, hingga penerbitan surat kelulusan melibatkan banyak pihak dan sulit dipantau secara terpadu.

**Tujuan Modul 2:**

1. Mengganti formulir kertas dengan alur digital yang hanya meloloskan pengajuan yang layak.
2. Menyusun jadwal dan dewan penguji tanpa bentrok, lalu menerbitkan SK Penguji otomatis.
3. Menilai secara objektif berbasis rubrik dengan perhitungan otomatis yang dapat ditelusuri.
4. Menjamin keabsahan dokumen (tanda tangan digital) dan integritas nilai (hash + audit trail).
5. Memastikan revisi tuntas dan tepat waktu melalui daftar revisi otomatis, pengingat, dan eskalasi.
6. Menerbitkan surat kelulusan hanya bila semua syarat terpenuhi.
7. Memberi setiap peran dashboard yang menunjukkan "langkah berikutnya".

---

## 4. Ruang Lingkup

### 4.1 Dalam Lingkup

| Kode | Sub-modul |
|---|---|
| M06 | Pengajuan dan Approval Seminar/Sidang |
| M07 | Penjadwalan dan Penetapan Penguji |
| M08 | Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen (termasuk F00.9 lintas modul) |
| M09 | Revisi Pasca Sidang |
| M10 | Nilai Akhir |
| M11 | Artefak Akhir dan Kelulusan |
| M12 | Dashboard, Monitoring, dan Laporan |

### 4.2 Di Luar Lingkup Tim B

- Modul 1 (M00–M05), diakses lewat kontrak integrasi.
- Fitur khusus S1SI yang ditunda: F01.8 (Penelitian Independen/PLK), F01.9 (penamaan file TASI-YYYY-XXX), F05.6 (cek AI maks. 20%).
- Fitur Should — dikerjakan hanya bila seluruh Must selesai.
- Nilai antarprodi (TOEFL, batas anggota kelompok, kuota pembimbing, kode B100–B500, jumlah artefak) cukup diisi sebagai konfigurasi.

---

## 5. Aktor Sistem

Sistem memiliki **5 aktor manusia** ditambah **Sistem** untuk fungsi otomatis. Tidak ada aktor admin sistem; akun dan peran dikelola BAAF di Modul 1.

| Aktor | Kode | Peran ringkas | Jumlah UC terlibat* |
|---|---|---|---|
| Mahasiswa | MHS | Mengajukan, mengunggah revisi dan artefak, melihat nilai | 7 (+2 UC "semua") |
| Dosen Pembimbing | PBB | Menyetujui kelayakan, menilai pembimbingan, menyetujui revisi dan artefak | 9 |
| Dosen Penguji | PGJ | Membuka berkas, mengisi masukan dan nilai, menetapkan keputusan (ketua) | 9 |
| Koordinator TA | KOOR | Approval, menetapkan penguji, kunci dan finalisasi nilai, rekap | 15 |
| BAAF | BAAF | Verifikasi berkas dan artefak, jadwal, daftar hadir, penerbitan surat | 14 |
| Sistem | — | Gate kelayakan, deteksi bentrok, hitung nilai, daftar revisi, tenggat, rekap, konversi | 8 |

\* Dihitung dari kolom aktor tabel use case SRS 2.1.1; satu UC dapat melibatkan lebih dari satu aktor.

**Keputusan desain aktor (perubahan kebutuhan November 2026):**

- Dosen Pembimbing dan Dosen Penguji digambarkan sebagai **aktor terpisah** (tanpa generalisasi aktor), sesuai materi perkuliahan.
- **Satu akun dosen** dapat menjadi pembimbing sekaligus penguji (tanpa login terpisah atau pergantian peran). Sistem tetap menolak dosen menjadi penguji pada kelompok yang ia bimbing (BR-06).
- Akun **Koordinator TA bersifat khusus per prodi** (Informatika, Sistem Informasi, Teknik Elektro), tidak terikat ke satu dosen karena koordinator berganti tiap tahun.
- **Kaprodi dan GBK berada di luar sistem**; koordinasi dengan Koordinator dilakukan manual. *(Catatan: SRS rev masih memuat Kaprodi sebagai aktor opsional — lihat bagian 19.)*

---

## 6. Arsitektur Sub-Modul dan Alur Utama

Pembagian sub-modul mengikuti **tahapan proses**, sehingga setiap sub-modul adalah satu langkah dalam alur berurutan. M12 melintasi seluruh alur.

```mermaid
flowchart LR
    M1[Modul 1<br/>Bimbingan & Dokumen Kerja] --> M06
    M06[M06<br/>Pengajuan & Approval] --> M07[M07<br/>Penjadwalan & Penguji]
    M07 --> M08[M08<br/>Pelaksanaan Sidang & Penilaian]
    M08 --> M09[M09<br/>Revisi Pasca Sidang]
    M09 --> M10[M10<br/>Nilai Akhir]
    M10 --> M11[M11<br/>Artefak & Kelulusan]
    M11 --> Y((Siap<br/>Yudisium))
    M12[M12 Dashboard, Monitoring, Laporan] -.memantau.-> M06 & M07 & M08 & M09 & M10 & M11
    M08 -. status hasil per tahap .-> M1
```

### 6.1 Rantai approval pengajuan (M06)

```
Draf → Terkirim → Lolos gate → Disetujui Pembimbing → Terverifikasi BAAF → Disetujui Koordinator
                     │                 │                      │                     │
                     └── ditolak ──────┴──── ditolak + catatan┴─────────────────────┘
                                              ↓
                                Mahasiswa memperbaiki & mengajukan ulang (siklus baru, riwayat tersimpan)
```

Status direkomendasikan dimodelkan sebagai **PHP Enum (state machine)** dengan riwayat di `LangkahApproval`.

### 6.2 Ringkasan alur per sub-modul

| Sub-modul | Alur inti | Pelaku |
|---|---|---|
| M06 | Mahasiswa mengajukan → gate otomatis → pembimbing → BAAF → Koordinator; penolakan kembali ke mahasiswa | MHS, Sistem, PBB, BAAF, KOOR |
| M07 | Koordinator menetapkan penguji → BAAF menyusun jadwal (ulang bila bentrok) → publikasi + undangan → SK Penguji ditandatangani | KOOR, BAAF, Sistem |
| M08 | Daftar hadir → masukan & penilaian (paralel penguji–pembimbing) → hitung nilai → keputusan ketua → berita acara ditandatangani → nilai dikunci | PGJ, PBB, BAAF, KOOR, Sistem |
| M09 | Daftar revisi dari lembar masukan → unggah revisi + tanggapan per poin → approval paralel → selesai bila semua setuju | Sistem, MHS, PGJ, PBB |
| M10 | Input nilai administrasi → rekap & konversi → finalisasi & publikasi → ekspor Excel | KOOR, Sistem, BAAF |
| M11 | Unggah artefak → persetujuan pembimbing → verifikasi BAAF per item → Surat Tanda Selesai Sidang + SKL → siap yudisium | MHS, PBB, BAAF, Sistem |
| M12 | Dashboard per peran, ekspor rekap, peringatan dini, statistik, kalender | Semua |

### 6.3 Relasi use case penting

| Relasi | Keterangan |
|---|---|
| UC-01 «include» UC-02 | Pengajuan selalu melewati gate |
| UC-06 «extend» UC-03, UC-04, UC-05 | Penolakan memperluas setiap langkah approval |
| UC-09, UC-14 «include» UC-10 | Penyusunan dan penjadwalan ulang selalu cek bentrok |
| UC-12, UC-22 «include» UC-16 | SK Penguji dan berita acara wajib ditandatangani digital |
| UC-20 «include» UC-21, UC-24 | Penilaian memicu hitung nilai dan kunci nilai |
| UC-19 «include» UC-26 | Lembar masukan menjadi item revisi |

---

## 7. Daftar Fitur per Sub-Modul

Legenda sprint: **S4/S5/S6** = target sprint; **—** = Should, dikerjakan bila waktu cukup. ⛔ = tidak boleh dipotong. ✂️ = kandidat diturunkan ke Should bila velocity Sprint 4 kurang.

### M06 — Pengajuan dan Approval Seminar/Sidang (7 Must · 27 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B01 | F06.1 | 01 | Pengajuan seminar/sidang sesuai tahap aktif | MHS | Must | 5 | S4 |
| B02 | F06.2 | 02 | Gate otomatis kelayakan (dokumen, similarity, bimbingan, timeline) | Sistem | Must | 5 | S4 |
| B03 | F06.3 | 03 | Persetujuan Layak/Siap Maju oleh pembimbing | PBB | Must | 3 | S4 |
| B04 | F06.4 | 04 | Verifikasi kelengkapan berkas oleh BAAF | BAAF | Must | 3 | S4 |
| B05 | F06.5 | 05 | Approval Koordinator sesuai rantai konfigurasi | KOOR | Must | 5 | S4 |
| B06 | F06.6 | 06 | Penolakan dengan catatan dan pengajuan ulang | PBB, BAAF, KOOR | Must | 3 | S4 |
| B07 | F06.7 | 07 | Pelacakan status pengajuan | MHS, penyetuju | Must | 3 | S4 |

### M07 — Penjadwalan dan Penetapan Penguji (5 Must · 3 Should · 34 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B08 | F07.1 | 08 | Penetapan dewan penguji oleh Koordinator | KOOR | Must | 5 | S5 |
| B09 | F07.2 | 09 | Penyusunan jadwal seminar/sidang | BAAF | Must | 5 | S4 |
| B10 | F07.3 | 10 | Deteksi bentrok jadwal ✂️ | Sistem | Must | 5 | S4 |
| B11 | F07.4 | 11 | Publikasi jadwal dan undangan otomatis | BAAF | Must | 3 | S4 |
| B12 | F07.5 | 12 | Generate SK Penguji | KOOR, BAAF | Must | 5 | S6 |
| B13 | F07.6 | 13 | Input ketersediaan dosen dan saran jadwal | PBB, PGJ | Should | 5 | — |
| B14 | F07.7 | 14 | Penjadwalan ulang dengan alasan dan riwayat | BAAF | Should | 3 | — |
| B15 | F07.8 | 15 | Rekap beban menguji per dosen | KOOR | Should | 3 | — |

### M08 — Pelaksanaan Sidang, Penilaian, dan Keamanan Dokumen (9 Must · 1 Should · 42 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B16 | F00.9 | 16 | Tanda tangan digital dokumen resmi ⛔ | PBB, PGJ, KOOR | Must | 8 | S5 |
| B17 | F08.1 | 17 | Akses berkas sidang untuk penguji | PGJ | Must | 2 | S5 |
| B18 | F08.2 | 18 | Daftar hadir digital | BAAF, PGJ | Must | 3 | S5 |
| B19 | F08.3 | 19 | Lembar masukan per penguji per mahasiswa | PGJ | Must | 3 | S5 |
| B20 | F08.4 | 20 | Form penilaian berbasis rubrik | PGJ, PBB | Must | 5 | S5 |
| B21 | F08.5 | 21 | Hitung nilai otomatis | Sistem | Must | 5 | S5 |
| B22 | F08.6 | 22 | Berita acara dan keputusan hasil | PGJ | Must | 5 | S5 |
| B23 | F08.7 | 23 | Penilaian proses pembimbingan | PBB | Must | 3 | S5 |
| B24 | F08.8 | 24 | Kunci nilai dengan hash integritas ⛔ | KOOR | Must | 5 | S6 |
| B25 | F08.9 | 25 | Dukungan sidang daring | BAAF | Should | 3 | — |

### M09 — Revisi Pasca Sidang (4 Must · 1 Should · 21 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B26 | F09.1 | 26 | Daftar revisi wajib otomatis | Sistem | Must | 5 | S5 |
| B27 | F09.2 | 27 | Unggah revisi dengan tanggapan per poin | MHS | Must | 3 | S5 |
| B28 | F09.3 | 28 | Approval revisi penguji dan pembimbing | PGJ, PBB | Must | 5 | S6 |
| B29 | F09.4 | 29 | Tenggat revisi, pengingat, eskalasi ✂️ | Sistem | Must | 5 | S6 |
| B30 | F09.5 | 30 | Perpanjangan tenggat revisi | MHS, KOOR | Should | 3 | — |

### M10 — Nilai Akhir (5 Must · 1 Should · 19 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B31 | F10.1 | 31 | Input nilai administrasi | KOOR | Must | 3 | S6 |
| B32 | F10.2 | 32 | Rekap nilai akhir TA-I dan TA-II | Sistem | Must | 5 | S6 |
| B33 | F10.3 | 33 | Konversi nilai angka ke huruf | Sistem | Must | 2 | S6 |
| B34 | F10.4 | 34 | Finalisasi dan publikasi nilai | KOOR | Must | 3 | S6 |
| B35 | F10.5 | 35 | Ekspor nilai ke Excel | KOOR, BAAF | Must | 3 | S6 |
| B36 | F10.6 | 36 | Pengajuan sanggahan nilai | MHS, KOOR | Should | 3 | — |

### M11 — Artefak Akhir dan Kelulusan (5 Must · 2 Should · 20 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B37 | F11.1 | 37 | Checklist artefak akhir | MHS | Must | 3 | S6 |
| B38 | F11.2 | 38 | Persetujuan artefak oleh pembimbing | PBB | Must | 2 | S6 |
| B39 | F11.3 | 39 | Verifikasi dan penerimaan artefak oleh BAAF | BAAF | Must | 3 | S6 |
| B40 | F11.4 | 40 | Surat Tanda Telah Menyelesaikan Sidang | BAAF | Must | 3 | S6 |
| B41 | F11.5 | 41 | Surat Keterangan Lulus TA | BAAF | Must | 3 | S6 |
| B42 | F11.6 | 42 | Arsip digital dan penyerahan ke Perpustakaan/BAA | BAAF | Should | 3 | — |
| B43 | F11.7 | 43 | Repositori judul dan abstrak TA | Semua | Should | 3 | — |

### M12 — Dashboard, Monitoring, dan Laporan (4 Must · 3 Should · 31 SP)

| PB | Fitur | UC | Kebutuhan | Aktor | Prio | SP | Sprint |
|---|---|---|---|---|---|---|---|
| B44 | F12.1 | 44 | Dashboard mahasiswa | MHS | Must | 5 | S4 |
| B45 | F12.2 | 45 | Dashboard dosen | PBB, PGJ | Must | 5 | S4 |
| B46 | F12.3 | 46 | Dashboard Koordinator | KOOR | Must | 5 | S4 |
| B47 | F12.4 | 47 | Ekspor Excel rekap TA, SK, nilai ✂️ | KOOR, BAAF | Must | 3 | S6 |
| B48 | F12.5 | 48 | Peringatan dini kelompok tertinggal | Sistem | Should | 3 | — |
| B49 | F12.6 | 49 | Statistik lintas prodi dan periode | KOOR | Should | 5 | — |
| B50 | F12.7 | 50 | Kalender TA terpadu | Semua | Should | 5 | — |

### 7.1 Detail fitur keamanan F00.9 (tanda tangan digital)

1. PDF resmi dibuat generator F00.8 (Modul 1).
2. Sistem menghitung hash **SHA-256** dokumen.
3. Hash ditandatangani dengan **kunci privat** penanda tangan.
4. **QR verifikasi** disematkan pada PDF; data (hash, tanda tangan, penanda tangan, waktu) disimpan di `TandaTanganDigital`.
5. Pemindai QR membuka **halaman verifikasi publik** yang menyatakan dokumen sah atau tidak sah.

Dokumen yang ditandatangani: SK Penguji (UC-12), berita acara (UC-22), nilai final (UC-34). Pustaka yang direncanakan: OpenSSL dan simple-qrcode.

---

## 8. Aturan Bisnis

| ID | Aturan | Sub-modul |
|---|---|---|
| BR-01 | Empat jenis asesmen memakai alur yang sama; nama dan jendela waktu dari konfigurasi | Semua |
| BR-02 | Pengajuan hanya dapat dikirim bila gate F06.2 lolos | M06 |
| BR-03 | Urutan approval: pembimbing → BAAF → Koordinator sesuai rantai konfigurasi | M06 |
| BR-04 | Penolakan wajib bercatatan dan membuka pengajuan ulang | M06 |
| BR-05 | Jadwal hanya untuk pengajuan yang lolos seluruh rantai approval | M07 |
| BR-06 | Pembimbing tidak boleh menjadi penguji pada kelompok yang sama | M07 |
| BR-07 | Penguji hanya mengakses berkas kelompok yang dijadwalkan untuknya | M07, M08 |
| BR-08 | Komponen, bobot, rubrik, skala nilai, dan label hasil dibaca dari konfigurasi prodi | M08, M10 |
| BR-09 | Nilai terkunci setelah dikirim; buka kunci hanya oleh Koordinator dengan alasan dan tercatat | M08, M10 |
| BR-10 | Dokumen resmi wajib bertanda tangan digital dan dapat diverifikasi lewat QR | M07, M08, M10 |
| BR-11 | Revisi selesai bila semua penguji dan pembimbing menyetujui | M09 |
| BR-12 | Nilai tampil ke mahasiswa hanya setelah finalisasi Koordinator | M10 |
| BR-13 | Surat Tanda Telah Menyelesaikan Sidang hanya untuk hasil minimal Lulus dengan Perbaikan | M11 |
| BR-14 | SKL hanya terbit bila artefak diterima BAAF dan nilai final | M11 |
| BR-15 | Setiap perubahan status dan persetujuan tercatat siapa dan kapan (audit trail) | Semua |

---

## 9. Model Data

Entitas bersama yang disepakati dengan Tim A: **Pengguna, Peran, Prodi, Periode, KelompokTA, Tahap**.

| No | Kelas / Tabel | Isi utama | Sub-modul |
|---|---|---|---|
| 1 | PengajuanAsesmen | Tahap, waktu, pengaju, status | M06 |
| 2 | LangkahApproval | Keputusan tiap langkah, catatan, pelaku, waktu | M06 |
| 3 | DewanPenguji | Ketua dan anggota penguji per kegiatan | M07 |
| 4 | Jadwal | Tanggal, sesi, ruang/tautan daring, status publikasi | M07 |
| 5 | SKPenguji, SuratKelulusan | Dokumen resmi bernomor + berkas PDF | M07, M11 |
| 6 | DaftarHadir | Kehadiran per peserta per kegiatan | M08 |
| 7 | LembarMasukan | Masukan per penguji per mahasiswa | M08 |
| 8 | Penilaian | Nilai per penilai per komponen per mahasiswa | M08 |
| 9 | HasilAsesmen | Keputusan hasil dan berita acara | M08 |
| 10 | TandaTanganDigital | Hash, tanda tangan, penanda tangan, waktu | M08 (F00.9) |
| 11 | KunciNilai | Status kunci, hash integritas, riwayat buka kunci | M08 |
| 12 | ItemRevisi, DokumenRevisi | Item, tanggapan, versi dokumen, persetujuan | M09 |
| 13 | NilaiAkhir | Rekap TA-I/TA-II, nilai huruf, status publikasi | M10 |
| 14 | ArtefakAkhir | Item checklist, status, verifikasi | M11 |

Relasi kunci (dari class diagram): `LembarMasukan 1—1..* ItemRevisi 1—0..* DokumenRevisi`; `Penilaian 1..*—1 HasilAsesmen / NilaiAkhir`; `KelompokTA (Modul 1) 1—0..* ArtefakAkhir`; `HasilAsesmen` dan `NilaiAkhir` terhubung ke `TandaTanganDigital` dan `KunciNilai`.

---

## 10. Integrasi dengan Modul 1

Modul 2 **bergantung** pada Modul 1 melalui kontrak integrasi (tidak sebaliknya). Kontrak disepakati di Sprint 3; Tim B memakai **mock JSON** sejak awal Sprint 4 sampai API asli tersedia.

| No | Antarmuka | Penyedia | Dipakai untuk | Siap paling lambat |
|---|---|---|---|---|
| 1 | Skema data bersama (Pengguna, Peran, Prodi, Periode, KelompokTA, Tahap) | A + B | Seluruh modul | Akhir Sprint 3 |
| 2 | Autentikasi dan peran (F00.1, F00.2, F00.11) — Breeze/Fortify, Gate/Policy, Sanctum | Tim A | Login dan otorisasi | Sprint 4 |
| 3 | Middleware proteksi API (F00.13) | Tim A | Semua endpoint Modul 2 | Sprint 4 |
| 4 | Konfigurasi tahapan, timeline, rantai approval (F01.2–F01.4) | Tim A | M06, M07, M12 | Sprint 4 |
| 5 | Konfigurasi bobot, rubrik, skala nilai (F01.6–F01.7) | Tim A | M08, M10 | Sprint 5 |
| 6 | API kelompok TA dan pembimbing (F03.4) | Tim A | M06, M07, M08 | Sprint 5 |
| 7 | Generator PDF, penyimpanan file, notifikasi (F00.5, F00.7, F00.8) | Tim A | SK, berita acara, surat, undangan | Sprint 5 |
| 8 | API kesiapan maju dan bimbingan valid (F05.9, F04.5) | Tim A | Gate F06.2, dashboard M12 | Sprint 6 (mock sejak S4) |
| 9 | Status hasil asesmen per tahap | **Tim B** | Kemajuan tahap TA di Modul 1 | Sprint 6 |

---

## 11. Teknologi dan Lingkungan

| Aspek | Keputusan |
|---|---|
| Framework | Laravel 11 + Blade + Livewire (satu repositori, satu aplikasi) — *perlu persetujuan dosen PABWE* |
| Basis data | Satu basis data bersama Modul 1; tiap tim punya migration, model, controller, rute API, dan halaman Blade sendiri |
| Autentikasi | Sesi Laravel Breeze/Fortify, Gate/Policy per peran, token Sanctum untuk API (disediakan Tim A) |
| Keamanan dokumen | SHA-256, pasangan kunci (OpenSSL), QR (simple-qrcode) |
| Ekspor | Laravel Excel |
| Antarmuka | Bahasa Indonesia, komponen visual disamakan dengan Modul 1 |
| Akses pengguna | Peramban modern di PC, laptop, dan perangkat seluler |
| Prototipe | Prototipe HTML interaktif khusus Modul 2, konsisten dengan desain dan akun uji Modul 1; rencana integrasi prototipe Modul 1 + Modul 2 untuk ditunjukkan ke stakeholder |
| Template visual | Template warna/komponen wajib terbaru: primary **#0066CC**, font **Inter** (menggantikan palet awal putih/#1f295b/#130186) |

---

## 12. Kebutuhan Non-Fungsional

| ID | Parameter | Kebutuhan |
|---|---|---|
| NFR-01 | Keamanan | Otorisasi di sisi server (Gate/Policy) untuk setiap aksi dan endpoint |
| NFR-02 | Keamanan | Semua endpoint dilindungi middleware Tim A dan memvalidasi input |
| NFR-03 | Keamanan | Tanda tangan digital SHA-256 + kunci privat aman + verifikasi publik via QR |
| NFR-04 | Integritas | Nilai terkunci dengan hash; perubahan hanya lewat buka kunci beralasan |
| NFR-05 | Auditabilitas | Semua persetujuan, penolakan, perubahan status, dan buka kunci tercatat |
| NFR-06 | Privasi | Berkas dan nilai hanya untuk pihak berwenang |
| NFR-07 | Paperless | Semua dokumen resmi berupa PDF buatan sistem |
| NFR-08 | Konfigurabilitas | Aturan antarprodi tidak ditanam di kode |
| NFR-09 | Kinerja *(usulan)* | Dashboard ≤ 3 detik; satu PDF ≤ 10 detik |
| NFR-10 | Usabilitas | Dashboard selalu menampilkan langkah berikutnya; pesan penolakan spesifik |
| NFR-11 | Keandalan | Kegagalan notifikasi/PDF tidak menghilangkan status; dapat dicoba ulang |
| NFR-12 | Pemeliharaan | Kode modul terpisah; mock saat API Tim A belum siap |
| NFR-13 | Pengujian | Tiap fitur Must punya skenario uji dan lulus sebelum Sprint 7 |

---

## 13. Rencana Sprint dan Story Point

| Sprint | Item | SP | Fokus | Fitur |
|---|---|---|---|---|
| Sprint 4 | 13 | 55 | M06 lengkap, jadwal & bentrok, dashboard | F06.1–F06.7, F07.2–F07.4, F12.1–F12.3 |
| Sprint 5 | 11 | 47 | Penguji, tanda tangan digital, pelaksanaan sidang, awal revisi | F07.1, F00.9, F08.1–F08.7, F09.1–F09.2 |
| Sprint 6 | 15 | 53 | SK, kunci nilai, revisi, nilai akhir, artefak, ekspor | F07.5, F08.8, F09.3–F09.4, F10.1–F10.5, F11.1–F11.5, F12.4 |
| Should | 11 | 39 | Hanya bila seluruh Must selesai | F07.6–F07.8, F08.9, F09.5, F10.6, F11.6–F11.7, F12.5–F12.7 |
| **Jumlah** | **50** | **194** | | |

Seluruh angka di atas sudah dicocokkan ulang dengan rincian per item backlog dan konsisten.

**Ringkasan per sub-modul:**

| Sub-modul | Item | Must | Should | SP |
|---|---|---|---|---|
| M06 | 7 | 7 | 0 | 27 |
| M07 | 8 | 5 | 3 | 34 |
| M08 (+F00.9) | 10 | 9 | 1 | 42 |
| M09 | 5 | 4 | 1 | 21 |
| M10 | 6 | 5 | 1 | 19 |
| M11 | 7 | 5 | 2 | 20 |
| M12 | 7 | 4 | 3 | 31 |
| **Jumlah** | **50** | **39** | **11** | **194** |

**Catatan perencanaan:**

- Sprint 6 adalah sprint terberat (15 item). Velocity Sprint 4 menentukan pemotongan: F07.3 → F09.4 → F12.4 turun ke Should lebih dulu.
- Jadwal (B09–B11, S4) disusun sebelum penetapan penguji (B08, S5) — gunakan data penguji mock di S4 (T8).
- Estimasi story point masih usulan; disepakati lewat planning poker.

---

## 14. Perbedaan Antarprodi (Dikonfigurasi)

Alur TA berlaku umum untuk ketiga prodi — keempat asesmen berlaku, termasuk untuk kelompok TAIF. Perbedaan berikut **wajib** menjadi konfigurasi di Modul 1.

| Aspek | S1IF | S1SI | S1TE |
|---|---|---|---|
| Similarity maks. (proposal / laporan / artikel) | 20 / 15 / 15 % | 20 / 15 / 15 % | 20 / 20 / 20 % |
| Syarat tahap sebelumnya | Tidak eksplisit | Lulus Tanpa Perbaikan + revisi disetujui | Belum ditelaah |
| Dewan penguji | Pembimbing + min. 2 penguji | Pembimbing + min. 2 penguji | Ketua + Anggota, bersama pembimbing |
| Batas beban menguji | Tidak diatur | Tidak diatur | Maks. 10 mahasiswa; batas per jabatan fungsional |
| Label hasil | 4 label (termasuk "Tidak Lulus dengan Seminar/Sidang Ulang") | 4 label (Perbaikan Minor/Mayor) | 4 label (termasuk "Wajib Seminar/Sidang Ulang") |
| Bobot TA-I | Adm 15, Seminar TA-I 40, Pembimbingan 45 | Adm 10, Sem. Proposal 25, Sem. TA-I 25, Pembimbingan 40 | Sidang 50 (Utama 35, Pendamping 35, Pembimbing 30), Pembimbingan 40, Adm 10 |
| Bobot TA-II | Adm 15, Sidang TA-II 40, Pembimbingan 45 | Adm 10, Sem. Hasil 25, Sidang TA-II 25, Pembimbingan 40 | Sama dengan TA-I |
| Skala nilai | A 4,0 · AB 3,5 · B 3,0 · BC 2,5 · C 2 · D 1 · E 0 | Hanya A, AB, B, BC, E | Belum ditelaah |
| Lulus minimum fase | BC | BC | Belum ditelaah |
| Lini masa tambahan | Nilai akhir maks. AB | Nilai akhir maks. AB | Belum ditelaah |
| Jumlah artefak akhir | 14 | 12 | ± 21 |
| Label minimal untuk surat | Lulus Dengan Perbaikan | Lulus Dengan Perbaikan Minor | Lulus dengan Perbaikan |

---

## 15. Temuan Analisis (T1–T8)

Temuan dari analisis Sprint 2 yang perlu disepakati tim dan dosen sebelum masuk SRS.

| ID | Temuan | Dampak | Usulan | Terkait |
|---|---|---|---|---|
| T1 | Gate belum memeriksa hasil & revisi tahap sebelumnya (wajib di S1SI) | Tahap berikutnya bisa lolos padahal revisi belum selesai | Tambah cek status hasil + "revisi selesai" per tahap sebagai konfigurasi | F06.2, M08, M09 |
| T2 | F08.6 hanya 3 keputusan, padahal pedoman memakai 4 hasil; S1SI membedakan minor/mayor | Syarat F11.4 bergantung pada teks label | Simpan hasil sebagai daftar berlabel dengan atribut urutan + penanda "lulus" | F08.6, F11.4 |
| T3 | S1TE membatasi beban menguji, tetapi F07.8 hanya Should | Penetapan penguji bisa melanggar aturan S1TE | Jadikan batas beban validasi konfigurasi di F07.1 | F07.1, F07.8 |
| T4 | Review artikel ilmiah & poster oleh pembimbing (S1SI) belum punya fitur | Syarat pedoman tidak tertampung | Tampung sebagai item checklist artefak dengan persetujuan pembimbing | F11.1, F11.2 |
| T5 | Batas nilai maks. AB untuk lini masa tambahan belum ada | Nilai akhir bisa melebihi batas | Simpan penanda lini masa (normal/tambahan) + batas atas sebagai konfigurasi | F10.2, F10.3 |
| T6 | Skala nilai S1SI tidak memuat C dan D; penomoran ganda | Konversi nilai S1SI ambigu | Konfirmasi ke Kaprodi; sementara pakai skala S1IF | F10.3 |
| T7 | Pengelolaan kunci privat F00.9 belum diuraikan | Risiko implementasi fitur yang tidak boleh dipotong | Putuskan: kunci per penanda tangan vs institusi, penyimpanan, kunci hilang, multi-penanda-tangan, isi halaman verifikasi | F00.9, F08.8 |
| T8 | Jadwal (S4) disusun sebelum penetapan penguji (S5) | Ketergantungan terbalik antar-sprint | Gunakan data penguji mock di S4 | F07.1, F07.2 |

---

## 16. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi | Pemilik |
|---|---|---|---|
| Sprint 6 terlalu berat | Tinggi | Pantau velocity S4; turunkan F07.3, F09.4, F12.4 ke Should | Tim B (PM) |
| Fitur keamanan wajib tampil di Sprint 7 | Tinggi | F00.9 dan F08.8 tidak boleh dipotong; selesaikan lebih awal; tuntaskan T7 | Tim B (SA + Developer) |
| API Tim A terlambat | Sedang | Mock JSON sejak S4; kontrak disepakati S3 | Tim A + B |
| Susunan satu repositori belum disetujui | Sedang | Minta persetujuan dosen PABWE sedini mungkin | Tim A + B |
| Fitur khusus prodi ditunda | Rendah | F01.8, F01.9, F05.6 hanya bila waktu tersisa | Tim A |
| Perubahan kebutuhan di tengah proyek (aktor, Kaprodi/GBK) | Sedang | Sinkronkan semua artefak turunan SRS; validasi ulang prototipe | Tim B (SA + SQA) |

---

## 17. Definition of Ready dan Definition of Done

**Definition of Ready (usulan)**
- Story memiliki aktor dan tujuan.
- Kriteria penerimaan (REQ-nn) jelas.
- Ketergantungan Tim A teridentifikasi, atau mock tersedia.
- Desain halaman dari Sprint 3 tersedia.
- Estimasi disepakati tim.

**Definition of Done (usulan)**
- Front end (Blade/Livewire), back end, dan API berfungsi (Panduan 4.1).
- Policy hak akses diuji per peran.
- Audit trail tercatat dan input tervalidasi.
- Lulus uji fungsional dan tanpa regresi.
- Terintegrasi dengan API Tim A.
- Didemokan ke Product Owner.

---

## 18. Daftar Artefak Proyek

| No | Artefak | Isi | Status |
|---|---|---|---|
| 1 | SRS Modul 2 Kelompok 5 (rev) | Dokumen induk: lingkup, aktor, 50 UC + skenario, NFR, BR, data, sprint, backlog | Draf v1.0 |
| 2 | Kandidat Modul dan Usulan Pembagian | Pembagian M06–M12, dasar pembagian, rencana sprint, peran Tim B | Sprint 1 |
| 3 | Product Backlog Modul 2 | 50 item, SP, sprint, dependensi, aturan backlog | Final |
| 4 | Analisis M06 | Analisis pengajuan & approval, T1 | Draf, PIC Immanuel |
| 5 | Analisis M07 | Analisis penjadwalan & penguji, T3, T8 | Draf, PIC belum ada |
| 6 | Analisis M08 dan F00.9 | Analisis sidang, penilaian, keamanan, T2, T4, T7 | Draf, PIC Wahyu |
| 7 | Analisis M09 dan M10 | Analisis revisi & nilai akhir, T1, T5, T6 | Draf, PIC belum ada |
| 8 | Analisis M11 | Analisis artefak & kelulusan, T2, T4 | Draf, PIC belum ada |
| 9 | Dokumen 1 — Class Diagram | Struktur kelas Modul 2 | Turunan SRS |
| 10 | 02 — Swimlane Diagram | Alur utama dalam 5 bagian, 6 lajur | Turunan SRS (25 Nov 2026) |
| 11 | 03 — User Story | User story per UC | Turunan SRS |
| 12 | 04 — Use Case Diagram | Diagram keseluruhan + per sub-modul | Turunan SRS |
| 13 | Use Case Scenario | Skenario UC-01–UC-50 | Turunan SRS |
| 14 | Activity Diagram | Diagram M06–M11 dengan swimlane, fork/join | Turunan SRS |
| 15 | Kebutuhan Fungsional dan Non-Fungsional | FR dan NFR | Turunan SRS |
| 16 | Bisnis Proses Sistem Administrasi TA FITE v3 & v4 (sesuai SRS) | Model proses bisnis | Spreadsheet |
| 17 | Matriks Perbandingan IF / SI / TE (dicek) | Perbandingan pedoman tiap prodi | Spreadsheet |
| 18 | Mockup Figma, Test Plan, WBS, Prototipe HTML | Desain, rencana uji, struktur kerja, prototipe interaktif | Di luar folder proyek |

---

## 19. Hasil Analisis Konsistensi Artefak

Ketidakkonsistenan yang ditemukan saat menyusun overview ini, untuk diprioritaskan dalam tahap validasi/verifikasi:

| No | Lokasi | Masalah | Rekomendasi |
|---|---|---|---|
| 1 | SRS — sampul | Masih berisi placeholder "[Isi nama dan NIM anggota Tim B]", padahal dokumen turunan sudah memuat tabel anggota | Salin tabel anggota Tim B ke sampul SRS |
| 2 | SRS 1.1, 1.3, 2.3.6, BR-03, F07.1, swimlane | Kaprodi masih tercantum sebagai aktor/approval opsional, padahal keputusan terbaru: 5 aktor, Kaprodi & GBK di luar sistem | Hapus Kaprodi dari aktor, rantai approval, dan REQ-F07.1-04; tambahkan catatan koordinasi manual |
| 3 | Product Backlog bagian 3 (DoR/DoD) | Tertulis "ketergantungan **Tim B**" dan "terintegrasi dengan API **Tim B**" — seharusnya Tim A | Ganti menjadi Tim A |
| 4 | Analisis M08 bagian 4 | "F00.8 dan F00.12 dari **Tim B**" — seharusnya Tim A | Ganti menjadi Tim A |
| 5 | Kandidat Modul bagian 8 | Masih mencatat isu "SRS 1.2 menyebut Modul 1 dikerjakan Tim B"; SRS rev sudah benar (Tim A) | Tandai isu sebagai selesai |
| 6 | SRS 3.2.12.2 & 3.2.19.2 | Butir REQ terpotong: REQ-F07.5-04 "(F00." + REQ-F07.5-05 "." dan REQ-F08.3-03 "(F09." + REQ-F08.3-04 "." | Gabungkan kembali menjadi "(F00.9)" dan "(F09.1)", hapus butir kosong |
| 7 | Analisis M09–M10 | Menyebut kompatibilitas "Laravel 13", sedangkan SRS menetapkan Laravel 11 | Seragamkan ke Laravel 11 |
| 8 | Tanggal versi | Swimlane bertanggal 25 Nov 2026, artefak lain 15 Nov 2026 | Seragamkan versi/tanggal setelah revisi |
| 9 | F10.4 / Analisis M10 | Analisis menyebut nilai final "ditandatangani digital", tetapi alur UC-34 di SRS tidak memuat langkah tanda tangan | Tambahkan include UC-16 pada UC-34 atau hapus dari analisis |
| 10 | PIC analisis | M07, M09–M10, M11 belum ada PIC; M12 belum ada dokumen analisis | Lengkapi PIC dan buat analisis M12 |
| 11 | Pemilik Modul 1 | SRS: Tim A, Kelompok 5; catatan koordinasi: Kelompok 4 | Konfirmasi dan seragamkan di semua dokumen |
| 12 | Temuan T1–T8 | Belum masuk ke REQ terkait di SRS | Putuskan bersama dosen, lalu perbarui REQ-F06.2, F07.1, F08.6, F00.9, F10.2, F10.3, F11.1, F11.4 |

---

## 20. Isu Terbuka dan Tindak Lanjut

**Isu terbuka (SRS 4.2.3 + analisis):**
- Arti tanda * pada beberapa fitur sumber (F06.2, F06.5, F07.1, F00.9).
- Format Lembar Aktivitas bulanan S1TE dan arti B600/B700 (menunggu klien).
- Target kinerja SRS-NFR-09.
- Persetujuan dosen PABWE atas satu repositori + satu basis data.
- Estimasi story point via planning poker.
- Desain pengelolaan kunci privat F00.9 (T7).

**Tindak lanjut prioritas:**

| Prioritas | Tindakan | Penanggung jawab yang disarankan |
|---|---|---|
| 1 | Lengkapi data anggota & role Tim A di dokumen ini | PM |
| 2 | Terapkan keputusan 5 aktor (hapus Kaprodi) di SRS dan seluruh artefak turunan | SA |
| 3 | Perbaiki temuan konsistensi no. 1, 3, 4, 6, 7 (perbaikan cepat) | SA |
| 4 | Putuskan T1–T8 bersama dosen dan perbarui REQ | PM + SA |
| 5 | Selesaikan validasi/verifikasi prototipe interaktif Modul 2 terhadap SRS | SQA + UI/UX |
| 6 | Integrasikan prototipe Modul 1 + Modul 2 dengan template #0066CC / Inter | UI/UX + Developer |
| 7 | Lengkapi PIC M07, M09–M11 dan analisis M12 | PM |

---

## 21. Glosarium Singkat

| Istilah | Arti |
|---|---|
| TA-I, TA-II | Mata kuliah Tugas Akhir I dan II |
| MHS / PBB / PGJ / KOOR / BAAF | Mahasiswa / Dosen Pembimbing / Dosen Penguji / Koordinator TA / Biro Administrasi Akademik Fakultas |
| Gate | Pemeriksaan otomatis syarat sebelum pengajuan diteruskan |
| Rantai approval | Urutan penyetuju pengajuan yang dibaca dari konfigurasi |
| Dewan penguji | Ketua dan anggota penguji untuk satu kegiatan |
| SK Penguji | Surat Keputusan penetapan penguji (PDF bernomor) |
| Berita acara | Dokumen resmi hasil sidang |
| Hash integritas | Nilai hash untuk memastikan nilai terkunci tidak berubah |
| SKL | Surat Keterangan Lulus |
| Audit trail | Catatan siapa, kapan, dan apa pada setiap perubahan |
| Mock JSON | Data tiruan sampai API Tim A tersedia |
| MoSCoW | Teknik prioritas (Must, Should, Could, Won't) |
| SP | Story point |

---

*Disusun dari artefak proyek "PROJECT BESAR FITE" per 1 Desember 2026. Perbarui dokumen ini setiap kali SRS atau Product Backlog direvisi.*
