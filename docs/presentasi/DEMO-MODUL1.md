# Alur Demo Aplikasi — Modul 1 (Kelompok 4)

Sistem Administrasi Tugas Akhir FITE

- Tanggal: 15 Desember 2026
- Cakupan: Modul 1 (M00–M05), dari akun dan konfigurasi prodi sampai status **kesiapan maju** yang diserahkan ke Modul 2
- Perkiraan durasi: 35–45 menit (versi lengkap), 20 menit (versi ringkas, lihat §8)
- Dokumen terkait: [DEMO-KRIPTOGRAFI.md](DEMO-KRIPTOGRAFI.md), [ANALISIS-KRIPTOGRAFI.md](ANALISIS-KRIPTOGRAFI.md)

---

## 1. Tujuan Demo

Demo menunjukkan bahwa Modul 1 sudah menggantikan administrasi TA berbasis kertas, mulai dari pendaftaran sampai kelompok dinyatakan **siap maju** ke seminar/sidang. Ada tiga pesan utama:

1. **Satu alur utuh lintas empat aktor.** Mahasiswa, Dosen, Koordinator TA, dan BAAF masing-masing punya halaman dan wewenang sendiri.
2. **Aturan bisnis dijaga sistem, bukan manusia.** Contohnya jendela waktu, kuota, urutan tahap, alasan wajib, dan dokumen yang terkunci setelah disetujui.
3. **Modul 1 adalah fondasi Modul 2.** Status kesiapan maju dihitung ulang setiap saat, lalu dibaca Modul 2 lewat kontrak, bukan lewat tabel langsung.

---

## 2. Gambaran Modul 1

### 2.1 Aktor dan wewenang

| Aktor | Wewenang utama |
|---|---|
| **BAAF** | Mengelola akun (buat, impor massal, reset kata sandi, nonaktifkan), mengelola ruangan, melihat antrean pendaftaran semua prodi (hanya lihat) |
| **Koordinator TA** (satu per prodi) | Konfigurasi prodi dan periode, timeline, verifikasi kelayakan, membentuk kelompok, memverifikasi topik, menetapkan dan mempublikasikan pembimbing, menetapkan penguji, memvalidasi MoM, LA, dokumen, dan similarity, memutuskan pengajuan perubahan, pengumuman |
| **Dosen** | Menawarkan topik, mengambil usulan judul, menjadi Pembimbing 1/2, mengonfirmasi jadwal, menyetujui MoM dan LA, mereview dokumen |
| **Mahasiswa** | Mendaftar TA, mengusulkan judul, mengajukan jadwal bimbingan, mengunggah MoM, LA, dokumen, dan hasil similarity, memantau kesiapan maju |

### 2.2 Alur hidup kelompok TA

```mermaid
flowchart TD
    A[BAAF membuat akun] --> B[Koordinator mengatur prodi, periode, timeline]
    B --> C[Mahasiswa mendaftar TA + bukti]
    C --> D{Verifikasi kelayakan<br/>Koordinator}
    D -- Perlu perbaikan --> C
    D -- Tidak layak --> X[Selesai]
    D -- Layak --> E[Koordinator membentuk kelompok<br/>ruang tahap a]
    E --> F[Kelompok mengusulkan judul]
    F --> G[Dosen mengambil usulan]
    G --> H[Koordinator menyetujui<br/>Pembimbing 1 ditetapkan, tahap b]
    H --> I[Publikasi pembimbing<br/>ruang tahap c]
    I --> J[Jadwal bimbingan → MoM]
    I --> K[LA mingguan]
    I --> L[Dokumen wajib + Turnitin/GenAI]
    J --> M{Kesiapan maju}
    K --> M
    L --> M
    M -- semua syarat terpenuhi --> N[[Diserahkan ke Modul 2]]
```

### 2.3 Tahap ruang kelompok

Ruang kelompok terbuka bertahap ([LecturerGroupsService.php:30](../../app/Modules/Modul1/Features/Grouping/Services/LecturerGroupsService.php#L30)):

| Tahap | Label | Dibuka oleh | Fitur yang terbuka |
|---|---|---|---|
| **a** | Pengajuan judul | Kelompok dibentuk | Ringkasan, Usulan Judul |
| **b** | Penetapan pembimbing | Pembimbing ditetapkan (belum publik) | Sama seperti tahap a |
| **c** | Bimbingan berjalan | Pembimbing dipublikasikan | Bimbingan & MoM, LA Mingguan, Dokumen, Pengajuan Perubahan |

Pembimbing yang belum dipublikasikan **belum** mendapat akses ke kelompok. Hak akses baru dihitung setelah publikasi ([SupervisorService.php](../../app/Modules/Modul1/Features/Grouping/Services/SupervisorService.php)).

### 2.4 Syarat kesiapan maju

Dihitung ulang setiap kali dibaca, per anggota ([DatabaseReadinessService.php](../../app/Modules/Modul1/Features/Readiness/Services/DatabaseReadinessService.php)):

1. Pembimbing kelompok sudah dipublikasikan.
2. Jumlah bimbingan valid (MoM disetujui dan mahasiswa hadir) ≥ minimum MoM tahap.
3. Jumlah LA mingguan yang divalidasi Koordinator ≥ minimum LA tahap (paling sedikit 1).
4. Dokumen wajib tahap disetujui pembimbing.
5. Hasil Turnitin dan GenAI divalidasi **Lolos** oleh Koordinator dan tidak melewati batas.

Minimum MoM dan LA diatur Koordinator per tahap di **Konfigurasi Prodi → Tahapan TA**.

### 2.5 Peta fitur dan halaman

| Kode | Fitur | Halaman utama | Aktor |
|---|---|---|---|
| M00 | Login, profil, ganti kata sandi | `/login`, `/profil`, `/profil/kata-sandi` | Semua |
| M00 | Kelola akun + impor massal | `/kelola-akun` | BAAF |
| M00 | Notifikasi, pengumuman | `/notifikasi`, `/pengumuman`, `/kelola/pengumuman` | Semua / Koordinator, BAAF |
| M00 | Beranda | `/dashboard` | Semua |
| M01 | Konfigurasi prodi (profil, tahapan, minimum MoM/LA) | `/konfigurasi` | Koordinator |
| M01 | Dokumen wajib, template form | `/konfigurasi/{prodi}/{periode}/dokumen-wajib`, `.../template-form` | Koordinator |
| M01 | Komponen penilaian, skala nilai | `/konfigurasi/{prodi}/{periode}/penilaian`, `.../skala-nilai` | Koordinator |
| M01 | Syarat kelayakan | `/konfigurasi/{prodi}/{periode}/syarat-kelayakan` | Koordinator |
| M01 | Periode, ruangan, timeline | `/master/periode`, `/master/ruangan`, `/timeline` | Koordinator, BAAF |
| M02 | Pendaftaran TA + riwayat | `/pendaftaran`, `/pendaftaran/riwayat` | Mahasiswa |
| M02 | Verifikasi kelayakan | `/verifikasi-kelayakan` | Koordinator (BAAF lihat saja) |
| M03 | Topik dosen | `/topik-saya`, `/topik-dosen` | Dosen, Koordinator |
| M03 | Pemetaan kelompok | `/kelompok`, `/kelompok/buat` | Koordinator |
| M03 | Usulan judul | `/kelompok/{id}/judul`, `/usulan-judul` | Mahasiswa, Dosen |
| M03 | Penetapan pembimbing | `/penetapan-pembimbing` | Koordinator |
| M03 | Penetapan penguji | `/penetapan-penguji` | Koordinator |
| M03 | Pengajuan perubahan | `/kelompok/{id}/perubahan`, `/pengajuan-perubahan` | Mahasiswa, Koordinator |
| M03 | Ruang kelompok | `/kelompok-saya`, `/kelompok/{id}` | Mahasiswa, Dosen |
| M04 | Jadwal bimbingan, MoM | `/kelompok/{id}/jadwal`, `/kelompok/{id}/mom` | Mahasiswa, Dosen |
| M04 | Validasi MoM, pemantauan | `/validasi-mom`, `/pemantauan-bimbingan` | Koordinator |
| M04 | LA mingguan | `/kelompok/{id}/la`, `/validasi-la` | Mahasiswa, Dosen, Koordinator |
| M05 | Dokumen + review | `/kelompok/{id}/dokumen`, `/validasi-dokumen` | Mahasiswa, Dosen, Koordinator |
| M05 | Turnitin dan GenAI | `/kelompok/{id}/similarity` | Mahasiswa, Koordinator |
| M05 | Kesiapan maju | `/kelompok/{id}/kesiapan` | Mahasiswa, Koordinator |

---

## 3. Persiapan

### 3.1 Menjalankan aplikasi

```bash
cp .env.example .env
php artisan key:generate
docker compose up -d                                   # migrasi + seeder dasar otomatis
php artisan db:seed --class=UjiAlurModul1Seeder        # opsional, lihat §3.3
```

Aplikasi terbuka di `http://localhost:8001`.

### 3.2 Akun

Semua akun lokal memakai kata sandi `password`.

| Peran | Akun bawaan | Akun demo |
|---|---|---|
| BAAF | `baaf.fite` | `baaf.demo` |
| Koordinator TA (IF) | `koordinator.if` | `koordinator.demo` |
| Dosen | `rina.siregar`, `andreas.hutabarat` | `dosen.demo` |
| Mahasiswa | — | `11322001` |

> Username **peka huruf besar/kecil**. NIM mahasiswa ditulis dengan huruf kapital, misalnya `11S26100`.

### 3.3 Jalan pintas: `UjiAlurModul1Seeder`

[UjiAlurModul1Seeder.php](../../database/seeders/UjiAlurModul1Seeder.php) (hanya `APP_ENV=local`) membuat mahasiswa **`11S26100`** lalu menjalankan alur lewat layanan aplikasi yang sama dengan antarmuka:

> pendaftaran → Layak → kelompok → topik + proposal → diambil dosen → pembimbing ditetapkan dan dipublikasikan → 1 jadwal dikonfirmasi → MoM disetujui Pembimbing Utama.

Gunakan ini bila waktu sempit: babak 3–5 cukup **diceritakan** dengan data dari seeder, lalu demo langsung dilanjutkan dari LA mingguan (babak 7).

### 3.4 Susunan layar

Siapkan **empat profil browser** (atau satu browser biasa + jendela penyamaran + browser kedua), masing-masing sudah login sebagai satu aktor. Beri warna atau nama berbeda agar audiens bisa mengikuti siapa yang sedang beraksi.

| Jendela | Akun |
|---|---|
| 1 | BAAF |
| 2 | Koordinator TA |
| 3 | Dosen (calon Pembimbing 1) |
| 4 | Mahasiswa |

### 3.5 Berkas yang perlu disiapkan

- Excel impor pengguna (3–5 baris, dari **Kelola Akun → Template Impor**)
- PDF kecil untuk bukti pendaftaran, proposal judul, Form MoM, Form LA, dokumen tahap, dan bukti Turnitin/GenAI
- Satu berkas berformat salah (misalnya `.exe` yang diganti namanya menjadi `.pdf`) untuk uji validasi

---

## 4. Peta Babak

| # | Babak | Aktor | Fitur | Durasi |
|---|---|---|---|---|
| 1 | Akun dan akses | BAAF | M00 | 4 menit |
| 2 | Konfigurasi prodi | Koordinator | M01 | 5 menit |
| 3 | Pendaftaran dan kelayakan | Mahasiswa → Koordinator | M02 | 5 menit |
| 4 | Kelompok dan judul | Koordinator → Mahasiswa → Dosen | M03 | 6 menit |
| 5 | Penetapan dan publikasi pembimbing | Koordinator | M03 | 3 menit |
| 6 | Jadwal bimbingan dan MoM | Mahasiswa → Dosen → Koordinator | M04 | 5 menit |
| 7 | LA mingguan | Mahasiswa → Dosen → Koordinator | M04 | 4 menit |
| 8 | Dokumen dan similarity | Mahasiswa → Dosen → Koordinator | M05 | 5 menit |
| 9 | Kesiapan maju dan serah ke Modul 2 | Mahasiswa, Koordinator | M05 | 3 menit |
| 10 | Komunikasi dan pemantauan | Semua | M00, M04 | 2 menit |

---

## 5. Skenario Demo

Setiap babak memuat **langkah**, **yang perlu disorot**, dan **uji negatif** (aksi yang sengaja salah agar audiens melihat sistem menolaknya).

### Babak 1 — Akun dan akses (BAAF)

**Langkah**

1. Login sebagai BAAF. Tunjukkan menu BAAF: Akun Pengguna, Pendaftaran, Ruangan, Pengumuman.
2. Buka `/kelola-akun`, buat satu akun dosen secara manual. Kata sandi awal tampil sekali.
3. Impor massal dari Excel: unggah → pratinjau per baris (status *siap*, *sudah terdaftar*, *error* dengan kolom yang disorot) → konfirmasi → tampilkan daftar kata sandi awal.
4. Login dengan salah satu akun baru. Sistem **memaksa ganti kata sandi** sebelum halaman lain bisa dibuka.

**Yang perlu disorot**

- Tidak ada email (BR-15). Akun lokal dikelola BAAF, login memakai NIM/NIP.
- Impor tidak pernah menimpa akun yang sudah ada.
- Satu prodi hanya boleh punya satu Koordinator TA aktif, dan aturan ini dicek juga di dalam berkas impor.
- Daftar kata sandi awal hanya bisa dilihat **satu kali** (detail kriptografinya di [DEMO-KRIPTOGRAFI.md](DEMO-KRIPTOGRAFI.md)).

**Uji negatif**

- Impor baris berperan `BAAF` → ditolak ("Akun BAAF tidak dibuat lewat impor").
- Buka daftar kata sandi untuk kedua kalinya → **410**.
- Login sebagai mahasiswa lalu buka `/kelola-akun` → **403**.

### Babak 2 — Konfigurasi prodi (Koordinator)

**Langkah**

1. Login sebagai Koordinator. Buka `/master/periode` dan tunjukkan periode aktif.
2. Buka `/konfigurasi`. Tunjukkan tab:
   - **Profil prodi**
   - **Tahapan TA**: empat tahap utama (Seminar Proposal, Sidang TA-I, Seminar Hasil, Sidang TA-II), rantai approval, dan **minimum MoM dan LA** untuk kesiapan maju
3. Buka **Dokumen wajib**: format, ukuran maksimum, batas Turnitin/GenAI, per kelompok atau per mahasiswa.
4. Buka **Syarat kelayakan**, **Komponen penilaian**, dan **Skala nilai** sekilas.
5. Buka `/timeline`: kegiatan periode, termasuk kegiatan berawalan "Pendaftaran" yang menjadi jendela pendaftaran. Tunjukkan impor timeline dari Excel.

**Yang perlu disorot**

- Semua aturan TA disimpan sebagai **data**, bukan kode. Tiap prodi bisa berbeda.
- Setiap perubahan konfigurasi menaikkan versi. Kelompok menyalin konfigurasi (**snapshot**) saat dibentuk dan tidak berubah setelahnya (BR-36). Jadi mengubah aturan di tengah periode tidak merusak kelompok yang sedang berjalan.
- Minimum MoM dan LA di sini langsung memengaruhi babak 9.

### Babak 3 — Pendaftaran dan verifikasi kelayakan

**Langkah (Mahasiswa)**

1. Login sebagai mahasiswa. Buka `/pendaftaran`. Checklist mengikuti syarat kelayakan aktif dari babak 2.
2. Isi nilai dan unggah bukti, simpan sebagai draf, lalu **ajukan**.

**Langkah (Koordinator)**

3. Buka `/verifikasi-kelayakan`. Buka pendaftaran tadi dan periksa checklist + bukti (pratinjau PDF di jendela).
4. Pilih **Perlu perbaikan**, tandai satu item, dan tulis alasan.

**Langkah (Mahasiswa)**

5. Buka notifikasi. Hanya item yang ditandai yang bisa diubah. Ganti bukti lalu ajukan ulang.
6. Buka `/pendaftaran/riwayat`: semua keputusan tercatat.

**Langkah (Koordinator)**

7. Putuskan **Layak**.

**Uji negatif**

- Ajukan dengan item wajib kosong → **422**.
- Ajukan ulang tanpa mengganti item yang ditandai → **422**.
- Mendaftar di luar jendela timeline → **409** beserta tanggal jendela (ubah timeline sebelumnya bila ingin menunjukkan ini).
- Keputusan *Tidak layak* tanpa alasan → ditolak.
- BAAF membuka antrean yang sama → bisa melihat, tidak bisa memutuskan (**403**).

### Babak 4 — Kelompok, topik, dan usulan judul

**Langkah**

1. **Dosen** menawarkan topik di `/topik-saya`. **Koordinator** memverifikasinya di `/topik-dosen`.
2. **Koordinator** membentuk kelompok di `/kelompok/buat`: nama `TA<kode>-<n>`, anggota hanya mahasiswa berstatus **Layak**. Ruang kelompok masuk **tahap a**.
3. **Mahasiswa** membuka `/kelompok-saya` → ruang kelompok. Tunjukkan menu yang masih terkunci beserta alasannya.
4. **Mahasiswa** mengajukan judul di `/kelompok/{id}/judul` dengan proposal.
5. **Dosen** membuka `/usulan-judul` dan **mengambil** usulan.

**Yang perlu disorot**

- Pengambilan usulan memakai penguncian baris (`SELECT … FOR UPDATE`). Bila dua dosen mengklik bersamaan, hanya satu yang berhasil, yang lain mendapat **409**.
- Satu kelompok hanya punya satu usulan aktif.

**Uji negatif**

- Masukkan mahasiswa yang belum Layak ke kelompok → **422**.
- Masukkan mahasiswa yang sudah punya kelompok aktif → **409**.
- Melebihi jumlah anggota maksimum dari snapshot → **422**.
- Dosen menolak usulan tanpa alasan → ditolak.

### Babak 5 — Penetapan dan publikasi pembimbing (Koordinator)

**Langkah**

1. Buka `/penetapan-pembimbing`. Setujui usulan: dosen pengambil otomatis menjadi **Pembimbing 1** dan judul kelompok ditetapkan dalam satu transaksi. Ruang kelompok masuk **tahap b**.
2. Tambahkan Pembimbing 2 (opsional).
3. **Publikasikan**. Ruang kelompok naik ke **tahap c**, anggota dan pembimbing menerima notifikasi.
4. Di jendela mahasiswa, muat ulang ruang kelompok: menu Bimbingan & MoM, LA Mingguan, Dokumen, dan Pengajuan Perubahan kini terbuka.
5. (Opsional) Buka `/penetapan-penguji`: simpan draf Penguji 1 dan 2, lalu terbitkan.

**Uji negatif**

- Pembimbing 1 sama dengan Pembimbing 2 → **409**.
- Publikasi tanpa Pembimbing 1 → ditolak ("Setujui usulan judul atau tetapkan pembimbing lebih dulu").
- Setelah publikasi, pembimbing tidak bisa diganti langsung. Perubahan harus lewat **Pengajuan Perubahan** (`/kelompok/{id}/perubahan` → diputuskan di `/pengajuan-perubahan`), dan riwayat penugasan lama tetap tersimpan.

### Babak 6 — Jadwal bimbingan dan MoM

**Langkah**

1. **Mahasiswa** mengajukan jadwal di `/kelompok/{id}/jadwal` ke Pembimbing 1.
2. **Dosen** mengonfirmasi (atau menunjukkan opsi tolak dengan alasan / usulkan waktu lain).
3. **Mahasiswa** mengunggah Form MoM untuk sesi terkonfirmasi: tanggal, jam, anggota hadir, narasumber, maksimal 3 rencana tindak lanjut.
4. **Dosen (Pembimbing Utama)** menyetujui → status *menunggu Koordinator*.
5. **Koordinator** memvalidasi di `/validasi-mom` dan memberi umpan balik (tersimpan terenkripsi).

**Yang perlu disorot**

- Validasi **berjenjang**: Pembimbing Utama, lalu Koordinator.
- Hanya MoM yang sudah divalidasi Koordinator yang dihitung sebagai bimbingan valid.
- Satu MoM per jadwal (BR-18), dan MoM hanya bisa dibuat untuk sesi yang sudah dikonfirmasi.

**Uji negatif**

- Tanggal sesi di masa depan, atau lebih dari 7 hari lalu → ditolak (AS-08).
- Jam selesai lebih awal dari jam mulai → ditolak.
- Mengembalikan MoM tanpa catatan → ditolak.

### Babak 7 — LA mingguan

**Langkah**

1. **Mahasiswa** mengunduh template LA, mengisinya, lalu mengunggah di `/kelompok/{id}/la`.
2. **Dosen (Pembimbing 1)** membuka LA, mengunduhnya, lalu **menyetujui** dengan mengunggah berkas LA yang sudah ditandatangani. LA terkunci.
3. **Koordinator** membuka `/validasi-la`, memvalidasi, dan memberi umpan balik (*Evaluasi / Arahan / Catatan Perkembangan*).

**Yang perlu disorot**

- LA yang lewat tenggat **tetap diterima** dengan label *Terlambat* (BR-40). Sistem mencatat, bukan menghukum.
- Berkas asli mahasiswa dan berkas bertanda tangan pembimbing disimpan terpisah.
- LA yang tervalidasi Koordinator menggantikan formulir bimbingan sebagai syarat kesiapan maju (perubahan 12 Des 2026).

**Uji negatif**

- Mengunggah LA kedua untuk minggu yang sama → **409** (kecuali LA sebelumnya dikembalikan atau dibatalkan).

### Babak 8 — Dokumen dan similarity

**Langkah**

1. **Mahasiswa** membuka `/kelompok/{id}/dokumen`. Checklist mengikuti dokumen wajib tahap dari babak 2.
2. Unggah dokumen → simpan sebagai draf → **kirim**. Status *menunggu review*.
3. **Dosen** mereview: pilih **Perlu revisi** dengan komentar. Mahasiswa mengunggah ulang, lalu Dosen **menyetujui**. Dokumen terkunci.
4. **Mahasiswa** membuka `/kelompok/{id}/similarity`, mengisi persentase Turnitin dan GenAI beserta bukti.
5. **Koordinator** memvalidasi **Lolos** di `/validasi-dokumen`.

**Yang perlu disorot**

- Validasi berkas memeriksa **MIME asli**, bukan hanya ekstensi.
- Unduhan selalu lewat URL bertanda tangan berumur 5 menit.
- Hasil di atas batas tetap disimpan dengan peringatan, dan pembimbing diberi notifikasi.
- Hanya Koordinator prodi kelompok yang boleh memvalidasi similarity (dijaga juga oleh constraint basis data).

**Uji negatif**

- Unggah berkas `.exe` yang diganti namanya menjadi `.pdf` → **422**.
- Unggah ulang dokumen yang sudah disetujui → **409**.
- Dosen memberi *Perlu revisi* tanpa komentar → **422**.
- Koordinator memberi *Gagal* tanpa catatan → **422**.

### Babak 9 — Kesiapan maju dan serah ke Modul 2

**Langkah**

1. Buka `/kelompok/{id}/kesiapan`. Tunjukkan checklist per anggota (pembimbing terpublikasi, MoM valid, LA tervalidasi, dokumen disetujui, similarity lolos).
2. Bila ada syarat yang belum terpenuhi, tunjukkan alasannya dan jumlah yang kurang (misalnya "MoM 1 dari 2").
3. Setelah semua hijau, buka menu **Seminar & Sidang → Pengajuan** di sisi mahasiswa. Gerbang pengajuan Modul 2 membaca status ini.

**Yang perlu disorot**

- Status **dihitung ulang setiap kali dibaca**, bukan disimpan. Bila Koordinator membatalkan MoM, kesiapan langsung berubah.
- Modul 2 membaca status lewat kontrak `ReadinessService`, tidak menyentuh tabel Modul 1. Ini batas tanggung jawab antara Kelompok 4 dan Kelompok 5.

**Momen kuat untuk demo:** Koordinator membatalkan satu MoM di `/validasi-mom` (alasan wajib), lalu muat ulang halaman kesiapan. Status kembali **belum siap**.

### Babak 10 — Komunikasi dan pemantauan

1. Tunjukkan lonceng **notifikasi** yang terisi sepanjang demo, dan lencana angka di menu sidebar.
2. **Koordinator** membuat pengumuman dengan lampiran PDF di `/kelola/pengumuman`. Pengumuman tampil di `/pengumuman` mahasiswa.
3. **Koordinator** membuka `/pemantauan-bimbingan`: kelompok yang tidak aktif bimbingan atau LA terlihat di sini.
4. **Beranda** (`/dashboard`) tiap aktor berisi ringkasan dan pekerjaan yang menunggu.

---

## 6. Analisis Mendalam

### 6.1 Arsitektur yang terlihat lewat demo

| Prinsip | Bukti di demo |
|---|---|
| **Modular monolith, features-first** ([ADR 0001](../adr/0001-modular-monolith-features-first.md)) | Setiap menu adalah satu fitur di `app/Modules/Modul1/Features/*` dengan rute, layanan, dan tampilannya sendiri |
| **Kontrak publik antarmodul** | Babak 9: Modul 2 membaca kesiapan lewat kontrak, bukan query langsung |
| **Konfigurasi sebagai data + snapshot** | Babak 2 → 4: aturan prodi disalin ke kelompok saat dibentuk |
| **Konsistensi di dua lapis** | Aturan dicek layanan (422/409), lalu dijaga lagi oleh constraint dan unique index basis data |
| **Kontrol konkurensi** | Klaim usulan judul memakai `FOR UPDATE`; satu usulan aktif per kelompok dijaga partial unique index |
| **Validasi berjenjang** | MoM, LA, dokumen, dan similarity melewati pembimbing lalu Koordinator |
| **Status turunan, bukan tersimpan** | Kesiapan maju dihitung ulang setiap dibaca |

### 6.2 Kode respons yang konsisten

Kesalahan aturan bisnis selalu dipetakan dengan pola yang sama, termasuk pelanggaran constraint basis data ([bootstrap/app.php](../../bootstrap/app.php)):

| Kode | Arti | Contoh di demo |
|---|---|---|
| **403** | Tidak berwenang | Mahasiswa membuka Kelola Akun; BAAF memutuskan kelayakan; membuka berkas kelompok lain |
| **404** | Tidak ada, atau keberadaannya tidak boleh dibocorkan | Membuka berkas dengan ID yang tidak ada |
| **409** | Bentrok dengan keadaan saat ini | Di luar jendela timeline; usulan sudah diambil dosen lain; dokumen sudah terkunci |
| **410** | Sudah tidak tersedia | Daftar kata sandi awal dibuka kedua kali |
| **422** | Isian tidak valid | Alasan kosong; berkas berformat salah; anggota belum Layak |

### 6.3 Mesin status utama

| Objek | Alur status |
|---|---|
| Pendaftaran TA | `draft` → diajukan → `needs_fix` ⟲ → Layak / Tidak layak |
| Usulan judul | `pending_lecturer` → diambil dosen → disetujui Koordinator (atau kembali ke `pending_lecturer`) / `rejected` |
| Pembimbing | ditetapkan (belum publik) → dipublikasikan → hanya diubah lewat pengajuan perubahan |
| Jadwal bimbingan | diajukan → dikonfirmasi / ditolak / usulan waktu lain → dibatalkan (sebelum dikonfirmasi) |
| MoM | diunggah → `pending_coordinator` (disetujui pembimbing) → `approved` (terkunci) / dikembalikan ⟲ / dibatalkan |
| LA mingguan | diunggah (tepat waktu / Terlambat) → disetujui pembimbing → divalidasi Koordinator / dikembalikan ⟲ / dibatalkan |
| Dokumen | `draft` → `pending_review` → `revision_needed` ⟲ / disetujui (→ `pending_coordinator` bila perlu validasi) → `approved` |
| Similarity | `pending` → Lolos / Gagal (boleh kirim ulang) |

### 6.4 Kekuatan yang layak ditonjolkan

1. **Jejak keputusan lengkap.** Pendaftaran menyimpan `decision_history`, pengajuan perubahan menyimpan riwayat penugasan lama, dan MoM yang dibatalkan tetap ada dengan alasannya.
2. **Alasan wajib di setiap penolakan.** Mahasiswa selalu tahu apa yang harus diperbaiki.
3. **Perbaikan terarah.** Saat *Perlu perbaikan*, hanya item yang ditandai yang bisa diubah.
4. **Fleksibel tetapi tercatat.** LA terlambat tetap diterima; similarity di atas batas tetap disimpan dengan peringatan.
5. **Akses bertahap.** Ruang kelompok tidak membuka fitur sebelum prasyaratnya terpenuhi, dan setiap menu terkunci menampilkan alasannya.

### 6.5 Hal yang perlu diwaspadai saat presentasi

| Hal | Penjelasan | Antisipasi |
|---|---|---|
| Halaman prototipe | `MODUL1_PROTOTYPE_PAGES=true` di lokal menampilkan halaman contoh untuk menu yang belum selesai | Jangan membuka menu yang tampil redup atau bergembok; jelaskan bahwa itu dimatikan di produksi |
| Jendela timeline | Bila kegiatan "Pendaftaran" sudah lewat, pendaftaran ditolak 409 | Periksa timeline sebelum demo |
| Batas 7 hari MoM | Tanggal sesi harus dalam 7 hari terakhir | Siapkan jadwal dengan tanggal hari demo |
| Rate limit login | 5 percobaan per menit per username + IP | Jangan berganti akun terlalu cepat dengan salah ketik |
| Notifikasi | Dikirim setelah transaksi selesai | Muat ulang halaman bila lencana belum berubah |
| Data dari babak sebelumnya | Setiap babak bergantung pada babak sebelumnya | Gunakan `UjiAlurModul1Seeder` sebagai cadangan |

---

## 7. Daftar Periksa Sebelum Demo

- [ ] `APP_KEY` sudah dibuat, aplikasi terbuka di `http://localhost:8001`
- [ ] Periode aktif ada, timeline memuat kegiatan "Pendaftaran" yang sedang berjalan
- [ ] Minimum MoM dan LA tahap pertama diatur kecil (misalnya 1) agar babak 9 bisa tercapai saat demo
- [ ] Dokumen wajib tahap pertama punya batas Turnitin/GenAI
- [ ] Empat jendela browser sudah login sebagai empat aktor
- [ ] Semua berkas PDF contoh dan berkas "palsu" sudah ada di satu folder
- [ ] Rencana cadangan `UjiAlurModul1Seeder` sudah dicoba

---

## 8. Versi Ringkas (20 menit)

| Menit | Babak |
|---|---|
| 0–2 | Pembukaan: diagram alur §2.2 |
| 2–5 | Babak 1 (impor akun + paksa ganti kata sandi) |
| 5–7 | Babak 2 (konfigurasi + snapshot) |
| 7–10 | Babak 3 (pendaftaran → Perlu perbaikan → Layak) |
| 10–12 | Data dari `UjiAlurModul1Seeder`: ceritakan babak 4–6, tunjukkan ruang kelompok tahap c |
| 12–15 | Babak 7 (LA) dan babak 8 (dokumen + similarity) |
| 15–18 | Babak 9 (kesiapan maju + pembatalan MoM) |
| 18–20 | Penutup: §6.1 dan tanya jawab |

---

## 9. Penutup

Kalimat penutup yang disarankan:

> Modul 1 membawa kelompok TA dari akun pertama sampai siap maju ke seminar/sidang, dengan setiap aturan prodi dijaga sistem dan setiap keputusan tercatat. Status kesiapan maju menjadi pintu masuk Modul 2 lewat kontrak yang stabil, sehingga kedua kelompok bisa bekerja terpisah tanpa saling merusak.
