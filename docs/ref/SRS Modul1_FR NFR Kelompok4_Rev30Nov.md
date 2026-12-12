DAFTAR ISI
 
**SOFTWARE REQUIREMENTS SPECIFICATION**
 
Functional & Non-Functional Requirements
 
**Modul 1 — Platform, Konfigurasi, dan Proses Pembimbingan**
 
Sistem Administrasi Tugas Akhir Paperless FITE
 
| **Disusun oleh** | : | Kelompok 4 (Tim A) |
| --- | --- | --- |
| **Modul** | : | Modul 1 (sub-modul M00–M05) |
| **Revisi** | : | Rev 30 November 2026 (PostgreSQL 17, ability token modul1:*, kontrak publik/internal, alur penguji) |
| **Dokumen acuan** | : | Pembagian Modul Pengembangan Sistem TA Paperless (final, revisi 1, 13 Nov 2026) sebagai penentu lingkup; Buku Pedoman Pelaksanaan TA S1IF, S1SI, dan S1TE; Hasil Requirement 2; ERD Modul 1 v1.7 (PostgreSQL 17); Keputusan Struktur Repo Modul 1 (30 Nov 2026); Perubahan Alur Penguji (27 Nov 2026) |
 
## Riwayat revisi
 
| Revisi | Tanggal | Ringkasan |
| --- | --- | --- |
| Rev24Nov | 24 Nov 2026 | REST API v1 + Sanctum; validasi Turnitin/GenAI oleh Koordinator TA |
| Rev26Nov | 26 Nov 2026 | Akun Koordinator TA terpisah per prodi; Ganti Peran dihapus; FR-M00-15 REST API v1 dan kontrak Modul 1; ERD v1.5 |
| **Rev30Nov** | 30 Nov 2026 | Database PostgreSQL 17 (NFR-19, 20, 23); ability token modul1:* / modul2:* (FR-M00-15); kontrak publik App\Contracts\Modul1 vs internal App\Modules\Modul1\Contracts dan pola Modules/<Modul>/Features/<Fitur> (2.2, NFR-23, NFR-24, Bagian 5); penguji disimpan Modul 1 dan ditulis Modul 2 lewat ExaminerAssignmentService (2.4, FR-M03-13, Bagian 5); users.active_team_id tidak dibuat (FR-M00-02); ERD v1.7 |
 
# 1. Pendahuluan
 
## 1.1 Tujuan dokumen
 
Dokumen ini menetapkan kebutuhan fungsional (FR) dan non-fungsional (NFR) untuk Modul 1 Sistem Administrasi Tugas Akhir (TA) Paperless FITE, yang dikerjakan Kelompok 4 (Tim A). Dokumen menjadi acuan bersama bagi tim pengembang, Tim B (Modul 2) sebagai pemakai antarmuka Modul 1, klien (Koordinator TA), serta dosen pengampu sebagai peninjau.
 
## 1.2 Ruang lingkup
 
Lingkup ditentukan oleh dokumen pembagian modul. Buku Pedoman TA S1IF, S1SI, dan S1TE dipakai untuk memastikan setiap kebutuhan sesuai aturan yang berlaku. Modul 1 mencakup fondasi sistem, keamanan dasar, konfigurasi prodi dan periode, serta seluruh proses sampai mahasiswa siap mengajukan seminar/sidang. Dokumen acuan (16 November 2026) menempatkan 57 fitur (41 Must, 16 Should) di enam sub-modul M00–M05. Berdasarkan keputusan tim, tujuh fitur dikeluarkan dari lingkup (F02.5, F05.8, F04.9, F05.2, audit trail terpusat F00.6, delegasi peran Koordinator, dan approval Kaprodi atas penetapan pembimbing F03.5), dan enam FR ditambahkan di luar dokumen acuan (FR-M00-13, FR-M00-14, FR-M03-10 s.d. FR-M03-13) untuk pengumuman, beranda, nama kelompok, ruang kelompok, serta menu Anak bimbingan/Anak penguji. Dokumen ini memuat 57 FR: 47 Must dan 10 Should (termasuk FR-M00-15 REST API v1 dan kontrak Modul 1, revisi 26 November 2026). Akun Koordinator TA dibuat khusus per prodi dan terpisah dari akun Dosen (revisi 26 November 2026). Revisi 30 November 2026 menetapkan database PostgreSQL 17, ability token modul1:*, pemisahan kontrak publik dan internal, serta penyimpanan data penguji di Modul 1. Tiga form resmi BAA (Template MoM TA, Template LA TAIF 2026/2027, dan Surat Pernyataan Siap Maju SEMPRO) diakomodasi pada M04 dan M05 (Bagian 2.7). Penambahan lingkup setelah Sprint 2 perlu disetujui klien dan dosen (Panduan 4.1). Use Case Diagram, Use Case Scenario, Use Case Specification, dan User Stories memakai ID FR dan use case yang sama dengan dokumen ini. Proses pengajuan ujian sampai kelulusan (M06–M12) merupakan lingkup Modul 2 dan hanya disebut di dokumen ini sebagai pemakai antarmuka.
 
# 2. Hasil Analisis Dokumen Acuan
 
Dokumen “Pembagian Modul TA Paperless Final” dianalisis untuk menentukan lingkup Tim A, hubungan dengan Modul 2, dan hal-hal yang perlu diperjelas sebelum kebutuhan ditulis. Ringkasan hasilnya sebagai berikut.
 
## 2.1 Ringkasan lingkup Modul 1
 
*Tabel 2.1 Sub-modul, jumlah fitur dalam lingkup, dan sebaran Must per sprint*
 
| **Sub-modul** | **Cakupan** | **Fitur** | **Must** | **Should** | **Must S4** | **Must S5** | **Must S6** |
| --- | --- | --- | --- | --- | --- | --- | --- |
| **M00** | Core Platform, Akses & Keamanan | 13 | 13 | 0 | 8 | 4 | 1 |
| **M01** | Konfigurasi Prodi & Periode | 8 | 7 | 1 | 3 | 3 | 1 |
| **M02** | Pendaftaran & Kelayakan | 4 | 4 | 0 | – | 4 | – |
| **M03** | Topik, Kelompok & Pembimbing | 12 | 7 | 5 | 5 | 1 | 1 |
| **M04** | Bimbingan, MoM & LA (Form Resmi) | 14 | 11 | 3 | – | 6 | 5 |
| **M05** | Dokumen Kerja & Pemeriksaan | 6 | 5 | 1 | – | 1 | 4 |
| **Total** |  | **57** | **47** | **10** | **16** | **19** | **12** |
 
## 2.2 Temuan analisis yang memengaruhi kebutuhan
 
Delapan temuan berikut menjadi dasar keputusan saat menulis FR dan NFR.
 
1. Modul 1 berbasis konfigurasi. Perbedaan pedoman S1IF, S1SI, dan S1TE (timeline, dokumen wajib, bobot, batas Turnitin dan GenAI, minimum bimbingan) diisi sebagai data di M01, bukan kode per prodi. Akibatnya, M01 harus siap lebih awal (3 Must di Sprint 4) dan banyak kriteria penerimaan di M02–M05 merujuk ke nilai konfigurasi, bukan angka tetap. Prinsip ini juga dijadikan NFR-22 agar dapat diukur.
 
2. Modul 1 adalah penyedia bagi Modul 2. Ketergantungan dibuat satu arah: Modul 2 memakai login, RBAC, proteksi akses, konfigurasi, data kelompok, layanan pengumuman berlampiran, notifikasi, dan layanan kesiapan maju dari Modul 1. Kedua modul berada dalam satu aplikasi Laravel (modular monolith, pola app/Modules/<Modul>/Features/<Fitur> yang disetujui Kelompok 5 pada 30 November 2026). Modul 2 mengakses Modul 1 hanya lewat kontrak publik App\Contracts\Modul1 (interface + DTO) sebagai jalur internal, dan REST API v1 dengan Laravel Sanctum (ability modul1:*) sebagai pembungkus untuk klien API (Panduan 4.1). Kontrak internal App\Modules\Modul1\Contracts hanya dipakai antar fitur Modul 1 dan tidak boleh dipakai Modul 2. Karena itu FR terkait diberi kriteria penerimaan tentang data yang dibaca Modul 2, dan kontraknya dirangkum di Bagian 5 serta dijaga oleh NFR-24 dan FR-M00-15.
 
3. Keamanan dinilai di Sprint 7 (Kriptografi). F00.11–F00.13 (hash kata sandi, enkripsi AES-256, proteksi akses) tidak boleh dipotong, sehingga kriteria penerimaannya dibuat sangat spesifik (algoritma, ambang, kode HTTP) agar mudah didemokan. Karena login memakai akun lokal, hash kata sandi diterapkan pada seluruh akun sehingga dapat didemokan langsung.
 
4. Sistem adalah wadah, bukan pemeriksa. Aktor mengunggah dokumen, aktor lain yang berwenang menurut pedoman memvalidasinya, dan dokumen dapat diunduh sesuai hak akses (Tabel 3.1). Sistem tidak membuat surat, tidak mengisi form, dan tidak menilai isi dokumen. Form resmi BAA (MoM, LA, Surat Pernyataan Siap Maju) hanya disediakan sebagai template DOC/DOCX untuk diunduh (Bagian 2.7); yang dihitung sistem hanya rekap keputusan aktor, misalnya jumlah MoM yang disetujui.
 
5. LA mingguan (Form LA resmi) adalah requirement langsung Koordinator TA dan menggantikan Laporan MoM Mingguan. F04.12–F04.14 tidak boleh dipotong dan memiliki matriks hak akses tersendiri yang wajib diperiksa di server (Tabel 3.2).
 
6. Definisi “bimbingan valid” dipakai lintas fitur (F04.3, F04.5, F05.9) dan menentukan gate F06.2 di Modul 2. Dokumen pembagian modul tidak mendefinisikannya; pedoman menetapkan minimum bimbingan per mahasiswa, dan MoM yang disetujui Pembimbing Utama dengan mahasiswa tercatat hadir dipakai sebagai buktinya.
 
7. Sprint 5 dan Sprint 6 adalah sprint terberat Kelompok 4 (19 dan 12 Must), sedangkan Sprint 4 memuat 16 Must karena pemetaan kelompok, usulan judul, penetapan pembimbing, ruang kelompok, dan REST API v1 dikerjakan lebih awal. Kandidat potong dari dokumen acuan (F04.7) ditandai di kolom Catatan, sehingga keputusan pemotongan dapat diambil tanpa menulis ulang kebutuhan.
 
8. Ada ketidaksesuaian jadwal: F01.7 (skala nilai) dijadwalkan Sprint 6, tetapi kontrak integrasi meminta data bobot, rubrik, dan skala nilai siap dibaca Modul 2 pada Sprint 5. Usulan penyelesaian: data skala nilai default per prodi disediakan lewat seeder sejak awal Sprint 5 agar dapat dibaca Modul 2, sedangkan halaman pengaturannya tetap Sprint 6. Usulan ini perlu disetujui Kelompok 5 sebelum Sprint 5.
 
## 2.3 Pendekatan usability
 
Pengguna Modul 1 beragam: mahasiswa yang banyak mengakses dari ponsel, dosen dengan waktu terbatas, Koordinator yang memantau banyak kelompok, dan BAAF yang mengelola akun pengguna (impor dan reset kata sandi) serta pengumuman berlampiran. Usability ditangani di dua tempat:
 
- Di FR: kriteria penerimaan memuat perilaku antarmuka yang konkret, misalnya simpan draf, pesan error yang menyebut batas yang berlaku, notifikasi yang langsung membuka objek terkait, ringkasan hasil impor per baris, menu yang langsung sesuai peran akun, dan tombol yang dinonaktifkan di luar jendela tahap disertai alasannya.
 
- Di NFR: delapan NFR usability dan aksesibilitas (NFR-10 sampai NFR-17) dengan metrik terukur, yaitu jumlah klik, tingkat keberhasilan tugas, skor SUS, evaluasi heuristik, lebar layar ponsel, dan skor Lighthouse.
 
Enam FR tambahan di luar dokumen acuan (FR-M00-13, FR-M00-14, FR-M03-10 s.d. FR-M03-13) ditandai “Tambahan” dan tetap memerlukan persetujuan klien dan dosen karena perubahan lingkup setelah Sprint 2 (Panduan bagian 4.1).
 
## 2.4 Di luar lingkup Modul 1
 
| **Item** | **Keterangan** |
| --- | --- |
| **M06–M12 dan F00.9** | Lingkup Tim B (Modul 2). Pembagian Modul menempatkan tanda tangan digital dan QR verifikasi (F00.9) di Modul 2; keputusan tim menyatakan sistem tidak memiliki tanda tangan digital, sehingga perlu dikonfirmasi ulang dengan Kelompok 5 (Bagian 5). |
| **F01.8, F01.9, F05.6** | Fitur khusus S1SI yang ditunda: jalur Penelitian Independen/PLK, konvensi penamaan TASI, dan cek indikasi AI. Dikerjakan hanya bila waktu tersisa setelah semua Must selesai. |
| Notifikasi dan pengiriman kata sandi lewat email | Di luar lingkup. Semua notifikasi in-app (lonceng di header). Sistem tidak mengirim email: username dan kata sandi awal atau sementara diberikan langsung oleh BAAF kepada pemilik akun. |
| **F02.5 (FR-M02-05)** | Tarik data sks/IPK dari sistem akademik: dikeluarkan karena tidak ada API. sks/IPK diisi manual dengan bukti. |
| **F05.8 (FR-M05-07) dan proses cek similarity** | Pemeriksaan Turnitin dilakukan perpustakaan di luar sistem. Sistem hanya menerima hasilnya melalui FR-M05-04. |
| Integrasi login dengan akun kampus (Kurikulum IT Del/CIS) | Tidak ada integrasi dengan CIS. Login memakai akun lokal yang dibuat BAAF lewat impor Excel (FR-M00-01, FR-M00-03). Tampilan CIS (mis. tabel Anak Wali) hanya dipakai sebagai acuan desain antarmuka. Integrasi tetap menjadi pengembangan lanjutan (Plan B) bila akses SDI disetujui. |
| F05.2 (FR-M05-02) Riwayat versi dokumen | Dikeluarkan. Unggahan ulang menggantikan file aktif; versi sebelumnya disimpan sistem tetapi tidak ditampilkan. |
| F04.9 (FR-M04-09) Komentar dosen pada MoM | Dikeluarkan. Pembimbing hanya melihat MoM. |
| Balasan diskusi dan thread umum kelompok (bagian F04.13) | Dikeluarkan. F04.13 hanya mencakup feedback Koordinator TA pada LA mingguan. |
| Audit trail terpusat (F00.6), termasuk halaman tampilannya | Dikeluarkan. Riwayat keputusan approval tetap tersimpan pada data fitur masing-masing (pelaku, waktu, catatan). FR-M00-06 sengaja kosong. |
| Pemilihan topik dari daftar dan pembentukan kelompok oleh mahasiswa | Dikeluarkan. Kelompok ditentukan Koordinator TA (FR-M03-02); kelompok mengunggah usulan judul (FR-M03-03). |
| Reset kata sandi oleh BAAF | Diizinkan. BAAF me-reset kata sandi lewat halaman Kelola Akun setelah memverifikasi identitas pemilik akun (FR-M00-03); pengguna dapat mengganti kata sandi sementara di menu Profil (FR-M00-01). |
| Registrasi akun mandiri dan reset kata sandi mandiri lewat tautan email | Dikeluarkan. Halaman awal sistem hanya menyediakan Login, tanpa fitur Lupa Password. Akun dibuat lewat seeder (BAAF, Koordinator TA) dan impor Excel oleh BAAF. Pengguna yang lupa kata sandi menghubungi BAAF untuk di-reset setelah verifikasi identitas. |
| Approval Kaprodi atas penetapan pembimbing (F03.5) | Dikeluarkan. Pilihan dosen divalidasi Koordinator TA lalu dipublikasikan; Kaprodi bukan aktor Modul 1. FR-M03-05 sengaja kosong. Pedoman S1TE 2.6.3 butir 3 menyebut persetujuan Kaprodi, sehingga perlu dikonfirmasi ke Koordinator S1TE. |
| Delegasi peran Koordinator (F00.10) | Dikeluarkan karena Koordinator TA berganti setiap tahun. Pergantian dilakukan BAAF dengan menonaktifkan akun Koordinator prodi lama dan membuat akun baru lewat Kelola Akun (FR-M00-03). FR-M00-09 sengaja kosong. |
| Generate surat dan tanda tangan digital | Di luar lingkup. Sistem tidak membuat surat, tidak mengisi form, dan tidak memiliki tanda tangan digital. BAAF atau Koordinator mengunggah PDF surat (mis. SK) yang sudah ditandatangani di luar sistem sebagai lampiran pengumuman (FR-M00-08, FR-M00-13); ekspor SK hanya berisi data. Form resmi MoM dan LA diunduh sebagai template lalu diunggah terisi; persetujuan Pembimbing Utama atas MoM/LA dan persetujuan Koordinator atas formulir bimbingan tercatat di sistem (nama dan waktu). |
| Penetapan dosen penguji per kelompok **(Diubah 30 Nov 2026)** | Penetapan penguji adalah lingkup Modul 2 (Kelompok 5, F07.1): Koordinator TA memilih dan menginput nama Penguji 1/2 di Modul 2. Data penugasan disimpan di tabel Modul 1 (group_lecturers, peran examiner_1/examiner_2) dan ditulis Modul 2 hanya lewat kontrak ExaminerAssignmentService. Modul 1 menyediakan daftar calon penguji, menu Anak penguji (FR-M03-13, baca saja), dan membatasi akses penguji ke ruang kelompok (judul, dokumen, jadwal sidang). Poin koordinasi di Bagian 5. |
 
## 2.5 Penyelarasan dengan Pedoman TA tiga prodi
 
Ketiga buku pedoman (S1IF, S1SI, S1TE) dibaca untuk memastikan setiap FR Modul 1 sesuai aturan yang berlaku. Hasilnya: proses TA ketiga prodi pada dasarnya sama, yang berbeda adalah nilai-nilainya (sejalan dengan Hasil Requirement 2, butir 5). Perbedaan diakomodasi sebagai data konfigurasi di M01 dan menjadi data awal (seed), bukan fitur baru. Lingkup tetap mengikuti dokumen pembagian modul; pedoman hanya dipakai untuk mempertajam kriteria penerimaan fitur yang sudah ada.
 
*Tabel 2.2 Perbedaan pedoman antarprodi yang diakomodasi Modul 1*
 
| **Aspek** | **S1IF** | **S1SI** | **S1TE** | **Diakomodasi di** |
| --- | --- | --- | --- | --- |
| **Syarat peserta TA** | ≥ 90% sks semester 3–6 (73 sks) dan lulus 90% min. C; IPK ≥ 2,00; Perilaku ≥ C; TOEFL ≥ 475 | 78 sks diambil / 70 sks lulus; IPK ≥ 2,00; Perilaku ≥ C; TOEFL ≥ 470 | ≥ 110 sks; nilai D ≤ 10%; Metodologi Penelitian; KP selesai; TA di KRS | FR-M01-05 |
| **Kelompok** | Perorangan atau berkelompok (strategi lewat Surat Edaran) | Maks. 3 mahasiswa | Maks. 3 mahasiswa (Capstone) | FR-M01-01, FR-M03-02 |
| **Sumber topik** | Mahasiswa mengusulkan (short proposal) atau memilih topik GBK | Mahasiswa mengusulkan atau melamar topik yang dipublikasikan GBK | Dosen/mahasiswa usulkan ke Koordinator → Koordinator publikasi daftar → mahasiswa memilih dari daftar | FR-M03-02 s.d. FR-M03-04 (kelompok ditetapkan Koordinator; judul diunggah kelompok dan dipilih dosen) |
| **Pembimbing** | 1 utama (+1 pendamping) | 1 utama (+1 pendamping) | Tunggal, atau utama + pendamping; maks. 10 mahasiswa per dosen | FR-M03-04, FR-M03-06 |
| **Penetapan pembimbing** | Koordinator menetapkan dan memublikasikan | Koordinator; Dekan menerbitkan surat penugasan | Dekan atas usulan Kaprodi; Kaprodi menyetujui | FR-M01-02, FR-M03-05, FR-M03-07 |
| **Minimum bimbingan** | 8 kali per semester | 8 kali per semester | 10 kali per fase (per mahasiswa) | FR-M01-01, FR-M04-05 |
| **Dokumentasi bimbingan** | Lapor periodik ke pembimbing | Lapor periodik ke pembimbing | Log aktivitas bulanan dan lembar konsultasi (diunggah sebagai file) | FR-M04-02, FR-M04-06, FR-M04-07 |
| **Lini masa** | 22 minggu; jendela Normal dan Tambahan | 22 minggu; Normal dan Tambahan | Minggu 0–22; Normal dan Toleransi | FR-M01-03 |
| **Tahapan asesmen** | Sem. Proposal, Sem. TA-I, Sem. Hasil, Sidang TA-II | Sama dengan IF | Sem. Proposal, Sidang TA I, Pra-Sidang, Sidang TA II | FR-M01-02 |
| **Dokumen per tahap** | Tabel 7 | Tabel 9 (video per kelompok/mahasiswa) | Tabel 15 (dokumen proyek per kelompok, skripsi per mahasiswa) | FR-M01-04, FR-M05-01 |
| **Batas similarity** | Proposal 20%, Laporan 15%, Artikel 15% | Sama dengan IF; + deteksi AI ≤ 20% (ditunda) | 20% untuk ketiganya | FR-M01-04, FR-M05-04 |
| **Bobot nilai** | Adm. 15%, Seminar/Sidang 40%, Pembimbingan 45% | Adm. 10%, 2 × 25%, Pembimbingan 40% | Sidang 50% (35/35/30), Pembimbingan 40%, Adm. 10% | FR-M01-06 |
| **Skala dan klasifikasi** | A–E; min. BC; maks. AB bila jendela tambahan | Sama; klasifikasi Minor/Mayor | Lulus, Lulus Bersyarat, Sidang Ulang, Tidak Lulus | FR-M01-07 |
 
## 2.6 Isi pedoman yang berada di luar lingkup Kelompok 4
 
Bagian pedoman berikut tidak dijadikan FR Modul 1, sesuai pembagian modul. Bagian ini dicatat agar tidak terlewat oleh Tim B atau keputusan lingkup berikutnya.
 
| **Isi pedoman** | **Ditangani oleh / status** |
| --- | --- |
| Penjadwalan seminar/sidang, penetapan penguji, kuota penguji (TE Tabel 3), Formulir 3–9 (daftar hadir, lembar masukan, kelayakan maju, hasil sidang, penilaian, exit clearance) | Modul 2 (M06–M08); data penugasan penguji disimpan Modul 1 lewat kontrak (Bagian 5) |
| Penilaian, revisi pasca sidang, nilai akhir, artefak akhir, Surat Tanda Selesai Sidang, SKLTA | Modul 2 (M09–M11); surat diunggah sebagai lampiran pengumuman (FR-M00-08, FR-M00-13) |
| Jalur Penelitian Independen/PLK dan TA Berbasis Mitra (SI Bab 3) | Ditunda (F01.8) / tidak ada di daftar fitur |
| Topik dari Pusat Penelitian (IF 2.7) dan aturan homebase pembimbing ke-2 GBK | Tidak ada di daftar fitur; cukup dicatat sebagai topik biasa |
| TA non-skripsi S1IF (penelitian/magang riset, BGI, GARUDA ACE; IF Bab 1) | Tidak ada di daftar fitur; tetap mengikuti artefak dan penilaian reguler |
| Batas waktu judul (3 semester + 1 tambahan; tiap fase maks. 2 semester) dan aturan mengulang TA | Tidak ada di daftar fitur; keputusan Dewan Penguji/Prodi |
| Asisten Akademik (IF), Teaching Assistant (SI), Sekretariat TA (TE) | Tidak ada aktor ini di pembagian modul |
| Konstruksi dokumen, etika, jumlah dan usia referensi (Bab 4–5) | Diperiksa manusia (pembimbing/penguji), bukan sistem |
| Format dan template milestone serta formulir S1TE (B100–B700, Formulir 1–9) dan template surat/formulir prodi lain | Tidak dibuat sistem; disiapkan aktor di luar sistem lalu diunggah sebagai file |
 
## 2.7 Form resmi BAA yang diakomodasi
 
Tim memakai tiga form resmi BAA (folder FORM, Sistem Informasi TA FITE). Keputusan tim: sistem hanya menyediakan tombol unduh template DOC/DOCX sesuai form resmi; mahasiswa mengisi atau menyunting di komputer, lalu mengunggah kembali file yang sudah diisi sesuai tujuan submit-nya. Sistem tidak membuat PDF yang sudah terisi data. Tanda tangan “Menyetujui” pada form diganti persetujuan di sistem (nama dan waktu). Sesuai konfirmasi klien (24 November 2026), syarat Turnitin dan GenAI pada Surat Pernyataan Siap Maju divalidasi langsung oleh Koordinator TA di Modul 1; Dosen Pembimbing cukup mengetahui hasilnya.
 
*Tabel 2.3 Form resmi BAA, pengisi, penyetuju, dan posisinya dalam alur TA*
 
| **Form** | **Isi utama** | **Diisi / diunggah** | **Disetujui** | **Kapan dan FR** |
| --- | --- | --- | --- | --- |
| Template MoM TA 2026 (11S4093 Minutes of Meeting) | Kelompok TAIF-2026/2027-XX, #sekuens, hari/tanggal, waktu, tempat; peserta rapat (anggota NIM–nama, narasumber dosen pembimbing); topik diskusi 1–5; catatan 1–3; rencana tindak lanjut 1–3; Dilaporkan oleh / Menyetujui | Anggota kelompok (satu mewakili), setelah setiap sesi bimbingan | Pembimbing Utama (Setujui/Kembalikan); Koordinator melihat dan dapat membatalkan | Fase bimbingan, setelah pembimbing dipublikasikan. FR-M04-02 s.d. FR-M04-05, FR-M04-10 |
| Template LA TAIF 2026/2027 (Laporan Kegiatan TA) | Kode kelompok, anggota, judul/topik, perioda (minggu ke-, tanggal); rincian kegiatan mingguan (tanggal, kegiatan, hasil, dokumentasi); kesimpulan; Dilaporkan oleh / Menyetujui; No. Form LA | Anggota kelompok, satu LA per kelompok per minggu | Pembimbing Utama; Koordinator memberi feedback, memantau, dan dapat membatalkan | Setiap minggu sepanjang fase bimbingan; menggantikan Laporan MoM Mingguan. FR-M04-06, FR-M04-08, FR-M04-12 s.d. FR-M04-15 |
| Surat Pernyataan Siap Maju SEMPRO 2026/2027 (SEMPRO-00-SPM-2627) | Identitas kelompok, judul, anggota; 6 syarat Ya/Tidak (Bab 1–3; ≥ 16 rujukan IEEE; ≥ 7 paper bereputasi; Turnitin ≤ 20%; GenAI ≤ 10%, keduanya sudah divalidasi Koordinator TA di Modul 1; sertifikat TOEFL); mode pelaksanaan; keputusan SIAP/TIDAK SIAP; tanda tangan Pembimbing dan Pendamping | Dosen Pembimbing di Modul 2 (F06.3); data disediakan Modul 1 | Dosen Pembimbing (dan Pendamping bila ada) di Modul 2 | Akhir Modul 1, sebelum pengajuan Seminar Proposal. Data: FR-M05-04, FR-M05-08, FR-M01-04, FR-M04-05 |
 
# 3. Functional Requirements
 
Bagian ini memuat 57 FR (47 Must, 10 Should): 51 FR untuk fitur Modul 1 dalam dokumen acuan dan 6 FR tambahan di luar dokumen acuan (FR-M00-13, FR-M00-14, FR-M03-10 s.d. FR-M03-13, ditandai “Tambahan”). FR yang disesuaikan dengan form resmi BAA ditandai “Diubah (form resmi)”. Perubahan revisi 26 November 2026 (akun Koordinator terpisah, REST API v1 + kontrak, ERD v1.5) ditandai “Diubah (26 Nov 2026)” atau “Baru (26 Nov 2026)”, dan perubahan revisi 30 November 2026 (PostgreSQL 17, ability token modul1:*, kontrak publik/internal, alur penguji) ditandai “Diubah (30 Nov 2026)” di kolom ID FR. ID FR tidak diurutkan ulang; FR-M00-06, FR-M00-09, FR-M02-05, FR-M03-05, FR-M04-09, FR-M05-02, dan FR-M05-07 sengaja kosong karena fiturnya dikeluarkan dari lingkup (Bagian 2.4). FR dikelompokkan per sub-modul.
 
Setiap FR ditulis dalam format: ID dan label, pernyataan kebutuhan, aktor, prioritas, kriteria penerimaan (Given–When–Then), dan catatan/asumsi.
 
## 3.1 M00 — Core Platform, Akses & Keamanan
 
### FR-M00-01 — Fitur F00.1 · Sprint S4 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus menyediakan login dengan akun lokal (username dan kata sandi yang dikelola sistem TA, sesi Laravel Fortify). Setiap akun memiliki satu peran global; Koordinator TA login dengan akun khusus prodinya, terpisah dari akun Dosen. Sebelum login, halaman awal hanya menampilkan formulir Login tanpa registrasi dan tanpa fitur Lupa Password. Pengguna yang sudah login dapat melihat profilnya dan mengubah kata sandinya sendiri hanya melalui menu Profil dengan memasukkan kata sandi lama dan kata sandi baru.
 
**Aktor:** Semua · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* akun aktif, *When* login dengan username dan kata sandi benar, *Then* Beranda tampil sesuai peran akun (Mahasiswa, Dosen, Koordinator TA prodi, atau BAAF)
 
- **AC2 (Gagal):** *Given* username/kata sandi salah atau akun nonaktif, *When* menekan Masuk, *Then* login ditolak dengan pesan yang sesuai
 
- **AC3 (Sukses):** *Given* pengguna belum login, *When* membuka sistem atau URL terlindungi, *Then* hanya halaman Login tampil (tanpa registrasi/Lupa Password, ada teks “Hubungi BAAF”)
 
- **AC4 (Sukses):** *Given* pengguna di Profil > Ubah Kata Sandi, *When* mengisi kata sandi lama benar dan kata sandi baru valid, *Then* kata sandi berganti dan sesi lain diakhiri
 
- **AC5 (Gagal):** *Given* kata sandi lama salah atau kata sandi baru tidak valid, *When* menyimpan, *Then* ditolak dengan alasannya
 
- **AC6 (Sukses):** *Given* login memakai kata sandi awal/hasil reset, *When* Beranda tampil, *Then* muncul pengingat ganti kata sandi, tanpa pengalihan paksa
 
- **AC7 (Sukses):** *Given* orang yang sama memiliki akun Dosen dan akun Koordinator S1IF, *When* login dengan akun Koordinator, *Then* hanya menu Koordinator S1IF tampil; tidak ada pemilih peran
 
**Catatan / Asumsi:** Keputusan tim 26 Nov 2026: tidak ada peran aktif yang dipilih setelah login karena akun Koordinator TA terpisah dari akun Dosen. Akses REST API v1 memakai token Sanctum (FR-M00-15). **Use case terkait:** UC-M00-01 Login; UC-M00-02 Verifikasi Username & Kata Sandi (include/extend); UC-M00-04 Logout; UC-M00-18 Lihat Profil Akun; UC-M00-19 Ubah Kata Sandi.
 
### FR-M00-02 — Fitur F00.2 · Sprint S4 · Diubah (26 Nov 2026; 30 Nov 2026)
 
**Pernyataan:** Sistem harus menerapkan RBAC berbasis akun: setiap akun memiliki satu peran global (Mahasiswa, Dosen, Koordinator TA, atau BAAF); Koordinator TA memakai akun khusus per prodi yang terpisah dari akun Dosen; peran Pembimbing/Penguji melekat pada TA (kelompok) tertentu untuk akun Dosen, bukan berlaku global. Tidak ada fitur Ganti Peran.
 
**Aktor:** Semua · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* akun Koordinator TA S1IF, *When* login, *Then* menu dan data Koordinator S1IF tampil, tanpa menu Anak bimbingan dan tanpa dropdown peran
 
- **AC2 (Sukses):** *Given* dosen Pembimbing TAIF-1 dan Penguji TAIF-2, *When* membuka kedua kelompok, *Then* akses mengikuti perannya di tiap kelompok
 
- **AC3 (Otorisasi):** *Given* pengguna tanpa peran di kelompok atau halaman tujuan, *When* membuka URL-nya langsung, *Then* HTTP 403
 
- **AC4 (Otorisasi):** *Given* akun Dosen milik orang yang juga punya akun Koordinator, *When* membuka URL halaman Koordinator, *Then* HTTP 403
 
- **AC5 (Otorisasi):** *Given* akun Koordinator TA S1IF, *When* membuka atau mengubah data prodi S1SI, *Then* HTTP 403
 
**Catatan / Asumsi:** Keputusan tim 26 Nov 2026: akun Koordinator TA tidak lagi merangkap akun Dosen; satu orang boleh memiliki akun Dosen dan akun Koordinator dengan username berbeda. Ganti Peran (UC-M00-05, sebelumnya AC1 dan AC4 FR ini) dihapus. Satu dosen boleh menjadi Pembimbing di satu kelompok dan Penguji di kelompok lain, tetapi tidak memegang dua peran aktif di kelompok yang sama (BR-33, FR-M03-13). **Antarmuka integrasi:** Modul 2 memakai login, peran (spatie/laravel-permission dengan team = prodi untuk akun Koordinator), Policy/Gate, dan kontrak publik App\Contracts\Modul1 yang sama (siap Sprint 4). **Keputusan (30 Nov 2026):** kolom users.active_team_id dibuat untuk Ganti Peran dan tidak dibutuhkan lagi. Kolom ini tidak dibuat di migrasi Sequelize dan dihapus dari ERD pada v1.8. **Use case terkait:** UC-M00-06 Periksa Otorisasi.
 
### FR-M00-03 — Fitur F00.3 · Sprint S4 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus memungkinkan BAAF mengimpor data pengguna (Mahasiswa serta Dosen yang akan berperan sebagai Pembimbing atau Penguji) dari file Excel sehingga akun lokal dibuat otomatis; menambah, mengubah, dan menonaktifkan akun beserta satu peran globalnya, termasuk akun khusus Koordinator TA per prodi; dan me-reset kata sandi setelah memverifikasi identitas pemilik akun. Kata sandi awal dan sementara dibuat acak oleh sistem dan diserahkan BAAF langsung kepada pemilik akun; sistem tidak mengirim email. Akun awal BAAF dan akun Koordinator TA setiap prodi, serta akun contoh semua aktor untuk demo, dibuat lewat seeder.
 
**Aktor:** BAAF · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* file Excel 500 baris valid, *When* BAAF menekan Impor, *Then* 500 akun dibuat ≤ 60 detik, ringkasan tampil, dan daftar kata sandi awal dapat diunduh satu kali
 
- **AC2 (Gagal):** *Given* ada baris tidak valid atau username ganda, *When* file diimpor, *Then* baris itu ditolak dengan nomor dan alasan; baris valid tetap tersimpan
 
- **AC3 (Sukses):** *Given* identitas pemilik akun sudah diverifikasi, *When* BAAF me-reset kata sandi, *Then* kata sandi lama tidak berlaku dan kata sandi sementara tampil sekali di layar BAAF untuk diserahkan
 
- **AC4 (Gagal):** *Given* kotak verifikasi identitas belum dicentang, *When* BAAF menekan Reset, *Then* ditolak: “Verifikasi identitas wajib dilakukan”
 
- **AC5 (Keamanan):** *Given* daftar kata sandi awal sudah diunduh atau layar reset sudah ditutup, *When* BAAF mencoba melihatnya lagi, *Then* kata sandi tidak dapat ditampilkan ulang (hanya hash yang tersimpan)
 
- **AC6 (Otorisasi):** *Given* pengguna selain BAAF, *When* membuka Kelola Akun, Impor, atau Reset, *Then* HTTP 403
 
- **AC7 (Sukses):** *Given* aplikasi baru dipasang, *When* seeder dijalankan, *Then* akun awal BAAF dan satu akun Koordinator TA per prodi tersedia (plus akun contoh di demo)
 
- **AC8 (Sukses):** *Given* Koordinator S1IF berganti, *When* BAAF menonaktifkan akun Koordinator S1IF lama lalu membuat akun baru, *Then* pemilik baru mendapat akses Koordinator S1IF; riwayat keputusan tetap atas akun lama
 
- **AC9 (Gagal):** *Given* S1IF sudah punya akun Koordinator aktif, atau BAAF menambahkan peran Koordinator ke akun Dosen, *When* menyimpan, *Then* ditolak: “Satu akun Koordinator aktif per prodi; buat akun terpisah”
 
**Catatan / Asumsi:** **Perlu konfirmasi:** pengelolaan akun, impor, dan reset kata sandi dipegang BAAF, berbeda dengan teks F00.3 di Pembagian Modul (Koordinator memasukkan data). **Aturan:** kolom peran di Excel: Mahasiswa, Dosen Pembimbing, atau Dosen Penguji; Dosen disimpan dengan peran global Dosen dan peran Pembimbing/Penguji per kelompok diberikan lewat FR-M03-04 dan Modul 2 (FR-M00-02). Akun Koordinator TA tidak dibuat lewat impor; dibuat seeder atau form Tambah Akun BAAF. **Asumsi:** maksimal satu akun Koordinator TA aktif per prodi (“biasanya 1 Koordinator per prodi”), dijaga constraint basis data. Verifikasi identitas dilakukan tatap muka (KTM/KTP/kartu pegawai), dan BAAF membagikan daftar kata sandi awal secara langsung atau lewat jalur resmi prodi. Template impor tidak memuat kolom email. Akun contoh demo tidak dibuat di produksi. **Catatan:** template impor memuat kolom opsional “kelas” (mis. 13IF1) yang ditampilkan di Profil dan tidak ditimpa nama kelompok (FR-M03-10). Daftar kata sandi awal disimpan sementara lalu dihapus setelah diunduh (ERD v1.5 C15). **Use case terkait:** UC-M00-11 Kelola Akun Pengguna; UC-M00-12 Impor Data Pengguna dari Excel; UC-M00-20 Reset Kata Sandi Pengguna; UC-M00-21 Konfirmasi Verifikasi Identitas (include/extend).
 
### FR-M00-04 — Fitur F00.4 · Sprint S4 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus menyediakan pengelolaan master data: prodi, periode akademik, dan kalender semester oleh Koordinator; ruangan oleh BAAF. Data dosen dikelola lewat FR-M00-03.
 
**Aktor:** KOOR, BAAF · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator mengisi periode S1IF, *When* menyimpan dan mengaktifkan, *Then* periode aktif dan menjadi acuan timeline
 
- **AC2 (Sukses):** *Given* BAAF mengisi data ruangan, *When* menyimpan, *Then* ruangan tersedia untuk penjadwalan Modul 2
 
- **AC3 (Gagal):** *Given* prodi sudah punya periode aktif atau data sudah dipakai, *When* mengaktifkan periode lain atau menghapus data, *Then* ditolak (hanya satu periode aktif; data terpakai hanya bisa dinonaktifkan)
 
- **AC4 (Otorisasi):** *Given* Koordinator di data ruangan atau BAAF di data periode, *When* mengubah data, *Then* HTTP 403 (hanya melihat)
 
**Catatan / Asumsi:** Entitas Prodi dan Periode termasuk skema data bersama dengan Kelompok 5 (disepakati akhir Sprint 3). Pembimbing Pendamping dari institusi mitra (IF/SI 2.2; TE 2.2.2 butir 5) dibuatkan akun lokal Dosen oleh BAAF (FR-M00-03). **Perlu konfirmasi:** Prodi adalah data lintas prodi, sedangkan akun Koordinator TA terikat pada satu prodi. Usulan: prodi baru ditambahkan lewat seeder/deployment; Koordinator hanya mengelola periode dan kalender prodinya. Rancangan route API menggabungkan kalender semester ke timeline sebagai kegiatan “Info” (ERD v1.5). **Use case terkait:** UC-M00-13 Kelola Master Data (Prodi, Periode, Kalender); UC-M00-14 Kelola Data Ruangan.
 
### FR-M00-05 — Fitur F00.5 · Sprint S5 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus menyediakan penyimpanan file terpusat dengan versi, sehingga dokumen yang diunggah satu aktor dapat diunduh aktor lain sesuai hak akses (Tabel 3.1).
 
**Aktor:** Semua · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* mahasiswa mengunggah dokumen, *When* unggahan selesai, *Then* file tersimpan dengan metadata (pengunggah, kelompok, tahap, versi, waktu)
 
- **AC2 (Sukses):** *Given* dokumen yang sama diunggah ulang, *When* disimpan, *Then* file baru menjadi aktif; versi lama tidak ditampilkan
 
- **AC3 (Sukses):** *Given* pengguna berhak menurut Tabel 3.1, *When* menekan Unduh, *Then* file terunduh lewat signed URL sementara
 
- **AC4 (Otorisasi):** *Given* pengguna tidak berhak atau signed URL kedaluwarsa, *When* membuka tautan, *Then* HTTP 403
 
- **AC5 (Keamanan):** *Given* file tersimpan dengan checksum SHA-256, *When* isi file berubah lalu diunduh, *Then* unduhan ditolak karena checksum tidak cocok
 
**Catatan / Asumsi:** Layanan bersama; dipakai Modul 2 (siap Sprint 5), termasuk akses Penguji ke berkas sidang (F08.1). Teknis: Laravel Filesystem disk lokal privat + signed URL sementara. Hak unduh diputuskan lewat resolver yang didaftarkan setiap fitur pemilik file, karena ERD memakai FK file_id biasa (bukan polimorfik). **Asumsi:** masa berlaku signed URL 5 menit. Sistem tidak membuat, mengisi, atau memeriksa isi dokumen. **Catatan:** riwayat versi dokumen tidak ditampilkan kepada pengguna (F05.2 di luar lingkup). Checksum SHA-256 disimpan untuk setiap file (ERD v1.5 C16); verifikasi saat unduh adalah ASUMSI. **Use case terkait:** UC-M00-10 Unduh Dokumen.
 
### FR-M00-07 — Fitur F00.7 · Sprint S5
 
**Pernyataan:** Sistem harus mengirim notifikasi in-app untuk permintaan approval, tenggat yang mendekat, dan hasil keputusan.
 
**Aktor:** Semua · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* terjadi permintaan approval, tenggat H-1, keputusan, atau feedback, *When* peristiwa tercatat, *Then* notifikasi tampil ≤ 60 detik dan lonceng menunjukkan jumlah belum dibaca
 
- **AC2 (Sukses):** *Given* pengguna mengklik notifikasi atau “Tandai semua dibaca”, *When* halaman dibuka, *Then* pengguna menuju objek terkait dan penghitung berkurang/menjadi 0
 
- **AC3 (Otorisasi):** *Given* notifikasi milik pengguna lain, *When* dibuka lewat URL, *Then* HTTP 403
 
**Catatan / Asumsi:** Semua notifikasi in-app; sistem tidak mengirim email. Layanan bersama; dipakai Modul 2 (siap Sprint 5). **Ketergantungan:** notifikasi yang disebut FR Sprint 4 (FR-M03-02, FR-M03-03, FR-M03-04) dicatat sebagai event sejak Sprint 4 dan baru tampil setelah FR ini selesai di Sprint 5; kriteria notifikasi FR tersebut diverifikasi di Sprint 5. **Asumsi:** notifikasi diakses lewat ikon lonceng di header, bukan bagian Beranda. **Use case terkait:** UC-M00-07 Lihat Notifikasi; UC-M00-08 Tandai Semua Dibaca (include/extend).
 
### FR-M00-08 — Fitur F00.8 · Sprint S5
 
**Pernyataan:** Sistem harus memungkinkan BAAF dan Koordinator TA melampirkan PDF surat resmi yang sudah disusun dan ditandatangani di luar sistem (SK, berita acara, surat, formulir) pada pengumuman (FR-M00-13), sehingga pengguna sesuai target pengumuman dapat membaca dan mengunduhnya. Tidak ada menu Surat Saya dan sistem tidak membuat surat.
 
**Aktor:** BAAF, KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* BAAF melampirkan PDF SK pada pengumuman, *When* menekan Terbitkan, *Then* lampiran dapat diunduh pengguna sesuai target
 
- **AC2 (Gagal):** *Given* lampiran bukan PDF atau > 10 MB, *When* diunggah, *Then* ditolak dengan pesan tipe/ukuran
 
- **AC3 (Sukses):** *Given* lampiran terbit salah, *When* pembuat menggantinya, *Then* pengguna hanya melihat lampiran terbaru
 
- **AC4 (Otorisasi):** *Given* Mahasiswa/Dosen atau pengguna di luar target, *When* mengunggah atau membuka lampiran, *Then* HTTP 403
 
**Catatan / Asumsi:** Surat resmi diunggah sebagai lampiran PDF pengumuman (pola pengumuman CIS); sistem tidak membuat surat. **Perlu konfirmasi:** jenis surat yang diunggah BAAF dan Koordinator, dicocokkan dengan Pedoman TA FITE. **Koordinasi Kelompok 5:** SK Penguji, berita acara, dan surat kelulusan dari Modul 2 memakai mekanisme yang sama (kontrak publik AnnouncementService). **Use case terkait:** UC-M00-10 Unduh Dokumen; UC-M00-25 Lampirkan Surat Resmi (PDF); UC-M03-09 Publikasikan SK Pembimbing.
 
### FR-M00-10 — Fitur F00.11 · Sprint S4
 
**Pernyataan:** Sistem harus mengamankan akun: kata sandi disimpan dalam bentuk hash dan memenuhi kebijakan minimum, sesi diregenerasi saat login, logout menghapus sesi, dan percobaan login dibatasi.
 
**Aktor:** Semua · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Keamanan):** *Given* kata sandi dibuat, diubah, atau di-reset, *When* disimpan, *Then* tersimpan sebagai hash bcrypt
 
- **AC2 (Gagal):** *Given* kata sandi < 8 karakter atau tanpa huruf dan angka, *When* disimpan, *Then* ditolak dengan syarat kata sandi
 
- **AC3 (Gagal):** *Given* 5 login gagal dalam 1 menit (username dan IP sama), *When* percobaan ke-6, *Then* login diblokir 60 detik
 
- **AC4 (Keamanan):** *Given* login berhasil atau pengguna logout, *When* sesi berubah, *Then* ID sesi diregenerasi; setelah logout tombol Back kembali ke Login
 
**Catatan / Asumsi:** **Asumsi:** ambang 5 percobaan/60 detik mengikuti default throttle Laravel. **Use case terkait:** UC-M00-01 Login; UC-M00-02 Verifikasi Username & Kata Sandi (include/extend); UC-M00-03 Batasi Percobaan Login; UC-M00-04 Logout; UC-M00-19 Ubah Kata Sandi; UC-M00-20 Reset Kata Sandi Pengguna; UC-M00-21 Konfirmasi Verifikasi Identitas (include/extend).
 
### FR-M00-11 — Fitur F00.12 · Sprint S6 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus mengenkripsi data sensitif saat disimpan dengan AES-256 (encrypted cast Laravel) dan melayani seluruh halaman melalui HTTPS.
 
**Aktor:** Sistem · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Keamanan):** *Given* kolom data sensitif, *When* data disimpan, *Then* tersimpan terenkripsi AES-256 dan tampil normal bagi yang berhak
 
- **AC2 (Gagal):** *Given* pengguna membuka http://, *When* permintaan dikirim, *Then* dialihkan ke https:// dengan header HSTS
 
- **AC3 (Keamanan):** *Given* repositori diperiksa, *When* dicari APP_KEY dan kredensial, *Then* tidak ditemukan; kunci hanya di variabel lingkungan
 
**Catatan / Asumsi:** Bukan kandidat potong. Kolom data sensitif yang dienkripsi: isi feedback LA (semua tipe) dan token Google Calendar (Validasi ERD v1.5, 24 Nov 2026).
 
### FR-M00-12 — Fitur F00.13 · Sprint S4 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus menerapkan proteksi akses bersama pada seluruh route web, aksi Livewire, dan endpoint REST API v1: otorisasi Policy/Gate, validasi input Form Request, proteksi CSRF (web), dan rate limiting.
 
**Aktor:** Sistem · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Pembimbing kelompok A login, *When* membuka data kelompok A, *Then* data tampil
 
- **AC2 (Otorisasi):** *Given* Pembimbing kelompok A login, *When* mengganti ID ke kelompok B di URL/Livewire, *Then* HTTP 403
 
- **AC3 (Gagal):** *Given* input tidak valid atau tanpa token CSRF, *When* form dikirim, *Then* data tidak tersimpan (pesan validasi atau HTTP 419)
 
- **AC4 (Gagal):** *Given* > 60 permintaan per menit dari satu pengguna atau token, *When* permintaan berikutnya, *Then* HTTP 429
 
- **AC5 (Otorisasi):** *Given* token API milik Pembimbing kelompok A, *When* memanggil /api/v1 untuk kelompok B, *Then* HTTP 403 dengan Policy yang sama
 
**Catatan / Asumsi:** Bukan kandidat potong. Batas 60 permintaan/menit (throttle:api) mengikuti default Laravel; endpoint token dibatasi 5 permintaan/menit per username dan IP. CORS hanya mengizinkan domain aplikasi (dari variabel lingkungan). Middleware dan Policy yang sama dipakai seluruh halaman dan endpoint Modul 2; pemeriksaan keanggotaan kelompok di Policy memakai kontrak GroupAccessGate. **Use case terkait:** UC-M00-02 Verifikasi Username & Kata Sandi (include/extend); UC-M00-06 Periksa Otorisasi; UC-M00-26 Minta Token API (Sanctum).
 
### FR-M00-13 — Tambahan · Sprint S5
 
**Pernyataan:** Sistem harus memungkinkan Koordinator TA dan BAAF membuat, mengubah, menyematkan, dan menghapus pengumuman bergaya CIS (kategori, judul, isi berformat dengan tautan, target semua pengguna atau prodi tertentu, Exp. Date, dan lampiran opsional), dan menampilkannya di Beranda kepada pengguna sesuai target yang sudah login. Pengumuman tidak tampil sebelum login atau setelah Exp. Date.
 
**Aktor:** KOOR, BAAF (kelola); Semua (lihat) · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator mengisi kategori, judul, isi, target S1IF, dan Exp. Date, *When* menekan Terbitkan, *Then* pengumuman tampil di Beranda S1IF sampai Exp. Date
 
- **AC2 (Gagal):** *Given* kolom wajib kosong atau Exp. Date sudah lewat, *When* menekan Terbitkan, *Then* ditolak dan kolom disorot
 
- **AC3 (Sukses):** *Given* ada pengumuman disematkan, *When* Beranda dibuka, *Then* yang disematkan tampil teratas, sisanya terbaru; yang kedaluwarsa/dihapus tidak tampil
 
- **AC4 (Otorisasi):** *Given* Mahasiswa/Dosen atau pengguna di luar target, *When* mengelola atau membuka pengumuman, *Then* HTTP 403
 
**Catatan / Asumsi:** **Perlu konfirmasi:** fitur di luar Pembagian Modul (format mengikuti pengumuman CIS: label kategori, pin, Exp. Date), sehingga perlu persetujuan klien. **ASUMSI:** kategori [FITE], [BAAF], [Koordinator TA], [Info]; target Semua atau prodi tertentu; hanya pembuat yang dapat mengubah/menghapus; perlu konfirmasi tim. **Use case terkait:** UC-M00-23 Lihat Pengumuman; UC-M00-24 Kelola Pengumuman; UC-M00-25 Lampirkan Surat Resmi (PDF); UC-M03-09 Publikasikan SK Pembimbing.
 
### FR-M00-14 — Tambahan · Sprint S4
 
**Pernyataan:** Sistem harus menampilkan Beranda setelah login untuk semua pengguna, berisi pengumuman (FR-M00-13), timeline periode TA (FR-M01-03), dan kartu Kelompok TA Saya (FR-M03-11). Notifikasi tetap diakses lewat ikon lonceng di header (FR-M00-07).
 
**Aktor:** Semua · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* mahasiswa anggota TAIF-1 login, *When* Beranda tampil, *Then* pengumuman, timeline, dan kartu “Kelompok TA Saya: TAIF-1” dengan tombol Masuk tampil
 
- **AC2 (Sukses):** *Given* mahasiswa belum dipetakan, *When* Beranda tampil, *Then* kartu menampilkan “Kamu belum tergabung dalam kelompok” tanpa tombol
 
- **AC3 (Sukses):** *Given* data suatu bagian belum tersedia, *When* Beranda tampil, *Then* bagian itu menampilkan “Belum ada data”
 
- **AC4 (Otorisasi):** *Given* pengguna belum login, *When* membuka URL Beranda, *Then* diarahkan ke Login
 
**Catatan / Asumsi:** **Perlu konfirmasi:** fitur di luar Pembagian Modul, sehingga perlu persetujuan klien. **ASUMSI:** untuk Dosen kartu menampilkan ringkasan Anak bimbingan/penguji, untuk Koordinator tautan ke daftar kelompok prodi, dan BAAF tanpa kartu kelompok; perlu konfirmasi tim. **Asumsi:** notifikasi tidak menjadi bagian Beranda (perlu konfirmasi). **Use case terkait:** UC-M00-22 Lihat Beranda.
 
### FR-M00-15 — Fitur F00.1, F00.13 · Sprint S4 · Baru (26 Nov 2026); Diubah (30 Nov 2026)
 
**Pernyataan:** Sistem harus menyediakan REST API v1 (/api/v1) dengan autentikasi token Laravel Sanctum sebagai pembungkus tipis Service yang sama dengan halaman web, serta kontrak publik App\Contracts\Modul1 (interface + DTO) sebagai satu-satunya jalur Modul 2 mengakses data dan layanan Modul 1 (tanpa membaca atau menulis tabel Modul 1 secara langsung, dan tanpa memakai kontrak internal App\Modules\Modul1\Contracts).
 
**Aktor:** Modul 2, klien API · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* akun aktif, *When* klien meminta token ke POST /api/v1/auth/tokens dengan username, kata sandi benar, dan abilities[] dari himpunan {modul1:*, modul2:*}, *Then* token Sanctum diterbitkan dengan ability tersebut
 
- **AC2 (Gagal):** *Given* kata sandi salah, akun nonaktif, atau > 5 permintaan token per menit, *When* token diminta, *Then* ditolak (HTTP 422/401, atau 429)
 
- **AC3 (Otorisasi):** *Given* token tanpa ability modul1:* (mis. hanya modul2:*), atau tanpa hak atas kelompok/prodi, *When* memanggil endpoint Modul 1, *Then* HTTP 403; ability hanya membatasi modul, hak per peran tetap ditentukan Policy (token tidak menggantikan peran)
 
- **AC4 (Sukses):** *Given* Modul 2 memanggil ReadinessService lewat kontrak App\Contracts\Modul1, *When* data diminta, *Then* DTO yang dikembalikan sama dengan respons endpoint /api/v1 setara
 
- **AC5 (Gagal):** *Given* Modul 2 membaca tabel Modul 1 langsung atau memakai kontrak internal Modul 1, *When* pull request diperiksa, *Then* ditolak lewat tes Arch di CI dan review CODEOWNERS (label ack:k4)
 
- **AC6 (Sukses):** *Given* pengguna login lewat sesi web (tanpa token), *When* halaman memanggil endpoint /api/v1 Modul 1, *Then* permintaan lolos pemeriksaan ability
 
**Catatan / Asumsi:** Keputusan tim 24 Nov 2026 (Validasi ERD v1.5): REST API v1 + Sanctum sesuai Pembagian Modul §5 dan Panduan 4.1; menggantikan rumusan “tanpa REST API terpisah”. Web dan API memanggil Service/kontrak yang sama sehingga aturan bisnis ditulis sekali. **Keputusan (30 Nov 2026):** ability token modul1:* untuk route Modul 1 dan modul2:* untuk route Modul 2, dipasang lewat middleware abilities:modul1:*; disetujui Kelompok 5. Prefix nama route (m1., api.v1.m1.) terpisah dari ability dan tidak berubah. **Perlu konfirmasi:** Kelompok 5 menyetujui daftar kontrak publik (dibekukan sebelum Sprint 5) dan konvensi prefix nama route; dosen PABWE menyetujui struktur API v1; aturan ability untuk akun service Modul 2 ditentukan bersama Kelompok 5. **Use case terkait:** UC-M00-26 Minta Token API (Sanctum); UC-M05-07 Sediakan Status Kesiapan Maju; UC-M03-21 Sediakan Daftar Calon Penguji.
 
*Tabel 3.1 Hak unduh dokumen Modul 1 (diperiksa Policy di server; pengunggah selalu dapat mengunduh dokumennya)*
 
| **Jenis dokumen** | **Mahasiswa** | **Pembimbing kelompok** | **Koordinator** | **BAAF** | **Penguji** |
| --- | --- | --- | --- | --- | --- |
| **Bukti syarat kelayakan (FR-M02-02)** | Ya (miliknya) | – | Ya | Ya | – |
| **Usulan judul (FR-M03-03)** | Ya (kelompoknya) | Ya (dosen prodi selama belum dipilih; setelah itu pembimbingnya) | Ya | – | – |
| Form MoM dan Form LA terisi (FR-M04-02, FR-M04-12) | Ya (kelompoknya) | Ya (kelompok bimbingannya) | Ya | – | – |
| Template form resmi DOC/DOCX (FR-M04-10) | Ya (prodinya) | Ya (prodinya) | Unggah, lihat, unduh | – | – |
| Formulir bimbingan (FR-M04-07) | Ya (miliknya) | Ya | Ya | Ya | Lewat Modul 2 (berkas sidang) |
| **Dokumen kerja per tahap (FR-M05-01)** | Ya (kelompoknya) | Ya | Ya | Ya | Lewat Modul 2 (F08.1) |
| Bukti hasil Turnitin dan GenAI (FR-M05-04) | Ya (miliknya) | Ya | Ya | Ya | Lewat Modul 2 (F08.1) |
| Lampiran pengumuman (FR-M00-08) | Lihat dan unduh (sesuai target) | Lihat dan unduh (sesuai target) | Unggah, lihat, unduh | Unggah, lihat, unduh | Lihat dan unduh (sesuai target) |
 
## 3.2 M01 — Konfigurasi Prodi & Periode
 
### FR-M01-01 — Fitur F01.1 · Sprint S4 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus menyediakan profil konfigurasi per prodi (S1IF, S1SI, S1TE, dan prodi baru) yang dibaca oleh seluruh fitur lain.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator S1TE mengubah parameter prodi, *When* menyimpan, *Then* nilai baru berlaku untuk S1TE saja
 
- **AC2 (Sukses):** *Given* sistem baru dipasang, *When* data awal dimuat, *Then* profil S1IF, S1SI, S1TE terisi sesuai Tabel 2.2
 
- **AC3 (Sukses):** *Given* prodi baru ditambahkan, *When* profilnya dilengkapi, *Then* prodi siap dipakai tanpa ubah kode
 
- **AC4 (Otorisasi):** *Given* Koordinator S1IF, *When* mengubah profil S1TE, *Then* HTTP 403
 
- **AC5 (Sukses):** *Given* TAIF-1 dibentuk saat konfigurasi S1IF versi 3, *When* Koordinator mengubah bobot atau dokumen wajib (versi 4), *Then* TAIF-1 tetap memakai snapshot versi 3; kelompok baru memakai versi 4
 
**Catatan / Asumsi:** Prinsip general: perbedaan pedoman antarprodi diisi sebagai data konfigurasi, bukan kode per prodi. Batas anggota kelompok: SI dan TE maksimal 3 (SI 2.1 hak 1; TE 3.2 butir 3); IF mengikuti Surat Edaran Kaprodi. **Catatan:** snapshot konfigurasi per kelompok (aturan versi R-16/BR-36); Modul 2 membaca bobot dan skala dari snapshot kelompok lewat kontrak publik ConfigurationReader. **Use case terkait:** UC-M01-01 Kelola Profil Konfigurasi Prodi.
 
### FR-M01-02 — Fitur F01.2 · Sprint S4
 
**Pernyataan:** Sistem harus memungkinkan Koordinator menyusun template tahapan/milestone: urutan, nama, dan mode tahap (dengan rantai approval atau cukup timeline).
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator memilih prodi dan periode, *When* menyusun tahap, fase, dan mode (Rantai approval/Cukup timeline), *Then* template tersimpan untuk prodi dan periode itu
 
- **AC2 (Sukses):** *Given* tahap bermode Rantai approval, *When* menyusun langkah (mis. Pembimbing lalu Koordinator), *Then* rantai tersimpan berurutan
 
- **AC3 (Gagal):** *Given* ada tahap bernama ganda atau tanpa nama, *When* menyimpan, *Then* ditolak dan tahap disorot
 
- **AC4 (Otorisasi):** *Given* pengguna selain Koordinator prodi, *When* mengubah template, *Then* HTTP 403
 
**Catatan / Asumsi:** Antarmuka integrasi: konfigurasi tahapan dibaca M06, M07, M12 lewat kontrak publik ConfigurationReader (siap Sprint 4). **Perlu konfirmasi:** Modul 1 tidak memakai langkah Kaprodi (pembimbing divalidasi Koordinator), sedangkan pedoman S1TE 2.6.3 butir 3 menyebut Kaprodi menyetujui penetapan pembimbing. **Use case terkait:** UC-M01-02 Susun Template Tahapan / Milestone; UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-04 Atur Rantai Approval Tahap.
 
### FR-M01-03 — Fitur F01.3 · Sprint S4
 
**Pernyataan:** Sistem harus memungkinkan Koordinator TA mengisi timeline per periode satu kali, secara manual atau lewat impor Excel/Google Sheets: pemetaan minggu ke-n ke tanggal serta jendela buka/tutup setiap kegiatan. Mahasiswa melihat timeline prodinya; BAAF melihat timeline semua prodi.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* tanggal mulai periode terisi, *When* timeline dibuka, *Then* minggu ke-1 s.d. 22 terhitung otomatis dengan jendela Normal dan Tambahan
 
- **AC2 (Sukses):** *Given* file timeline .xlsx/.csv sesuai format, *When* Koordinator menekan Impor, *Then* kegiatan tersimpan dan ringkasan tampil
 
- **AC3 (Gagal):** *Given* tanggal tidak valid atau tutup < buka, *When* disimpan/diimpor, *Then* baris ditolak dengan nomor dan alasan
 
- **AC4 (Sukses):** *Given* mahasiswa atau BAAF membuka timeline, *When* halaman tampil, *Then* mahasiswa melihat timeline prodinya; BAAF melihat semua prodi tanpa tombol ubah
 
- **AC5 (Gagal):** *Given* jendela kegiatan sudah tutup, *When* mahasiswa membuka kegiatan, *Then* tombol aksi nonaktif dan tanggal jendela tampil
 
- **AC6 (Otorisasi):** *Given* BAAF atau Mahasiswa, *When* mengubah atau mengimpor timeline, *Then* HTTP 403
 
**Catatan / Asumsi:** Pembagian modul terbaru: impor Excel/Google Sheets dan tampilan lintas prodi untuk BAAF termasuk F01.3 (sesuai Hasil Requirement 2, butir 3 dan 24). **Asumsi:** impor Google Sheets dilakukan dengan mengunduh sheet sebagai .xlsx/.csv; tidak ada integrasi Google API. Batas nilai AB bagi pengguna jendela Tambahan diterapkan Modul 2; Modul 1 hanya menyimpan jendela yang dipakai dan menyediakannya lewat kontrak publik TimelineWindowService. **Catatan:** timeline periode prodi juga tampil hanya-baca di Beranda semua pengguna (FR-M00-14). **Use case terkait:** UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-05 Isi Timeline Periode; UC-M01-06 Impor Timeline dari Excel / Google Sheets; UC-M01-07 Lihat Timeline.
 
### FR-M01-04 — Fitur F01.4 · Sprint S5 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus memungkinkan Koordinator menetapkan daftar dokumen wajib per tahap beserta jenis, format, sifat (per kelompok/per mahasiswa), batas Turnitin (similarity), dan batas GenAI.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator memilih tahap Seminar Proposal, *When* menambah item “Proposal TA” (PDF, 10 MB, wajib, Turnitin 20%, GenAI 10%), *Then* item masuk checklist unggah FR-M05-01 dan batasnya dipakai FR-M05-04
 
- **AC2 (Sukses):** *Given* item “Sertifikat TOEFL” bertanda per mahasiswa, *When* disimpan, *Then* setiap anggota mendapat item unggahan sendiri
 
- **AC3 (Gagal):** *Given* item tanpa nama/format atau batas di luar 0–100, *When* disimpan, *Then* ditolak dengan pesan per kolom
 
- **AC4 (Otorisasi):** *Given* Mahasiswa atau Pembimbing, *When* membuka halaman ubah dokumen wajib, *Then* HTTP 403
 
**Catatan / Asumsi:** Sprint 5; data contoh (seeder) sejak Sprint 4 agar Kelompok 5 dapat memakainya. Batas GenAI default 10% mengikuti Surat Pernyataan Siap Maju SEMPRO S1IF. **Perlu konfirmasi:** berkas besar (video .mp4 SI, source code) di pedoman boleh berupa tautan Drive/GitHub. **Use case terkait:** UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-08 Atur Dokumen Wajib per Tahap.
 
### FR-M01-05 — Fitur F01.5 · Sprint S5 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus memungkinkan Koordinator mengatur checklist syarat kelayakan TA beserta nilai minimumnya.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator menambah item syarat (mis. sertifikat bahasa Inggris, nilai minimum), *When* menyimpan, *Then* item tampil di formulir pendaftaran
 
- **AC2 (Sukses):** *Given* item dinonaktifkan untuk suatu periode, *When* mahasiswa periode itu mendaftar, *Then* item tidak muncul
 
- **AC3 (Gagal):** *Given* item bertipe angka/huruf tanpa nilai minimum, *When* disimpan, *Then* ditolak: “Nilai minimum wajib diisi”
 
- **AC4 (Otorisasi):** *Given* Koordinator prodi lain, *When* mengubah checklist, *Then* HTTP 403
 
- **AC5 (Sukses):** *Given* item bahasa Inggris beralternatif TOEFL ITP ≥ 475 atau IELTS ≥ 5,5, *When* menyimpan, *Then* kedua alternatif tersimpan dalam satu item dan mahasiswa cukup memenuhi salah satunya
 
**Catatan / Asumsi:** Sumber: IF 2.1, SI 2.1, TE 2.1.2. Syarat alternatif disimpan di eligibility_requirements.alternatives (ERD v1.5 C8). **Use case terkait:** UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-09 Atur Checklist Syarat Kelayakan.
 
### FR-M01-06 — Fitur F01.6 · Sprint S5
 
**Pernyataan:** Sistem harus memungkinkan Koordinator mengatur komponen dan bobot penilaian per fase, beserta rubrik dan subkomponennya.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator mengisi komponen dan bobot fase dengan total 100%, *When* menyimpan, *Then* konfigurasi tersimpan dan dapat dibaca M08/M10
 
- **AC2 (Gagal):** *Given* total bobot fase ≠ 100% atau porsi penilai ≠ 100%, *When* menyimpan, *Then* ditolak dengan selisihnya (mis. “kurang 5%”)
 
- **AC3 (Otorisasi):** *Given* Koordinator prodi lain, *When* mengubah bobot, *Then* HTTP 403
 
**Catatan / Asumsi:** Sumber: IF 6.2.2; SI 7.2.2; TE 5.2. Rubrik rinci TE ada di Tabel 12–14. **Use case terkait:** UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-10 Atur Komponen, Bobot & Rubrik Penilaian; UC-M01-11 Validasi Total Bobot = 100% (include/extend).
 
### FR-M01-07 — Fitur F01.7 · Sprint S6
 
**Pernyataan:** Sistem harus memungkinkan Koordinator mengatur skala nilai huruf dan klasifikasi hasil sidang.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator mengatur skala A–E, nilai minimum lulus, dan klasifikasi, *When* menyimpan, *Then* konfigurasi tersimpan untuk dibaca M10
 
- **AC2 (Gagal):** *Given* rentang nilai tumpang tindih atau ada celah 0–100, *When* disimpan, *Then* ditolak dan rentang disorot
 
- **AC3 (Otorisasi):** *Given* Koordinator prodi lain, *When* mengubah skala, *Then* HTTP 403
 
**Catatan / Asumsi:** Sumber: IF 6.2.4 dan 6.3; SI 7.2.4 dan 7.3; TE 5.2.4. **Penjadwalan:** halaman pengaturan Sprint 6, tetapi data skala nilai default per prodi tersedia lewat seeder sejak awal Sprint 5 agar Modul 2 (M10) dapat membacanya sesuai kontrak Bagian 5. Perlu disetujui Kelompok 5. **Use case terkait:** UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-12 Atur Skala Nilai & Klasifikasi Hasil.
 
### FR-M01-08 — Fitur F01.10 · Sprint –
 
**Pernyataan:** Sistem sebaiknya memungkinkan Koordinator menyalin konfigurasi ke periode baru, sementara TA yang berjalan tetap memakai versi konfigurasi lamanya.
 
**Aktor:** KOOR · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* konfigurasi Ganjil 2026 lengkap, *When* disalin ke Genap 2027, *Then* salinan dapat disunting tanpa mengubah asal
 
- **AC2 (Sukses):** *Given* TA periode lama masih berjalan, *When* konfigurasi baru diubah, *Then* TA lama tetap memakai versi lamanya
 
- **AC3 (Gagal):** *Given* periode tujuan sudah punya konfigurasi, *When* menyalin, *Then* sistem meminta konfirmasi penimpaan
 
**Catatan / Asumsi:** **Perlu konfirmasi:** sebelum fitur ini ada, perlu diputuskan apakah konfigurasi boleh diubah saat periode berjalan dan apakah perubahan berlaku bagi TA aktif. **Use case terkait:** UC-M01-03 Pilih Prodi & Periode (include/extend); UC-M01-13 Salin Konfigurasi ke Periode Baru.
 
## 3.3 M02 — Pendaftaran & Kelayakan
 
### FR-M02-01 — Fitur F02.1 · Sprint S5
 
**Pernyataan:** Sistem harus memungkinkan mahasiswa mendaftar TA pada periode yang sedang dibuka.
 
**Aktor:** MHS · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* jendela pendaftaran terbuka, *When* mahasiswa mengirim formulir, *Then* status “Menunggu verifikasi” dan Koordinator diberi notifikasi
 
- **AC2 (Sukses):** *Given* formulir belum lengkap, *When* menekan Simpan Draf, *Then* isian tersimpan untuk dilanjutkan
 
- **AC3 (Gagal):** *Given* jendela tutup atau sudah ada pendaftaran aktif, *When* mencoba mendaftar, *Then* ditolak (tombol nonaktif atau pendaftaran lama ditampilkan)
 
**Catatan / Asumsi:** **Perlu konfirmasi:** pedoman: mahasiswa mengambil MK TA I atau TA II di semester berjalan (IF/SI 2.1 butir 7); perlu dipastikan apakah TA-II memerlukan pendaftaran ulang. **Catatan:** akun peserta dibuat lewat impor oleh BAAF (FR-M00-03); fitur ini adalah pendaftaran TA oleh mahasiswa yang sudah memiliki akun, bukan registrasi akun. Hanya mahasiswa berstatus Layak (FR-M02-03) yang dapat dipetakan ke kelompok (FR-M03-02 AC2). **Use case terkait:** UC-M02-01 Daftar TA pada Periode Aktif; UC-M02-02 Simpan Draf Pendaftaran (include/extend).
 
### FR-M02-02 — Fitur F02.2 · Sprint S5 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus memungkinkan mahasiswa mengunggah bukti syarat sesuai checklist konfigurasi (FR-M01-05).
 
**Aktor:** MHS · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* checklist S1IF (sks, IPK, Nilai Perilaku, sertifikat), *When* mahasiswa mengisi nilai, mengunggah bukti, dan Kirim, *Then* semua bukti tersimpan
 
- **AC2 (Gagal):** *Given* item wajib masih kosong, *When* formulir dibuka, *Then* tombol Kirim nonaktif dan item disorot
 
- **AC3 (Gagal):** *Given* file bukti salah format/ukuran, *When* diunggah, *Then* ditolak sesuai FR-M05-05
 
- **AC4 (Sukses):** *Given* item bahasa Inggris beralternatif, *When* mahasiswa memilih IELTS dan mengisi 6,0, *Then* pilihan tersimpan dan nilai dibandingkan dengan minimum IELTS 5,5
 
**Catatan / Asumsi:** **Use case terkait:** UC-M02-03 Unggah Bukti Syarat Kelayakan.
 
### FR-M02-03 — Fitur F02.3 · Sprint S5
 
**Pernyataan:** Sistem harus menampilkan checklist kelayakan dari konfigurasi beserta bukti unggahan mahasiswa, agar Koordinator dapat memverifikasinya.
 
**Aktor:** BAAF, KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* pendaftaran “Menunggu verifikasi”, *When* Koordinator membuka antrean, *Then* setiap item tampil bersama bukti dan nilai minimumnya
 
- **AC2 (Sukses):** *Given* semua item ditandai Memenuhi, *When* Koordinator memilih Layak, *Then* status Layak dan mahasiswa diberi notifikasi
 
- **AC3 (Gagal):** *Given* Koordinator memilih Perlu perbaikan/Tidak layak, *When* menyimpan tanpa alasan, *Then* ditolak: “Alasan wajib diisi”
 
- **AC4 (Otorisasi):** *Given* BAAF, *When* mencoba menetapkan hasil verifikasi, *Then* hanya dapat melihat dan mengunduh bukti
 
**Catatan / Asumsi:** Pedoman menetapkan validasi syarat sebagai kewajiban Koordinator TA (IF/SI 2.4 butir 2; TE 2.4.4 butir 3). Penilaian dilakukan aktor, bukan sistem. **Use case terkait:** UC-M02-04 Verifikasi Kelayakan Pendaftaran; UC-M02-05 Lihat Checklist & Bukti Syarat.
 
### FR-M02-04 — Fitur F02.4 · Sprint S5 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus menampilkan status kelayakan beserta alasan penolakan, dan memungkinkan mahasiswa memperbaiki lalu mengajukan ulang.
 
**Aktor:** MHS, BAAF · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* status “Perlu perbaikan” dengan dua item ditandai, *When* mahasiswa mengganti item itu dan Ajukan Ulang, *Then* status kembali “Menunggu verifikasi”
 
- **AC2 (Sukses):** *Given* pendaftaran sudah melewati beberapa keputusan, *When* riwayat dibuka, *Then* pengajuan dan keputusan (pelaku, waktu, status, alasan) tampil berurutan dari riwayat keputusan yang hanya bertambah
 
- **AC3 (Gagal):** *Given* item bertanda belum diganti, *When* Ajukan Ulang, *Then* ditolak dan item disorot
 
**Catatan / Asumsi:** Riwayat keputusan disimpan sebagai decision_history (ERD v1.5 C3). **Use case terkait:** UC-M02-06 Lihat Status & Riwayat Kelayakan; UC-M02-07 Perbaiki & Ajukan Ulang Pendaftaran.
 
## 3.4 M03 — Topik, Kelompok & Pembimbing
 
### FR-M03-01 — Fitur F03.1 · Sprint –
 
**Pernyataan:** Sistem sebaiknya memungkinkan dosen memublikasikan daftar topik TA sebagai informasi bagi kelompok sebelum mengunggah usulan judul.
 
**Aktor:** PBB · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* dosen membuat topik, *When* Koordinator memverifikasi, *Then* topik tampil di daftar topik prodi
 
- **AC2 (Gagal):** *Given* topik belum diverifikasi atau ditutup, *When* mahasiswa membuka daftar, *Then* topik tidak tampil
 
- **AC3 (Otorisasi):** *Given* Mahasiswa, *When* membuat atau memverifikasi topik, *Then* HTTP 403
 
**Catatan / Asumsi:** Daftar topik hanya informasi, dan kelompok tetap mengunggah usulan judul lewat FR-M03-03. Sumber pedoman: TE 3.2 butir 1–2; SI 2.6; IF 2.6. **Use case terkait:** UC-M03-10 Publikasikan Topik TA; UC-M03-11 Verifikasi Topik Dosen; UC-M03-12 Lihat Daftar Topik.
 
### FR-M03-02 — Fitur F03.2 · Sprint S4
 
**Pernyataan:** Sistem harus memungkinkan Koordinator TA memetakan mahasiswa peserta TA periode aktif ke dalam kelompok, dengan batas anggota dari konfigurasi prodi.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* tiga mahasiswa berstatus Layak, *When* Koordinator membuat kelompok, *Then* kelompok terbentuk dan anggota diberi notifikasi
 
- **AC2 (Gagal):** *Given* anggota melebihi batas, belum Layak, atau sudah punya kelompok, *When* Koordinator menyimpan, *Then* ditolak dengan alasannya
 
- **AC3 (Sukses):** *Given* TA dikerjakan perorangan, *When* kelompok dibuat dengan satu anggota, *Then* kelompok tersimpan
 
- **AC4 (Otorisasi):** *Given* Mahasiswa, Dosen, atau Koordinator prodi lain, *When* membuat atau mengubah kelompok, *Then* HTTP 403
 
**Catatan / Asumsi:** Kelompok ditentukan Koordinator TA, bukan mahasiswa; pemilihan topik dari daftar tidak tersedia. **Asumsi:** TA perorangan dimodelkan sebagai kelompok beranggota satu orang (pedoman IF/SI mengizinkan TA perorangan). **Aturan bisnis:** hanya mahasiswa Layak yang dapat dipetakan. Karena M02 baru tersedia Sprint 5, pada Sprint 4 status Layak dibaca dari implementasi sementara kontrak internal EligibilityStatusReader yang memakai data seeder, dan AC2 diverifikasi ulang di Sprint 5. Notifikasi AC1 diverifikasi setelah FR-M00-07 (Sprint 5). Saat pemetaan Koordinator wajib memberi nama kelompok (FR-M03-10); ruang kelompok terbuka sejak kelompok terbentuk (FR-M03-11). **Use case terkait:** UC-M03-01 Petakan Mahasiswa ke Kelompok.
 
### FR-M03-03 — Fitur F03.3 · Sprint S4 · Diubah (26 Nov 2026)
 
**Pernyataan:** Sistem harus memungkinkan satu anggota kelompok mengajukan usulan judul atas nama kelompok (judul TA, deskripsi singkat atau latar belakang, dan bidang atau topik wajib; lampiran short proposal opsional) dengan mencatat pengaju dan waktunya, serta memungkinkan dosen prodi melihat judul dan deskripsi singkat di menu Usulan judul lalu memilih “Ambil sebagai bimbingan” atau menolaknya. Status “Dipilih” belum menjadikan dosen pembimbing resmi.
 
**Aktor:** MHS, DSN · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* TAIF-1 belum punya usulan aktif, *When* Rachel mengirim judul, deskripsi, dan bidang, *Then* status “Menunggu dosen”, tercatat “Diajukan oleh Rachel”, anggota lain diberi notifikasi
 
- **AC2 (Gagal):** *Given* usulan sudah aktif atau kolom wajib kosong, *When* anggota menekan Kirim, *Then* ditolak; anggota lain hanya melihat tombol “Lihat status”
 
- **AC3 (Sukses):** *Given* usulan “Menunggu dosen”, *When* dosen memilih Ambil sebagai bimbingan, *Then* status “Dipilih – menunggu validasi Koordinator” dan hilang dari daftar dosen lain
 
- **AC4 (Gagal):** *Given* dosen menolak, *When* menyimpan tanpa alasan, *Then* ditolak; dengan alasan, status Ditolak dan kelompok bisa mengajukan lagi
 
- **AC5 (Otorisasi):** *Given* dosen non-pembimbing atau mahasiswa kelompok lain, *When* membuka data selain judul dan deskripsi, *Then* HTTP 403
 
**Catatan / Asumsi:** Pembagian modul terbaru dan Hasil Requirement 2 butir 6: kelompok mengunggah judul; dosen memilih atau menolak. **Asumsi:** usulan judul tampil untuk semua dosen aktif prodi tersebut; kelompok boleh mencantumkan dosen yang diharapkan. **Perlu konfirmasi:** apakah dosen memilih dari seluruh usulan prodi, atau hanya usulan yang ditujukan kepadanya. **Catatan:** dosen yang memilih usulan adalah Dosen (DSN) prodi tersebut, belum berperan Pembimbing; peran Pembimbing baru melekat setelah penetapan FR-M03-04. Berkas pendukung bersifat opsional dan unggah berkas aktif setelah FR-M00-05 dan FR-M05-05 tersedia (Sprint 5). **Aturan bisnis:** setiap anggota kelompok boleh mengajukan (tanpa peran ketua), tetapi hanya satu usulan aktif per kelompok (dijaga constraint basis data); usulan hanya terlihat oleh anggota kelompok itu dan dosen prodi di menu Usulan judul. **Use case terkait:** UC-M03-02 Unggah Usulan Judul; UC-M03-03 Pilih atau Tolak Usulan Judul.
 
### FR-M03-04 — Fitur F03.4 · Sprint S4
 
**Pernyataan:** Sistem harus memungkinkan Koordinator TA memvalidasi pilihan dosen atas usulan judul (setujui atau tolak dengan catatan), menetapkan dosen yang disetujui sebagai Pembimbing 1 serta Pembimbing 2 bila ada, lalu memublikasikan pemetaan kelompok–judul–pembimbing. Tidak ada langkah persetujuan Kaprodi.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* usulan TAIF-1 dipilih Bu Ranti, *When* Koordinator menekan Setujui, *Then* Bu Ranti ditetapkan Pembimbing 1 dengan nama Koordinator dan waktu
 
- **AC2 (Gagal):** *Given* Koordinator menolak, *When* menyimpan tanpa catatan, *Then* ditolak; dengan catatan, usulan kembali “Menunggu dosen” untuk dosen lain
 
- **AC3 (Gagal):** *Given* judul belum dipilih, pembimbing ganda, atau dosen nonaktif/prodi lain, *When* Koordinator menyimpan, *Then* ditolak dengan alasannya
 
- **AC4 (Sukses):** *Given* penetapan disetujui, *When* Koordinator memublikasikan, *Then* peran pembimbing aktif, notifikasi terkirim, kelompok masuk Anak bimbingan, dan data terbaca Modul 2
 
- **AC5 (Otorisasi):** *Given* pengguna selain Koordinator prodi, *When* memvalidasi atau memublikasikan, *Then* HTTP 403
 
**Catatan / Asumsi:** Sumber: IF 3.2 butir 4 (publikasi minggu ke-1); TE 3.2 butir 4. Antarmuka integrasi: dipakai M06, M07, M08 (Sprint 4 sesuai pembagian modul terbaru) lewat kontrak publik GroupAccessGate. **Aturan bisnis:** dosen memilih judul → Koordinator memvalidasi (setujui/tolak) → Koordinator memublikasikan, tanpa langkah Kaprodi. Satu dosen dapat menjadi pembimbing di beberapa kelompok; peran disimpan per kelompok di group_lecturers (FR-M00-02). Validasi pilihan dosen dicatat pada usulan judul, sedangkan penetapan dan publikasi pembimbing disimpan pada data kelompok dalam satu transaksi. **Asumsi:** bila Koordinator menolak, usulan judul tidak ikut ditolak dan kembali terbuka untuk dosen lain. **Use case terkait:** UC-M03-04 Tetapkan Pembimbing Kelompok; UC-M03-05 Lihat Pemetaan Kelompok–Judul–Pembimbing; UC-M03-17 Publikasikan Pemetaan Kelompok–Judul–Pembimbing; UC-M03-21 Sediakan Daftar Calon Penguji.
 
### FR-M03-06 — Fitur F03.6 · Sprint –
 
**Pernyataan:** Sistem sebaiknya menampilkan kuota beban pembimbing dan peringatan bila melebihi batas konfigurasi.
 
**Aktor:** KOOR · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator membuka form penetapan, *When* memilih dosen, *Then* jumlah bimbingan aktif dosen tampil
 
- **AC2 (Gagal):** *Given* dosen mencapai kuota, *When* tetap dipilih, *Then* muncul peringatan; tersimpan setelah alasan diisi
 
**Catatan / Asumsi:** S1TE: maksimal 10 mahasiswa per dosen, dengan rincian per jabatan fungsional (TE Tabel 2). **Perlu konfirmasi:** rincian kuota per jabatan fungsional TE diisi sebagai parameter kuota per dosen di FR-M01-01. **Use case terkait:** UC-M03-06 Tampilkan Kuota & Peringatan Beban Pembimbing.
 
### FR-M03-07 — Fitur F03.7 · Sprint S6
 
**Pernyataan:** Sistem harus menyediakan ekspor data (Excel) untuk penyusunan SK Pembimbing, dan memungkinkan BAAF memublikasikan PDF SK yang sudah ditandatangani di luar sistem sebagai lampiran pengumuman (FR-M00-08, FR-M00-13). Sistem tidak membuat surat dan tidak menandatangani dokumen.
 
**Aktor:** KOOR, BAAF · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* semua pembimbing periode sudah disetujui, *When* Koordinator/BAAF menekan Ekspor, *Then* Excel berisi mahasiswa, judul, dan pembimbing terunduh
 
- **AC2 (Gagal):** *Given* sebagian pembimbing belum disetujui, *When* ekspor dijalankan, *Then* kelompok itu tidak terekspor dan jumlahnya ditampilkan
 
- **AC3 (Sukses):** *Given* SK sudah ditandatangani di luar sistem, *When* BAAF melampirkannya pada pengumuman, *Then* SK dapat diunduh pengguna prodi terkait
 
- **AC4 (Otorisasi):** *Given* Mahasiswa atau Dosen, *When* menekan Ekspor, *Then* HTTP 403
 
**Catatan / Asumsi:** Pedoman: penugasan pembimbing ditetapkan Dekan (SI 2.8 butir 2; TE 2.2.1), sehingga SK disusun di luar sistem dan diunggah lewat FR-M00-08. **Use case terkait:** UC-M03-08 Ekspor Data SK Pembimbing; UC-M03-09 Publikasikan SK Pembimbing.
 
### FR-M03-08 — Fitur F03.8 · Sprint –
 
**Pernyataan:** Sistem sebaiknya mendukung pengajuan perubahan judul atau ruang lingkup.
 
**Aktor:** MHS, PBB · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* mahasiswa mengajukan judul baru dengan alasan, *When* pembimbing menyetujui, *Then* judul berganti, judul lama masuk riwayat, Koordinator diberi notifikasi
 
- **AC2 (Gagal):** *Given* pengajuan tanpa alasan, *When* dikirim, *Then* ditolak: “Alasan wajib diisi”
 
- **AC3 (Otorisasi):** *Given* dosen bukan pembimbing kelompok, *When* mencoba menyetujui, *Then* HTTP 403
 
**Catatan / Asumsi:** **Use case terkait:** UC-M03-13 Ajukan Perubahan Judul / Ruang Lingkup; UC-M03-14 Setujui Perubahan Judul.
 
### FR-M03-09 — Fitur F03.9 · Sprint –
 
**Pernyataan:** Sistem sebaiknya mendukung pengajuan pergantian pembimbing atau restrukturisasi kelompok, yang diputuskan oleh Koordinator TA.
 
**Aktor:** PBB, MHS, KOOR · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* pengajuan pergantian pembimbing/anggota dengan alasan, *When* Koordinator menyetujui, *Then* perubahan berlaku dan riwayat bimbingan tetap tersimpan
 
- **AC2 (Gagal):** *Given* pengajuan tanpa alasan, *When* dikirim, *Then* ditolak: “Alasan wajib diisi”
 
- **AC3 (Otorisasi):** *Given* pembimbing, *When* mengubah anggota langsung, *Then* HTTP 403
 
**Catatan / Asumsi:** Disesuaikan dengan koreksi tim: kelompok ditentukan Koordinator TA. Sumber: IF/SI 2.2 hak 7 (pengunduran diri pembimbing atas persetujuan Kaprodi); TE 2.2.3 butir 6. **Use case terkait:** UC-M03-15 Ajukan Pergantian Pembimbing / Perubahan Anggota; UC-M03-16 Putuskan Pengajuan Pergantian.
 
### FR-M03-10 — Sprint S4 · Tambahan; Diubah (form resmi)
 
**Pernyataan:** Sistem harus mewajibkan Koordinator TA memberi nama kelompok berformat kode TA + kode prodi + nomor urut (mis. TAIF-1) saat pemetaan, mengusulkan nama berikutnya secara otomatis, menjaga keunikan nama per prodi dan periode, menampilkan nama kelompok di Profil anggota tanpa menimpa kolom Kelas, serta menampilkan kode kelompok resmi untuk form (mis. TAIF-2026/2027-01) yang diturunkan dari nama dan periode.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* TAIF-1 s.d. TAIF-3 sudah ada, *When* Koordinator membuat kelompok baru, *Then* nama “TAIF-4” diusulkan dan dapat diubah
 
- **AC2 (Gagal):** *Given* nama sudah dipakai atau formatnya salah, *When* menyimpan, *Then* ditolak dengan contoh format “TAIF-1”
 
- **AC3 (Sukses):** *Given* mahasiswa Kelas 13IF1 masuk TAIF-1, *When* membuka Profil, *Then* tampil “Kelompok TA: TAIF-1” dan Kelas tetap 13IF1
 
- **AC4 (Sukses):** *Given* TAIF-1 pada periode 2026/2027, *When* anggota membuka ruang kelompok, *Then* kode resmi “TAIF-2026/2027-01” tampil untuk ditulis pada Form MoM, Form LA, dan Surat Pernyataan Siap Maju
 
**Catatan / Asumsi:** **Perlu konfirmasi:** fitur di luar Pembagian Modul, sehingga perlu persetujuan klien. **ASUMSI:** kode prodi diambil dari master prodi (IF, SI, TE); kolom Kelas berasal dari kolom opsional impor (FR-M00-03); perlu konfirmasi. **Perlu konfirmasi:** form resmi memakai kode TAIF-2026/2027-XX, sedangkan Spesifikasi Modul 04 BAA mengetik kode bebas (mis. TASI-2627-103). **Use case terkait:** UC-M00-18 Lihat Profil Akun; UC-M03-01 Petakan Mahasiswa ke Kelompok.
 
### FR-M03-11 — Tambahan · Sprint S4 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus menyediakan satu ruang per kelompok yang terbuka sejak kelompok terbentuk dan aktif bertahap: (a) info anggota dan pengajuan judul; (b) status usulan setelah judul diajukan atau dipilih; (c) setelah pembimbing dipublikasikan, jadwal bimbingan, unduh template form, MoM, LA mingguan, feedback, dan dokumen kerja. Seluruh data kelompok berlabel group_id dan hanya ditampilkan kepada kelompok tujuan.
 
**Aktor:** MHS, PBB (KOOR: asumsi) · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* TAIF-1 baru terbentuk, *When* anggota membuka ruang, *Then* info anggota dan Ajukan judul tampil; bimbingan terkunci
 
- **AC2 (Sukses):** *Given* pembimbing sudah dipublikasikan, *When* anggota/pembimbing membuka ruang, *Then* jadwal, unduh template, MoM, LA mingguan, feedback, dan dokumen aktif
 
- **AC3 (Sukses):** *Given* satu anggota mengirim usulan/MoM/LA, *When* anggota lain membuka ruang, *Then* status yang sama terlihat dan notifikasi diterima
 
- **AC4 (Otorisasi):** *Given* bukan anggota/pembimbing TAIF-1, *When* membuka data TAIF-1, *Then* HTTP 403
 
- **AC5 (Otorisasi):** *Given* penguji TAIF-1, *When* membuka ruang, *Then* hanya judul, dokumen, dan jadwal sidang tampil
 
**Catatan / Asumsi:** Tahap (c) memakai fitur M04/M05 sesuai sprintnya; ruang kelompok dibangun bertahap (S4: tahap a–b, S5: tahap c). **Perlu konfirmasi:** fitur di luar Pembagian Modul, sehingga perlu persetujuan klien. **ASUMSI:** Koordinator TA prodi tetap dapat membuka ruang semua kelompok prodinya untuk memantau, memberi feedback LA, dan membatalkan MoM/LA dengan alasan (FR-M04-03, FR-M04-06, FR-M04-13); perlu konfirmasi tim. **Terkait:** NFR-26 (isolasi data per kelompok). **Use case terkait:** UC-M03-02 Unggah Usulan Judul; UC-M03-18 Buka Ruang Kelompok.
 
### FR-M03-12 — Tambahan · Sprint S5
 
**Pernyataan:** Sistem harus menyediakan menu Anak bimbingan bagi dosen berupa tabel per kelompok (nomor, nama kelompok, seluruh anggota dalam satu baris, judul, peran Pembimbing 1/2, status) dengan tautan nama kelompok ke ruang kelompok. Hanya kelompok yang pembimbingnya sudah dipublikasikan yang tampil.
 
**Aktor:** PBB · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* dosen Pembimbing TAIF-1 dan TAIF-3, *When* membuka Anak bimbingan, *Then* kedua kelompok tampil dan bisa dibuka
 
- **AC2 (Gagal):** *Given* pembimbing belum dipublikasikan, *When* menu dibuka, *Then* kelompok belum tampil
 
- **AC3 (Otorisasi):** *Given* kelompok bukan bimbingannya, *When* dibuka lewat URL, *Then* HTTP 403
 
**Catatan / Asumsi:** Tampilan mengacu tabel Anak Wali di CIS sebagai acuan desain saja (tanpa integrasi). **Use case terkait:** UC-M03-19 Lihat Daftar Anak Bimbingan.
 
### FR-M03-13 — Tambahan · Sprint – · Diubah (30 Nov 2026)
 
**Pernyataan:** Sistem sebaiknya menyediakan menu Anak penguji bagi dosen yang telah ditetapkan Koordinator TA sebagai Penguji 1/2 pada suatu kelompok, dengan tabel yang sama seperti Anak bimbingan (kolom Peran = Penguji 1/2), dan akses ruang kelompok terbatas pada judul, dokumen kerja, dan jadwal sidang. Dosen hanya melihat; penetapan dan perubahan nama penguji dilakukan Koordinator TA di Modul 2 (F07.1).
 
**Aktor:** DSN (peran Penguji 1/2); Koordinator TA (menetapkan penguji di Modul 2) · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* Koordinator TA menetapkan Bu Ranti sebagai Penguji 1 TAIF-2 di Modul 2, *When* ia membuka Anak penguji, *Then* TAIF-2 tampil dengan peran Penguji 1
 
- **AC2 (Sukses):** *Given* Bu Ranti pembimbing 2 kelompok dan penguji 3 kelompok, *When* Beranda dibuka, *Then* tampil “2 kelompok bimbingan · 3 kelompok uji”
 
- **AC3 (Sukses):** *Given* Bu Ranti Pembimbing 1 TAIF-1, *When* Modul 2 meminta calon penguji TAIF-1, *Then* daftar tanpa pembimbing TAIF-1
 
- **AC4 (Otorisasi):** *Given* penguji, *When* membuka MoM, LA, feedback, atau kelompok lain, *Then* HTTP 403
 
- **AC5 (Sukses):** *Given* dosen tidak punya penugasan penguji aktif, *When* sidebar tampil, *Then* menu Anak penguji tidak tampil; bila URL-nya dibuka langsung, halaman menampilkan “Belum ada kelompok yang diuji”
 
- **AC6 (Otorisasi):** *Given* dosen penguji, *When* mencoba menambah, mengubah, atau menghapus penguji dari menu Anak penguji atau lewat URL, *Then* ditolak (HTTP 403)
 
**Catatan / Asumsi:** **Koordinasi Kelompok 5:** Koordinator TA memetakan dan menginput nama penguji per kelompok di Modul 2 (M07, F07.1), memilih dari akun dosen yang sudah ada; tidak ada akun khusus penguji. Modul 1 menyimpan penugasan di group_lecturers (peran examiner_1/examiner_2, assigned_by = akun Koordinator) yang ditulis Modul 2 hanya lewat kontrak ExaminerAssignmentService, lalu menampilkannya di menu Anak penguji. **Aturan bisnis (BR-33):** pembimbing tidak boleh menguji kelompoknya sendiri; ditegakkan dua lapis, yaitu layanan menolak dengan HTTP 409 dan indeks unik (ta_group_id, lecturer_id) WHERE is_active mencegah satu dosen memegang dua peran aktif di satu kelompok. Modul 1 menyediakan daftar calon penguji per kelompok (ExaminerCandidateProvider) yang mengecualikan pembimbing kelompok itu. **Penjadwalan:** menu ini Should, tetapi kontrak ExaminerCandidateProvider dan ExaminerAssignmentService harus siap Sprint 5 karena dipakai F07.1 Modul 2. **Use case terkait:** UC-M03-20 Lihat Daftar Anak Penguji; UC-M03-21 Sediakan Daftar Calon Penguji.
 
## 3.5 M04 — Bimbingan, MoM & LA (Form Resmi)
 
### FR-M04-01 — Fitur F04.1 · Sprint S5
 
**Pernyataan:** Sistem harus mendukung penjadwalan sesi bimbingan: mahasiswa mengajukan slot, dosen mengonfirmasi, dengan mode daring atau luring.
 
**Aktor:** MHS, PBB · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* anggota mengajukan slot bimbingan, *When* pembimbing Konfirmasi/Tolak/Usulkan waktu lain, *Then* kedua pihak diberi notifikasi dan jadwal tampil
 
- **AC2 (Gagal):** *Given* slot di waktu yang sudah lewat, *When* dikirim, *Then* ditolak: “Waktu sudah lewat”
 
- **AC3 (Otorisasi):** *Given* dosen bukan pembimbing kelompok, *When* mengonfirmasi jadwal, *Then* HTTP 403
 
**Catatan / Asumsi:** Tampilan kalender terpadu adalah lingkup Modul 2 (F12.7), sehingga tidak dibuat di sini. **Use case terkait:** UC-M04-01 Ajukan Jadwal Bimbingan; UC-M04-02 Konfirmasi Jadwal Bimbingan.
 
### FR-M04-02 — Fitur F04.2 · Sprint S5 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus memungkinkan anggota kelompok mengunggah MoM setiap sesi bimbingan dalam bentuk file Form MoM resmi (Template MoM TA 2026) yang sudah diisi di luar sistem, beserta data ringkas sesi: tanggal, jam mulai–selesai, tempat/mode, anggota hadir, dan dosen narasumber. Sistem menghitung #sekuens (minggu ke-x, bimbingan ke-y) dan mengirim MoM ke Pembimbing Utama untuk disetujui.
 
**Aktor:** MHS · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* sesi sudah dikonfirmasi, *When* anggota mengunggah Form MoM terisi (DOCX/PDF), melengkapi data ringkas, lalu Kirim, *Then* status “Menunggu persetujuan Pembimbing”, #sekuens (mis. 03-05) tercatat, Pembimbing Utama diberi notifikasi
 
- **AC2 (Gagal):** *Given* file belum dilampirkan, tanggal di masa depan atau > 7 hari lalu, jam selesai ≤ jam mulai, atau tanpa anggota hadir/dosen narasumber, *When* Kirim, *Then* ditolak dan kolom disorot
 
- **AC3 (Gagal):** *Given* sesi belum dikonfirmasi, *When* membuat MoM, *Then* ditolak: “Sesi belum dikonfirmasi”
 
- **AC4 (Sukses):** *Given* MoM Dikembalikan dengan catatan, *When* anggota mengunggah ulang, *Then* status kembali “Menunggu persetujuan Pembimbing”
 
- **AC5 (Otorisasi):** *Given* bukan anggota, pembimbing kelompok, atau Koordinator prodi, *When* membuka MoM, *Then* HTTP 403
 
**Catatan / Asumsi:** Isi MoM (peserta rapat, topik diskusi 1–5, catatan, rencana tindak lanjut, blok “Dilaporkan oleh” dan “Menyetujui”) mengikuti Template MoM TA 2026 dan diisi di file; sistem tidak membuat atau mengisi form, dan tidak membaca isi file. **Asumsi:** data ringkas diisi ulang di sistem agar kehadiran, #sekuens, dan bimbingan valid dapat dihitung. **Perlu konfirmasi:** batas tanggal mundur 7 hari diambil dari Spesifikasi Modul 05 BAA. **Use case terkait:** UC-M04-04 Unggah MoM (Form MoM); UC-M04-09 Lihat MoM, LA & Formulir Bimbingan.
 
### FR-M04-03 — Fitur F04.3 · Sprint S5 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus memungkinkan Pembimbing Utama (Pembimbing 1) kelompok menyetujui MoM atau mengembalikannya dengan catatan; persetujuan tercatat di sistem (nama dan waktu) sebagai pengganti tanda tangan “Menyetujui” pada Form MoM. Pembimbing Pendamping dan Koordinator TA dapat melihat; Koordinator dapat membatalkan MoM yang sudah disetujui dengan alasan.
 
**Aktor:** PBB (Utama), KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* MoM menunggu persetujuan, *When* Pembimbing Utama memilih Setujui, *Then* MoM terkunci, nama dan waktu tercatat, kehadiran dihitung bimbingan valid
 
- **AC2 (Gagal):** *Given* Pembimbing Utama memilih Kembalikan, *When* tanpa catatan, *Then* ditolak; dengan catatan, MoM berstatus Dikembalikan
 
- **AC3 (Otorisasi):** *Given* Pembimbing Pendamping, Koordinator, atau dosen lain, *When* menekan Setujui/Kembalikan, *Then* HTTP 403 (hanya melihat)
 
- **AC4 (Sukses):** *Given* MoM sudah disetujui tetapi tidak sah, *When* Koordinator memilih Batalkan dengan alasan, *Then* status Dibatalkan, tidak dihitung, anggota dan pembimbing diberi notifikasi
 
- **AC5 (Gagal):** *Given* MoM sudah disetujui, *When* anggota mengubahnya, *Then* ditolak karena terkunci
 
**Catatan / Asumsi:** **Aturan bisnis:** hanya Pembimbing Utama yang menyetujui MoM (keputusan tim; menggantikan validasi oleh Koordinator TA). Pembatalan oleh Koordinator wajib disertai alasan. **Asumsi:** Pembimbing Utama = Pembimbing 1 hasil penetapan FR-M03-04; kelompok dengan satu pembimbing memakai pembimbing itu. Policy memeriksa Pembimbing Utama lewat kontrak GroupAccessGate. **Perlu konfirmasi:** Pembagian Modul menulis aktor PBB pada F04.3, sejalan dengan keputusan ini. **Use case terkait:** UC-M04-06 Setujui / Kembalikan MoM; UC-M04-07 Hitung Bimbingan Valid (include/extend); UC-M04-09 Lihat MoM, LA & Formulir Bimbingan.
 
### FR-M04-04 — Fitur F04.4 · Sprint – · Diubah (form resmi)
 
**Pernyataan:** Sistem sebaiknya memungkinkan anggota mencatat Rencana Tindak Lanjut dari Form MoM (maks. 3 per MoM) sebagai action item dan melacaknya dari sesi ke sesi.
 
**Aktor:** MHS, PBB · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* MoM lalu punya action item Terbuka, *When* anggota membuka halaman unggah MoM baru, *Then* action item tampil dan dapat ditandai Selesai
 
- **AC2 (Gagal):** *Given* action item tanpa deskripsi, atau lebih dari 3 untuk satu MoM, *When* disimpan, *Then* ditolak dan disorot
 
**Catatan / Asumsi:** Action item mengikuti bagian Rencana Tindak Lanjut pada Template MoM TA 2026. **Use case terkait:** UC-M04-05 Lacak Action Item.
 
### FR-M04-05 — Fitur F04.5 · Sprint S6 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus menghitung jumlah bimbingan valid setiap mahasiswa terhadap minimum dari konfigurasi sebagai syarat layak maju; bimbingan valid adalah MoM yang disetujui Pembimbing Utama (tidak dibatalkan) dengan mahasiswa tercatat hadir.
 
**Aktor:** Sistem · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* minimum 8 dan mahasiswa hadir di 6 MoM disetujui Pembimbing Utama, *When* halaman kelompok dibuka, *Then* tampil “6 dari 8 bimbingan”
 
- **AC2 (Gagal):** *Given* mahasiswa tidak hadir, atau MoM menunggu persetujuan, Dikembalikan, atau Dibatalkan, *When* progres dihitung, *Then* sesi itu tidak dihitung
 
- **AC3 (Sukses):** *Given* Modul 2 memanggil layanan kesiapan, *When* hasil dikembalikan, *Then* angka bimbingan sama dengan di halaman kelompok
 
**Catatan / Asumsi:** Sumber minimum: IF 2.2 kewajiban 3 dan SI 2.1 kewajiban 8 (8 kali per semester); TE (10 kali per fase per mahasiswa). LA tidak dihitung sebagai bimbingan. **Perlu konfirmasi:** Spesifikasi Modul 05 BAA menghitung bimbingan saat MoM disimpan dan target 8 hanya indikator; Modul 1 menghitung setelah disetujui Pembimbing Utama. **Use case terkait:** UC-M04-07 Hitung Bimbingan Valid (include/extend); UC-M04-08 Lihat Progres Bimbingan Valid; UC-M05-07 Sediakan Status Kesiapan Maju.
 
### FR-M04-06 — Fitur F04.6 · Sprint S6 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus memungkinkan Pembimbing Utama menyetujui LA mingguan kelompok (FR-M04-12) atau mengembalikannya dengan catatan; persetujuan tercatat di sistem (nama dan waktu) sebagai pengganti tanda tangan “Menyetujui” pada Form LA. Pembimbing Pendamping dan Koordinator TA dapat melihat; Koordinator dapat membatalkan dengan alasan.
 
**Aktor:** PBB (Utama), KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* LA menunggu persetujuan, *When* Pembimbing Utama memilih Setujui, *Then* LA terkunci, nama dan waktu tercatat, anggota diberi notifikasi
 
- **AC2 (Gagal):** *Given* Pembimbing Utama memilih Kembalikan, *When* tanpa catatan, *Then* ditolak; dengan catatan, LA berstatus Dikembalikan dan dapat diunggah ulang
 
- **AC3 (Otorisasi):** *Given* Pembimbing Pendamping, Koordinator, atau dosen lain, *When* menekan Setujui/Kembalikan, *Then* HTTP 403
 
- **AC4 (Sukses):** *Given* Koordinator memilih Batalkan dengan alasan, *When* disimpan, *Then* LA berstatus Dibatalkan dan kelompok diminta mengunggah ulang
 
**Catatan / Asumsi:** LA kini berbentuk Template LA TAIF 2026/2027 per kelompok per minggu, sehingga prioritas naik dari Should ke Must (menggantikan validasi LA oleh Koordinator). Frekuensi LA mingguan; parameter frekuensi di FR-M01-01 bernilai default mingguan. **Asumsi:** Pembimbing Utama = Pembimbing 1. **Use case terkait:** UC-M04-19 Setujui / Kembalikan LA.
 
### FR-M04-07 — Fitur F04.7 · Sprint S6
 
**Pernyataan:** Sistem harus memungkinkan mahasiswa mengunggah formulir/rekap bimbingan per fase dan mengirimkannya ke Koordinator TA untuk divalidasi (persetujuan tercatat di sistem, bukan tanda tangan digital); pembimbing kelompok dapat melihatnya, dan formulir dapat diunduh aktor yang berhak.
 
**Aktor:** MHS, KOOR, PBB · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* mahasiswa mengunggah formulir bimbingan TA-I, *When* Koordinator menyetujui, *Then* status Disetujui dengan nama dan waktu; dapat diunduh pihak berhak
 
- **AC2 (Sukses):** *Given* mahasiswa menyiapkan formulir, *When* halaman kelompok dibuka, *Then* daftar MoM tervalidasi tampil sebagai rujukan
 
- **AC3 (Gagal):** *Given* Minta revisi, *When* tanpa catatan, *Then* ditolak
 
- **AC4 (Otorisasi):** *Given* pembimbing memvalidasi atau pengguna tak berhak membuka, *When* permintaan dikirim, *Then* HTTP 403
 
**Catatan / Asumsi:** Formulir disubmit ke Koordinator TA; persetujuan tercatat di sisi Koordinator (bukan tanda tangan digital); pembimbing melihat. Sistem tidak membuat formulir PDF dari template. Kandidat potong bila velocity Sprint 5 di bawah target. **Use case terkait:** UC-M04-09 Lihat MoM, LA & Formulir Bimbingan; UC-M04-11 Unggah Formulir Bimbingan per Fase; UC-M04-12 Validasi Formulir Bimbingan.
 
### FR-M04-08 — Fitur F04.8 · Sprint S6 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus menyediakan pemantauan bagi Koordinator atas kelompok yang tidak memiliki MoM disetujui atau tidak mengunggah LA mingguan dalam N minggu.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* N = 2 minggu, *When* Koordinator membuka pemantauan, *Then* tampil kelompok tanpa MoM disetujui/LA selama 2 minggu
 
- **AC2 (Sukses):** *Given* filter tahap atau pembimbing, *When* diterapkan, *Then* hanya kelompok sesuai yang tampil
 
- **AC3 (Otorisasi):** *Given* Pembimbing atau Mahasiswa, *When* membuka pemantauan, *Then* HTTP 403
 
**Catatan / Asumsi:** Sumber: kewajiban Koordinator memantau dan menilai kepatuhan (IF/SI 2.4 butir 5; TE 2.4.4 butir 5). Pengingat otomatis termasuk FR-M04-15 (Should). **Use case terkait:** UC-M04-16 Pantau Kelompok Tidak Aktif.
 
### FR-M04-10 — Fitur F04.10 · Sprint S5 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus menyediakan unduhan template form resmi BAA (Template MoM TA, Template LA TAIF, dan Surat Pernyataan Siap Maju SEMPRO untuk Modul 2) dalam format DOC/DOCX per prodi dan periode; Koordinator TA mengunggah dan mengganti template. Sistem tidak mengisi template dan tidak membuat PDF terisi.
 
**Aktor:** KOOR, MHS, PBB · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* template MoM dan LA aktif untuk S1IF, *When* mahasiswa menekan Unduh Template, *Then* file DOCX asli terunduh tanpa diisi sistem
 
- **AC2 (Sukses):** *Given* Koordinator mengunggah template LA baru (DOCX ≤ 5 MB), *When* menyimpan, *Then* versi baru aktif untuk prodi dan periode itu; versi lama tidak ditawarkan
 
- **AC3 (Gagal):** *Given* file bukan DOC/DOCX atau > 5 MB, *When* diunggah, *Then* ditolak dengan alasannya
 
- **AC4 (Gagal):** *Given* template belum diunggah, *When* halaman unduh dibuka, *Then* tombol nonaktif: “Template belum tersedia, hubungi Koordinator TA”
 
- **AC5 (Otorisasi):** *Given* selain Koordinator prodi, *When* mengunggah atau mengganti template, *Then* HTTP 403
 
**Catatan / Asumsi:** Menggantikan template agenda MoM. Keputusan tim: sistem hanya menyediakan tombol unduh template sesuai form resmi; mahasiswa mengisi di komputer lalu mengunggah file terisi ke tujuan submit-nya (FR-M04-02, FR-M04-12). **Asumsi:** template resmi 2026/2027 dimuat lewat seeder; pengelola template adalah Koordinator TA (perlu konfirmasi apakah BAAF juga). **Use case terkait:** UC-M04-17 Kelola Template Form Resmi; UC-M04-20 Unduh Template Form Resmi.
 
### FR-M04-11 — Fitur F04.11 · Sprint –
 
**Pernyataan:** Sistem sebaiknya menyinkronkan jadwal bimbingan ke Google Calendar.
 
**Aktor:** MHS, PBB · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* akun Google Calendar terhubung, *When* jadwal dikonfirmasi, *Then* acara masuk ke Google Calendar
 
- **AC2 (Gagal):** *Given* sinkronisasi gagal, *When* jadwal dikonfirmasi, *Then* jadwal tetap tersimpan dan pesan gagal tampil
 
**Catatan / Asumsi:** **Perlu konfirmasi:** perlu dipastikan apakah kampus memakai Google Workspace. **Catatan:** sinkronisasi terjadi saat jadwal dikonfirmasi («extend» ke Konfirmasi Jadwal Bimbingan). **Use case terkait:** UC-M04-03 Sinkronkan Jadwal ke Google Calendar.
 
### FR-M04-12 — Fitur F04.12 · Sprint S5 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus memungkinkan setiap kelompok mengunggah satu LA mingguan per minggu dalam bentuk file Form LA resmi (Template LA TAIF 2026/2027) yang sudah diisi (rincian kegiatan, hasil, dokumentasi, kesimpulan); minggu ke- dan perioda diambil dari timeline (FR-M01-03). LA menggantikan Laporan MoM Mingguan.
 
**Aktor:** MHS · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* LA minggu ke-5 belum ada, *When* anggota mengunggah Form LA terisi sebelum tenggat, *Then* status “Menunggu persetujuan Pembimbing”; Pembimbing Utama dan Koordinator diberi notifikasi
 
- **AC2 (Sukses):** *Given* tenggat sudah lewat, *When* LA diunggah, *Then* diterima dengan label Terlambat
 
- **AC3 (Gagal):** *Given* LA minggu itu sudah ada (bukan Dikembalikan) atau file belum dilampirkan, *When* dikirim, *Then* ditolak
 
- **AC4 (Otorisasi):** *Given* bukan anggota kelompok, *When* mengunggah LA, *Then* HTTP 403
 
**Catatan / Asumsi:** Requirement langsung Koordinator TA; bukan kandidat potong. Halaman unggah menampilkan perioda minggu dan daftar MoM disetujui sebagai rujukan pengisian. LA tidak dihitung sebagai bimbingan. **Perlu konfirmasi:** tenggat default (usulan Jumat 23.59 WIB); Spesifikasi Modul 05 BAA memakai batas 7 hari setelah minggu berakhir. **Use case terkait:** UC-M04-09 Lihat MoM, LA & Formulir Bimbingan; UC-M04-13 Unggah LA Mingguan (Form LA).
 
### FR-M04-13 — Fitur F04.13 · Sprint S5 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus memungkinkan Koordinator TA memberi feedback pada setiap LA mingguan dengan tipe Evaluasi, Arahan, atau Catatan Perkembangan; anggota kelompok dan pembimbing kelompok dapat melihat feedback tersebut.
 
**Aktor:** KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* LA sudah diunggah, *When* Koordinator memberi feedback (Evaluasi/Arahan/Catatan), *Then* feedback tampil berlabel pada LA; anggota dan pembimbing diberi notifikasi
 
- **AC2 (Gagal):** *Given* tipe atau isi feedback kosong, *When* disimpan, *Then* ditolak dan kolom disorot
 
- **AC3 (Otorisasi):** *Given* anggota/pembimbing membalas, atau penguji/kelompok lain membuka, *When* permintaan dikirim, *Then* HTTP 403
 
- **AC4 (Keamanan):** *Given* feedback berisi HTML/skrip, *When* disimpan, *Then* isi disanitasi dan skrip tidak berjalan
 
**Catatan / Asumsi:** Feedback Koordinator kini melekat pada LA (bukan Laporan MoM Mingguan); tidak ada fitur balas diskusi. Persetujuan LA oleh Pembimbing Utama (FR-M04-06) terpisah dari feedback. **Use case terkait:** UC-M04-14 Beri Feedback LA.
 
### FR-M04-14 — Fitur F04.14 · Sprint S6 · Diubah (form resmi)
 
**Pernyataan:** Sistem harus menyimpan riwayat LA mingguan beserta status persetujuan dan feedback yang dapat difilter per minggu dan tahap.
 
**Aktor:** MHS, PBB, KOOR · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* ada LA minggu ke-1 s.d. 6, *When* difilter per minggu/tahap, *Then* LA tampil terbaru dulu dengan status, label Terlambat, dan feedback
 
- **AC2 (Gagal):** *Given* LA sudah disetujui Pembimbing Utama, *When* anggota menggantinya, *Then* ditolak karena terkunci
 
**Catatan / Asumsi:** Requirement langsung Koordinator TA; bukan kandidat potong. **Use case terkait:** UC-M04-15 Lihat Riwayat LA & Feedback.
 
### FR-M04-15 — Fitur F04.15 · Sprint – · Diubah (form resmi)
 
**Pernyataan:** Sistem sebaiknya memungkinkan Koordinator mengatur tenggat LA mingguan, mengirim pengingat otomatis, dan menampilkan rekap kelompok yang belum mengunggah.
 
**Aktor:** KOOR, Sistem · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* tenggat Jumat 23.59, *When* Kamis jam yang sama, *Then* kelompok yang belum mengunggah LA mendapat pengingat
 
- **AC2 (Sukses):** *Given* tenggat lewat, *When* Koordinator membuka rekap, *Then* daftar kelompok yang belum mengunggah LA tampil
 
- **AC3 (Gagal):** *Given* format jam tenggat salah, *When* disimpan, *Then* ditolak dengan pesan validasi
 
**Catatan / Asumsi:** **Use case terkait:** UC-M04-18 Atur Tenggat & Pengingat LA.
 
*Tabel 3.2 Hak akses LA mingguan (Form LA), persetujuan Pembimbing Utama, dan feedback Koordinator TA (diperiksa Policy di server)*
 
| **Aksi** | **Anggota kelompok** | **Pembimbing kelompok** | **Koordinator prodi** | **Penguji / kelompok lain** |
| --- | --- | --- | --- | --- |
| Mengunggah LA mingguan (Form LA) | Ya | Tidak | Tidak | Tidak |
| Menyetujui / mengembalikan LA | Tidak | Ya (Pembimbing Utama saja) | Tidak (dapat membatalkan dengan alasan) | Tidak |
| Melihat LA dan feedback | Ya | Ya | Ya | Tidak (HTTP 403) |
| Memberi feedback (Evaluasi / Arahan / Catatan Perkembangan) | Tidak | Tidak | Ya | Tidak |
| Mengatur tenggat LA | Tidak | Tidak | Ya | Tidak |
 
## 3.6 M05 — Dokumen Kerja & Pemeriksaan
 
### FR-M05-01 — Fitur F05.1 · Sprint S6
 
**Pernyataan:** Sistem harus memungkinkan mahasiswa mengunggah dokumen per tahap sesuai checklist konfigurasi (FR-M01-04).
 
**Aktor:** MHS · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* jendela Seminar Proposal terbuka, *When* halaman unggah dibuka, *Then* checklist dengan status per item tampil dan file dapat diunggah
 
- **AC2 (Sukses):** *Given* item “per kelompok”, *When* satu anggota mengunggah, *Then* item terpenuhi untuk semua anggota (item “per mahasiswa” diunggah masing-masing)
 
- **AC3 (Gagal):** *Given* jendela tutup, *When* halaman unggah dibuka, *Then* tombol unggah nonaktif
 
**Catatan / Asumsi:** Pedoman saat ini memakai eCourse dan Google Drive untuk pengumpulan (IF 6.2.1; SI 7.2.1); fitur ini menggantikannya untuk dokumen sebelum asesmen. Pengumpulan artefak akhir setelah sidang adalah lingkup Modul 2 (M11). **Use case terkait:** UC-M05-01 Unggah Dokumen per Tahap.
 
### FR-M05-03 — Fitur F05.3 · Sprint S6
 
**Pernyataan:** Sistem harus memungkinkan pembimbing me-review dokumen: memberi komentar, menyetujui, atau meminta revisi.
 
**Aktor:** PBB · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* dokumen “Menunggu review”, *When* pembimbing berkomentar dan Setujui, *Then* keputusan tercatat dan mahasiswa diberi notifikasi
 
- **AC2 (Sukses):** *Given* dokumen Perlu revisi, *When* diunggah ulang, *Then* status kembali “Menunggu review”
 
- **AC3 (Gagal):** *Given* Minta revisi, *When* tanpa catatan, *Then* ditolak: “Catatan wajib diisi”
 
- **AC4 (Otorisasi):** *Given* dosen bukan pembimbing kelompok, *When* memberi keputusan, *Then* HTTP 403
 
**Catatan / Asumsi:** Validasi isi dokumen sepenuhnya oleh aktor sesuai pedoman (pembimbing untuk dokumen kerja); sistem hanya mencatat keputusan. **Use case terkait:** UC-M05-03 Review Dokumen Kerja.
 
### FR-M05-04 — Fitur F05.4 · Sprint S6 · Diubah (form resmi; konfirmasi klien 24 Nov 2026)
 
**Pernyataan:** Sistem harus menerima unggahan bukti hasil cek Turnitin (similarity) dan deteksi GenAI beserta persentasenya, yang divalidasi langsung oleh Koordinator TA prodi (Lolos/Tidak lolos); Dosen Pembimbing cukup mengetahui lewat notifikasi dan tampilan hasil tanpa hak memutuskan. Sistem menandai persen di atas batas konfigurasi (FR-M01-04) sebagai peringatan, dan pengajuan terblokir selama hasil belum dinyatakan Lolos.
 
**Aktor:** MHS, KOOR (PBB: mengetahui) · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* bukti Turnitin 14% dan GenAI 6% (PDF/JPG/PNG) diunggah, *When* Koordinator TA menetapkan Lolos, *Then* turnitin_lolos dan genai_lolos = true beserta persennya pada layanan kesiapan; mahasiswa dan pembimbing diberi notifikasi
 
- **AC2 (Gagal):** *Given* bukti belum diunggah atau persen kosong/di luar 0–100, *When* dikirim, *Then* ditolak dan kolom disorot
 
- **AC3 (Sukses):** *Given* persen melebihi batas (mis. Turnitin 20%, GenAI 10%), *When* disimpan, *Then* peringatan “Melebihi batas” tampil; keputusan tetap oleh Koordinator TA
 
- **AC4 (Gagal):** *Given* Tidak lolos tanpa catatan, atau belum divalidasi, *When* disimpan / Modul 2 memeriksa, *Then* ditolak, atau siap_maju = false dengan alasannya
 
- **AC5 (Otorisasi):** *Given* Dosen Pembimbing kelompok itu, *When* mengirim keputusan Lolos/Tidak lolos, *Then* HTTP 403; pembimbing hanya melihat hasil dan bukti
 
- **AC6 (Otorisasi):** *Given* pengguna tidak berhak atau Koordinator prodi lain, *When* mengunduh bukti atau memvalidasi, *Then* HTTP 403
 
**Catatan / Asumsi:** Cek Turnitin dan GenAI dilakukan di luar sistem; data ini mengisi syarat 4 dan 5 Surat Pernyataan Siap Maju SEMPRO (Modul 2). Pedoman: asesmen tidak dilakukan bila batas terlampaui (IF 4.5; SI 5.5; TE Tabel 17). **Aturan bisnis:** validasi langsung oleh Koordinator TA, tidak melalui Dosen Pembimbing; Dosen Pembimbing cukup mengetahui (konfirmasi klien, 24 Nov 2026). **Perlu konfirmasi:** batas GenAI untuk S1SI dan S1TE (form IF: ≤ 10%); Spesifikasi Modul 06 BAA memakai batas Turnitin 20% Proposal dan 15% Laporan/Artikel. **Use case terkait:** UC-M05-05 Unggah Hasil Turnitin & GenAI; UC-M05-06 Validasi Hasil Turnitin & GenAI.
 
### FR-M05-05 — Fitur F05.5 · Sprint S5
 
**Pernyataan:** Sistem harus memvalidasi tipe, ukuran, dan penamaan file sebelum menyimpannya.
 
**Aktor:** Sistem · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* item mengizinkan PDF maks. 10 MB, *When* PDF 4 MB diunggah, *Then* tersimpan dengan nama internal NIM_Tahap_Jenis_vN
 
- **AC2 (Gagal):** *Given* file 14 MB atau tipe MIME palsu (.exe → .pdf), *When* diunggah, *Then* ditolak sebelum disimpan dengan alasannya
 
**Catatan / Asumsi:** **Asumsi:** ukuran maksimum default 10 MB bila konfigurasi kosong. Konvensi penamaan TASI khusus S1SI (F01.9) ditunda. **Catatan:** dijadwalkan Sprint 5 karena dipakai FR-M02-02 dan FR-M00-05. Use case Validasi Tipe, Ukuran & Nama File di-include oleh semua use case unggah. **Use case terkait:** UC-M05-02 Validasi Tipe, Ukuran & Nama File.
 
### FR-M05-06 — Fitur F05.7 · Sprint –
 
**Pernyataan:** Sistem sebaiknya menampilkan pratinjau dokumen di browser.
 
**Aktor:** Semua · **Prioritas:** Should
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* pengguna berhak atas PDF, *When* menekan Pratinjau, *Then* PDF terbuka di browser
 
- **AC2 (Otorisasi):** *Given* pengguna tidak berhak, *When* membuka pratinjau, *Then* HTTP 403
 
**Catatan / Asumsi:** **Use case terkait:** UC-M05-04 Pratinjau Dokumen.
 
### FR-M05-08 — Fitur F05.9 · Sprint S6 · Diubah (form resmi); 26 Nov 2026
 
**Pernyataan:** Sistem harus menyediakan layanan kesiapan maju per kelompok (kontrak publik App\Contracts\Modul1 ReadinessService dengan DTO, dan endpoint /api/v1 yang setara) yang mengembalikan siap_maju beserta data untuk Surat Pernyataan Siap Maju SEMPRO: identitas kelompok (kode resmi, judul, anggota, Pembimbing Utama/Pendamping), status dokumen proposal, lampiran rangkuman paper, hasil Turnitin dan GenAI, sertifikat TOEFL per anggota, dan jumlah bimbingan valid.
 
**Aktor:** Sistem (dipakai Modul 2) · **Prioritas:** Must
 
**Kriteria penerimaan:**
 
- **AC1 (Sukses):** *Given* proposal disetujui, Turnitin dan GenAI Lolos, TOEFL semua anggota terunggah, bimbingan cukup, *When* Modul 2 memanggil layanan, *Then* siap_maju = true beserta status, persen, dan tautan bukti per syarat
 
- **AC2 (Gagal):** *Given* satu anggota belum unggah TOEFL atau baru 6 dari 8 bimbingan, *When* layanan dipanggil, *Then* siap_maju = false dengan alasan per syarat dan per anggota
 
- **AC3 (Sukses):** *Given* syarat yang dinilai dari isi dokumen (Bab 1–3, ≥ 16 rujukan IEEE, ≥ 7 paper), *When* layanan dipanggil, *Then* hanya status dan tautan dokumen dikembalikan; penilaian dicentang pembimbing di Modul 2
 
- **AC4 (Otorisasi):** *Given* pemanggil di luar kontrak, atau token/pengguna tidak berhak atas kelompok, *When* memanggil layanan, *Then* HTTP 403
 
**Catatan / Asumsi:** Surat Pernyataan Siap Maju SEMPRO (No. Form SEMPRO-00-SPM-2627) diisi dan diputuskan Dosen Pembimbing di Modul 2 (F06.3), termasuk mode pelaksanaan (Luring/Hibrida/Daring) dan surat keterangan magang untuk daring. Modul 1 tidak membuat surat. Dipakai juga gate F06.2 dan dashboard M12. **Asumsi:** sertifikat TOEFL dan lampiran rangkuman paper adalah item dokumen wajib tahap Seminar Proposal (FR-M01-04), TOEFL bersifat per mahasiswa. **Perlu konfirmasi:** struktur keluaran disepakati dengan Kelompok 5; data contoh lewat seeder sejak awal Sprint 4. **Use case terkait:** UC-M04-07 Hitung Bimbingan Valid (include/extend); UC-M05-07 Sediakan Status Kesiapan Maju.
 
# 4. Non-Functional Requirements
 
Bagian ini memuat 26 NFR (18 Must, 8 Should). Setiap NFR memiliki metrik dan cara pengukuran agar dapat diverifikasi pada pengujian Sprint 7. Kecuali disebut lain, NFR berlaku untuk seluruh sub-modul M00–M05.
 
| **ID NFR** | **Kategori** | **Pernyataan** | **Metrik / Cara Pengukuran** | **Prioritas** |
| --- | --- | --- | --- | --- |
| **NFR-01** | Performance | Halaman web merespons dengan cepat pada beban puncak. | Waktu respons p95 ≤ 3 detik untuk 100 pengguna konkuren; diukur dengan uji beban (k6/JMeter) pada skenario login, beranda, dan daftar LA mingguan. | Must |
| **NFR-02** | Performance | Layanan data yang dipakai Modul 2 merespons cepat. | Waktu eksekusi p95 ≤ 1 detik untuk layanan kesiapan maju serta kueri konfigurasi dan kelompok TA pada data uji NFR-04; diukur dengan uji beban halaman yang memakainya (50 permintaan/detik). | Must |
| **NFR-03** | Performance | Unggah dan unduh dokumen tidak membuat pengguna menunggu lama. | Unggah file 10 MB ≤ 15 detik pada koneksi 10 Mbps; unduh file 10 MB dimulai ≤ 2 detik; diukur dengan stopwatch/log server pada 10 kali percobaan. | Should |
| **NFR-04** | Capacity | Sistem menampung data seluruh prodi FITE dalam beberapa periode tanpa penurunan kinerja. | Dengan data uji ≥ 1.000 akun, 3 prodi, dan 2 periode, NFR-01 tetap terpenuhi. **Asumsi:** angka volume adalah estimasi. | Should |
| **NFR-05** | Security | Kontrol akses ditegakkan di server, bukan hanya di tampilan. | 100% route web dan aksi Livewire memiliki middleware autentikasi dan Policy/Gate; uji Pest untuk Policy dan uji otorisasi negatif (lintas peran, lintas kelompok, lintas prodi) menghasilkan 0 kebocoran data. | Must |
| **NFR-06** | Security | Sistem terlindung dari kerentanan web umum (OWASP Top 10). | Pemindaian OWASP ZAP baseline: 0 temuan berisiko High; semua form memakai token CSRF; query memakai Eloquent/parameter binding; output di-escape oleh Blade. | Must |
| **NFR-07** | Security | Kerahasiaan data terjaga saat dikirim dan disimpan. | Seluruh trafik melalui TLS ≥ 1.2; kolom sensitif tidak terbaca pada dump basis data; kunci enkripsi tidak ada di repositori (diperiksa dengan pencarian kode). | Must |
| **NFR-08** | Security | Sesi yang ditinggalkan berakhir otomatis. | Sesi idle berakhir setelah 120 menit; pengguna diarahkan ke login dan data form yang belum disimpan diperingatkan. **Asumsi:** durasi mengikuti default Laravel. | Should |
| **NFR-09** | Auditability | Setiap keputusan approval dapat ditelusuri dari data fitur masing-masing (pelaku, waktu, dan catatan tersimpan pada MoM, LA, formulir, usulan, dan penetapan), tanpa modul audit trail terpusat. | 100% aksi setujui/tolak/minta revisi menyimpan pelaku, waktu, dan catatan pada datanya; diverifikasi dengan 20 aksi uji. | Must |
| **NFR-10** | Usability – Efisiensi | Tugas inti dapat diselesaikan dengan sedikit langkah. | Tugas inti (unggah LA mingguan, ajukan jadwal bimbingan, setujui MoM, unggah dokumen, beri feedback) dapat dicapai ≤ 3 klik dari beranda dan diselesaikan ≤ 5 klik; diperiksa dengan walkthrough per peran. | Must |
| **NFR-11** | Usability – Learnability | Pengguna baru dapat memakai sistem tanpa pelatihan khusus. | Uji usability Sprint 7 dengan ≥ 5 peserta per peran utama (MHS, PBB, KOOR, BAAF): ≥ 80% skenario tugas inti selesai tanpa bantuan pada percobaan pertama. | Must |
| **NFR-12** | Usability – Kepuasan | Pengguna merasa sistem mudah digunakan. | Skor System Usability Scale (SUS) rata-rata ≥ 70 dari peserta uji NFR-11. | Should |
| **NFR-13** | Usability – Visibilitas status | Pengguna selalu tahu posisi prosesnya dan apa yang harus dilakukan berikutnya. | Setiap objek proses (pendaftaran, usulan judul, MoM, LA, dokumen) menampilkan status dengan label teks dan warna, beserta keterangan langkah berikutnya (mis. “Menunggu persetujuan Pembimbing” untuk MoM dan LA, “Menunggu review” untuk dokumen kerja). Diperiksa dengan checklist per halaman. | Must |
| **NFR-14** | Usability – Pencegahan & pemulihan kesalahan | Sistem mencegah kesalahan dan membantu pengguna memperbaikinya. | Setiap form: pesan validasi di samping kolom yang salah dan menjelaskan cara memperbaikinya; isian tidak hilang saat validasi gagal; aksi yang tidak dapat dibatalkan (kirim, setujui, tolak, nonaktifkan) meminta konfirmasi. 100% form lolos review checklist. | Must |
| **NFR-15** | Usability – Konsistensi & bahasa | Antarmuka konsisten dan memakai bahasa yang dikenal pengguna. | Seluruh teks dalam Bahasa Indonesia dengan istilah sesuai pedoman TA; format tanggal “14 November 2026” dan zona waktu WIB; posisi tombol aksi utama dan warna status seragam. Evaluasi heuristik Nielsen oleh 2 evaluator: 0 temuan severity ≥ 3. | Must |
| **NFR-16** | Usability – Responsif | Fitur yang sering dipakai mahasiswa dan dosen nyaman diakses dari ponsel. | Halaman LA mingguan, jadwal bimbingan, MoM, feedback Koordinator, unduh template, dan notifikasi tampil tanpa scroll horizontal pada lebar 360 px; target sentuh ≥ 44×44 px. | Must |
| **NFR-17** | Accessibility | Antarmuka dapat diakses pengguna dengan keterbatasan penglihatan atau tanpa mouse. | Skor Lighthouse Accessibility ≥ 90 pada 10 halaman utama; kontras teks ≥ 4,5:1 (WCAG 2.1 AA); semua form dapat dioperasikan dengan keyboard dan memiliki label. | Should |
| **NFR-18** | Compatibility | Sistem berjalan di browser yang umum dipakai. | Skenario uji tugas inti lulus pada dua versi terbaru Chrome, Firefox, Edge, dan Safari (desktop) serta Chrome Android. | Must |
| **NFR-19** Diubah (30 Nov 2026) | Reliability – Integritas data | Proses bertingkat tidak meninggalkan data setengah jadi. | Perubahan status dan approval dijalankan dalam transaksi basis data yang dipegang Service pemanggil, sehingga fitur yang dipanggil tidak menyimpan setengah proses. Aturan unik ditegakkan constraint PostgreSQL 17 di migrasi Sequelize (partial unique index, UNIQUE NULLS NOT DISTINCT, CHECK constraint, dan FK komposit): satu periode aktif per prodi, pasangan periode–prodi konsisten di tabel kelompok dan konfigurasi, satu keanggotaan kelompok aktif per mahasiswa, satu usulan judul aktif per kelompok, satu pemegang per peran pembimbing (P1 ≠ P2, pembimbing ≠ penguji), satu akun Koordinator aktif per prodi, satu template aktif per jenis, satu LA per kelompok per minggu, #sekuens MoM unik, satu hasil Turnitin/GenAI per dokumen, dan satu pendaftaran aktif per periode. Pelanggaran ditolak (HTTP 409). Uji kegagalan di tengah proses: 0 data tidak konsisten. | Must |
| **NFR-20** Diubah (30 Nov 2026) | Reliability – Ketersediaan | Sistem tersedia saat dibutuhkan selama periode TA. | Ketersediaan ≥ 99% pada pukul 07.00–22.00 WIB selama periode TA, diukur dengan uptime monitor. **Asumsi:** bergantung pada VPS kampus (Docker Compose: Nginx, PHP-FPM, PostgreSQL 17). | Should |
| **NFR-21** | Reliability – Pemulihan | Data dapat dipulihkan bila terjadi kegagalan. | Backup basis data dan file harian dengan retensi 30 hari; RPO ≤ 24 jam, RTO ≤ 4 jam; uji restore berhasil minimal satu kali sebelum demo. | Should |
| **NFR-22** | Maintainability – Configurability | Perbedaan pedoman antarprodi ditangani lewat konfigurasi, bukan kode. | 0 percabangan kode berdasarkan kode prodi (diperiksa code review/pencarian kode); prodi uji baru dapat dikonfigurasi lengkap ≤ 1 jam tanpa deploy ulang. | Must |
| **NFR-23** Diubah (30 Nov 2026) | Maintainability | Kode mudah dipelihara oleh kedua tim dalam satu repositori. | Kode mengikuti PSR-12 (Laravel Pint tanpa error) dan disusun modular monolith per modul dan fitur (app/Modules/Modul1/Features/<Fitur>, 19 fitur Modul 1): MVC, Service Class, Form Request, dan kontrak. Satu fitur hanya memakai fitur lain lewat kontrak (interface + DTO); model Eloquent privat pada fitur pemiliknya (kecuali App\Models\User), dan setiap tabel punya satu fitur pemilik. Aturan batas fitur diperiksa tes Arch Pest: 0 pelanggaran. Skema database, termasuk tabel bawaan Laravel, spatie/laravel-permission, dan Sanctum, hanya diubah lewat migrasi Sequelize di folder /schema dalam repositori yang sama; php artisan migrate diblokir. Data awal dimuat lewat Laravel seeder. Uji Pest memakai PostgreSQL 17 dengan DatabaseTransactions dan lulus di GitHub Actions pada setiap pull request. | Should |
| **NFR-24** Diubah (30 Nov 2026) | Interoperability | Kontrak integrasi dengan Kelompok 5 stabil dan terdokumentasi. | Modul 2 mengakses Modul 1 hanya lewat kontrak publik App\Contracts\Modul1 (interface + DTO) dan REST API v1 dengan Laravel Sanctum (ability modul1:*, FR-M00-15); keduanya memanggil Service dan Policy yang sama. Kontrak internal App\Modules\Modul1\Contracts tidak dipakai Modul 2 (diperiksa tes Arch). Skema tabel bersama terdokumentasi (ERD v1.7 dan migrasi Sequelize); perubahan kontrak publik atau skema yang dipakai Kelompok 5 hanya lewat pull request berlabel ack:k5 yang disetujui Kelompok 5. Uji kontrak (DTO) lulus di CI. **Perlu konfirmasi:** daftar kontrak publik dan prefix nama route disetujui Kelompok 5; struktur API disetujui dosen PABWE. | Must |
| **NFR-25** | Security | Kata sandi seluruh akun tidak pernah tersimpan dalam bentuk yang dapat dibaca. | 100% kata sandi di tabel pengguna berformat hash bcrypt (cost ≥ 10) atau Argon2id; pencarian kata sandi uji di dump basis data dan log menghasilkan 0 temuan; diperiksa dengan uji Pest dan inspeksi basis data. | Must |
| **NFR-26** | Security | Seluruh data kelompok (usulan judul, jadwal, MoM, LA, feedback, dokumen, dan notifikasi kelompok) harus berlabel group_id, dan sistem hanya menampilkan data yang group_id-nya sama dengan kelompok pengguna (anggota, pembimbing yang sudah dipublikasikan, dan Koordinator prodi sebagai asumsi). Penguji hanya melihat judul, dokumen, dan jadwal sidang. | Uji Pest Policy: 100% permintaan lintas group_id (ganti ID di URL, aksi Livewire langsung) menghasilkan HTTP 403; uji pada setiap tipe data kelompok. | Must |
 
# 5. Kebutuhan Antarmuka dengan Modul 2
 
Integrasi dengan Kelompok 5 memakai dua jalur di atas Service yang sama: kontrak publik App\Contracts\Modul1 (interface + DTO) sebagai satu-satunya jalur internal Modul 2 ke Modul 1, dan REST API v1 (/api/v1) dengan token Laravel Sanctum berability modul1:* untuk klien API (FR-M00-15). Kedua modul berada dalam satu aplikasi Laravel (modular monolith Blade + Livewire, pola app/Modules/<Modul>/Features/<Fitur>) dan satu repositori dengan database PostgreSQL 17; skema dikelola migrasi Sequelize dan Modul 2 tidak membaca atau menulis tabel Modul 1 secara langsung. Kontrak internal App\Modules\Modul1\Contracts hanya untuk antar fitur Modul 1. Pola modul, PostgreSQL 17, dan ability token disetujui Kelompok 5 (30 November 2026). Kontrak dan keluaran layanan diisi data contoh lewat seeder sejak awal Sprint 4 agar Kelompok 5 tidak perlu menunggu implementasi. Daftar kontrak publik masih menunggu persetujuan Kelompok 5 dan dibekukan sebelum Sprint 5.
 
| **Antarmuka** | **FR terkait** | **Dipakai Modul 2 untuk** | **Siap paling lambat** |
| --- | --- | --- | --- |
| Skema data bersama: Pengguna, Peran, Prodi, Periode, KelompokTA, Tahap (ERD v1.7 PostgreSQL 17, migrasi Sequelize termasuk tabel bawaan Laravel, spatie, dan Sanctum) | FR-M00-02, FR-M00-04, FR-M03-04 | Seluruh modul | Akhir Sprint 3 (bersama Kelompok 5) |
| Autentikasi dan peran: sesi Fortify, token Sanctum (ability modul1:* / modul2:*), spatie/laravel-permission (satu peran global per akun; akun Koordinator per prodi), Policy/Gate | FR-M00-01, FR-M00-02, FR-M00-10, FR-M00-15 | Login dan otorisasi Modul 2 | Sprint 4 |
| Kontrak publik App\Contracts\Modul1 (interface + DTO: ReadinessService, TimelineWindowService, ConfigurationReader, GroupAccessGate, ExaminerCandidateProvider, ExaminerAssignmentService, FileStorageService, FileAccessService, NotificationService, AnnouncementService; usulan PeriodReader) dan REST API v1 (/api/v1, Sanctum): satu-satunya jalur Modul 2 ke data dan layanan Modul 1 | FR-M00-15, FR-M00-12 | Seluruh modul Modul 2 dan klien API | Sprint 4 (daftar kontrak publik dibekukan sebelum Sprint 5, perlu disetujui Kelompok 5) |
| Middleware proteksi route dan aksi Livewire (Policy, Form Request, CSRF, rate limiting, abilities:modul1:*) | FR-M00-12 | Semua halaman Modul 2 | Sprint 4 |
| Konfigurasi tahapan, timeline, rantai approval (ConfigurationReader, TimelineWindowService) | FR-M01-02, FR-M01-03 | M06, M07, M12 | Sprint 4 |
| Dokumen wajib per tahap (ConfigurationReader::requiredDocumentsForStage) | FR-M01-04 | M06, M07, M12 | Sprint 5 (data contoh sejak Sprint 4) |
| Konfigurasi bobot, rubrik, skala nilai dari snapshot kelompok (ConfigurationReader::snapshotForGroup) | FR-M01-06, FR-M01-07 | M08, M10 | Sprint 5 |
| Data kelompok TA, judul, dan pembimbing (GroupAccessGate) | FR-M03-04 | M06, M07, M08 | Sprint 4 |
| Kontrak/Service pengumuman berlampiran (pengganti publikasi surat), penyimpanan file (signed URL), dan notifikasi | FR-M00-05, FR-M00-07, FR-M00-08 | SK Penguji, berita acara, surat, dan undangan diterbitkan sebagai pengumuman berlampiran | Sprint 5 |
| Kontrak kesiapan maju (ReadinessService) dan data Surat Pernyataan Siap Maju SEMPRO: identitas kelompok, status dokumen proposal dan rangkuman paper, Turnitin, GenAI, TOEFL per anggota, bimbingan valid | FR-M05-08, FR-M05-04, FR-M04-05 | Gate F06.2, Surat Pernyataan Siap Maju (F06.3), dashboard M12 | Sprint 6 (data contoh sejak Sprint 4) |
| Penyimpanan template form resmi (Surat Pernyataan Siap Maju SEMPRO DOC/DOCX per prodi dan periode) | FR-M04-10 | Unduh template Surat Pernyataan Siap Maju oleh Dosen Pembimbing di F06.3 (bila Modul 2 memakai template dari Modul 1) | Sprint 5 (perlu disepakati dengan Kelompok 5) |
| Kontrak ExaminerCandidateProvider: daftar calon penguji per kelompok, yaitu dosen aktif prodi tanpa Pembimbing 1/2 kelompok tersebut, beserta jumlah kelompok yang sedang diuji | FR-M03-04, FR-M03-13 | Penetapan dewan penguji oleh Koordinator (M07, F07.1) | Sprint 5 (perlu disepakati dengan Kelompok 5) |
| Data penetapan dosen penguji per kelompok (peran Penguji 1/2): **disimpan Modul 1** (group_lecturers, examiner_1/examiner_2), **ditulis Modul 2** lewat kontrak ExaminerAssignmentService (Koordinator TA menginput nama penguji di F07.1; pelanggaran BR-33 ditolak HTTP 409) | FR-M03-13, FR-M03-11 | Penyimpanan hasil penetapan penguji F07.1; menu Anak penguji dan akses terbatas ruang kelompok di Modul 1 | Sprint 5 (kontrak siap walau menu Anak penguji masih Should) |
| Keputusan tanpa generator surat dan tanpa tanda tangan digital | FR-M00-08, FR-M03-07 | Berdampak pada F00.8 dan F00.9 di Pembagian Modul (SK Penguji, berita acara, QR verifikasi) | Dikonfirmasi pada sprint review berikutnya |
 
Arah sebaliknya: Modul 1 membaca status hasil asesmen per tahap yang dicatat Kelompok 5 lewat kontrak publik Modul 2 App\Contracts\Modul2\AssessmentStatusProvider (usulan, perlu disepakati Kelompok 5) untuk menampilkan kemajuan tahap TA.
 
# 6. Keterlacakan FR terhadap Sprint
 
Tabel ini membantu tim dan dosen memeriksa bahwa setiap Must memiliki FR dan target sprint. Pembagian modul menetapkan 12 / 15 / 14 Must; setelah penyesuaian lingkup (fitur yang dikeluarkan, FR-M05-05 dimajukan ke Sprint 5, enam FR tambahan, FR-M04-10 dan FR-M04-06 menjadi Must karena form resmi, serta FR-M00-15 REST API v1 dan kontrak Modul 1), sebarannya menjadi 16 / 19 / 12 Must. Sprint 4 dan Sprint 5 melebihi target; bila velocity tidak cukup, FR-M03-11 tahap (a)–(b) tetap Sprint 4 dan sisanya digeser ke Sprint 5, dan FR-M04-13 dapat digeser ke Sprint 6. Fitur yang dikeluarkan dari lingkup tidak tercantum. Kontrak penguji (ExaminerCandidateProvider, ExaminerAssignmentService) dikerjakan di Sprint 5 walaupun FR-M03-13 berstatus Should.
 
| **Sprint** | **Jumlah** | **FR** | **Fokus** |
| --- | --- | --- | --- |
| **Sprint 4** | 16 | FR-M00-01, FR-M00-02, FR-M00-03, FR-M00-04, FR-M00-10, FR-M00-12, FR-M00-15, FR-M01-01, FR-M01-02, FR-M01-03, FR-M03-02, FR-M03-03, FR-M03-04, FR-M00-14, FR-M03-10, FR-M03-11 | Login, RBAC berbasis akun (akun Koordinator per prodi), data peserta dan dosen, master data, keamanan akun, proteksi akses, REST API v1 + Sanctum (ability modul1:*) dan kontrak publik Modul 1, konfigurasi profil dan tahapan, timeline + impor, pemetaan kelompok, usulan judul, penetapan pembimbing; Beranda, nama kelompok, ruang kelompok tahap (a)–(b) |
| **Sprint 5** | 19 | FR-M00-05, FR-M00-07, FR-M00-08, FR-M01-04, FR-M01-05, FR-M01-06, FR-M02-01, FR-M02-02, FR-M02-03, FR-M02-04, FR-M04-01, FR-M04-02, FR-M04-03, FR-M04-12, FR-M04-10, FR-M04-13, FR-M05-05, FR-M00-13, FR-M03-12 | File dan validasi file, notifikasi, lampiran surat pada pengumuman, dokumen wajib, syarat dan bobot, pendaftaran, unduh template form resmi, MoM (Form MoM) disetujui Pembimbing Utama, LA mingguan (Form LA) dan feedback Koordinator; pengumuman, menu Anak bimbingan, ruang kelompok tahap (c); kontrak penguji untuk Modul 2 |
| **Sprint 6** | 12 | FR-M00-11, FR-M01-07, FR-M03-07, FR-M04-05, FR-M04-06, FR-M04-07, FR-M04-08, FR-M04-14, FR-M05-01, FR-M05-03, FR-M05-04, FR-M05-08 | Enkripsi, SK Pembimbing, bimbingan valid, persetujuan LA, formulir bimbingan, pemantauan, riwayat LA, dokumen serta Turnitin & GenAI, layanan kesiapan maju (data Surat Pernyataan Siap Maju) |
| **Should (–)** | 10 | FR-M01-08, FR-M03-01, FR-M03-06, FR-M03-08, FR-M03-09, FR-M04-04, FR-M04-11, FR-M04-15, FR-M05-06, FR-M03-13 | Dikerjakan bila semua Must pada sprint berjalan selesai |
 
Pengujian Sprint 7 memverifikasi seluruh kriteria penerimaan FR Must serta NFR Must, termasuk demo keamanan (FR-M00-10, FR-M00-11, FR-M00-12) dan uji usability (NFR-10 sampai NFR-16).