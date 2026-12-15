# Modul 2 (M06–M12) — Acuan Dokumentasi: Kondisi Sistem Sebenarnya

| | |
|---|---|
| **Tujuan** | Sumber acuan untuk menyelaraskan PRD, ERD, CDM/PDM, FR/NFR, User Story, Use Case/Class/Activity Diagram, SRS, dan dokumen lain dengan **apa yang benar-benar sudah dibangun** di sistem. |
| **Cakupan** | Modul 2 · M06 Pengajuan → M12 Dashboard/Monitoring/Laporan (Kelompok 5), ditambah titik sambung dengan Modul 1 (Kelompok 4). |
| **Snapshot** | Cabang `main` pada commit `df66be7`, **15 Desember 2026**. Pembaruan dari snapshot sebelumnya (PR #142, commit `9b1ef5c`, 12 Desember 2026): 99 commit, termasuk PR #143–#150, perbaikan temuan SQA DEF-BB-001–008, kontrak status asesmen untuk Modul 1 (T6-13), dan PRD v3. Ringkasan perubahan ada di bagian 6.4. |
| **Dasar** | Dibaca langsung dari kode (`app/Modules/Modul2`, `app/Contracts/Modul1`, `config/`, `routes`), migrasi `schema/migrations`, basis data lokal `ta_fite`, riwayat git, hasil demo, dan hasil uji SQA. |

> **Cara membaca.** Bila dokumen ini berbeda dengan PRD v2 / ERD v2.1 / `build-tracker-kel5.md`, **dokumen ini yang menggambarkan sistem**. PRD terbaru adalah **PRD v3** (`docs/PRD_Modul_2_M06-M12_v3.md`, 15 Des 2026), acuan uji SQA; SRS v3 sudah usang dan sedang diperbaiki tim lain. Setiap perbedaan penting diberi tanda **⚠ Deviasi**. Hal yang belum diputuskan tim diberi tanda **❓ Perlu keputusan** (lihat bagian 12). `build-tracker-kel5.md` terakhir diperbarui 5 Des 2026 dan sudah usang.

**Legenda status:**
✅ **Dibangun** (ada halaman/logika dan tes) · 🟡 **Dibangun sebagian** · 🙈 **Disembunyikan** (diputuskan tidak ditampilkan) · ⛔ **Tidak dibangun / dikeluarkan dari lingkup**

---

## 1. Ringkasan

| Hal | Nilai |
|---|---|
| Sub-modul dibangun | 7 (M06–M12), folder `Submissions`, `Scheduling`, `Assessment`, `Revisions`, `FinalGrades`, `Graduation`, `Progress` |
| Fitur PRD v3 | 40 (35 Must, 5 Should; sama dengan v2.2). **38 dibangun** (✅); **F10.6** tidak ada halaman; **F11.5** disembunyikan; keduanya berstatus *Backlog (Should)* di PRD v3 (lihat bagian 5) |
| Halaman tambahan (dari Figma/demo, di luar daftar fitur PRD) | Anak Bimbingan, Anak Penguji, Daftar Hadir BAAF, tautan sidang daring (Zoom), Verifikasi Artefak BAAF (bagian 5.6) |
| Tabel basis data Modul 2 | **29 tabel** aktif (bagian 7); **0 view** |
| Route bernama `m2.*` | 29 route: **26 halaman asli** dan **3 masih prototipe** (`m2.revisions.mine`, `m2.revisions.overdue`, `m2.sessions.scores`; bagian 10) |
| Berkas tes Modul 2 | 67 berkas Pest (seluruh repositori: 122 berkas); CI `main` hijau pada `df66be7` (15 Des) |
| Kontrak Modul 2 → Modul 1 | **1** (`AssessmentStatusProvider`, bagian 8.4); baru sejak T6-13 |
| Fitur lama yang dihapus | F00.9 tanda tangan digital, F06 verifikasi BAAF (pengajuan), F07 deteksi bentrok, F08.10, F09.5, F11.6 arsip, hash nilai, kolom Fakta rubrik |

---

## 2. Teknologi

| Lapisan | Teknologi | Versi / keterangan |
|---|---|---|
| Bahasa | PHP | `^8.3` (terpasang 8.5.x) |
| Kerangka kerja | Laravel | `^13.0` (13.44) · **modular monolith** |
| UI reaktif | Livewire | `^4.4` · komponen bernama `<livewire:modul2-<fitur>::nama>` |
| Komponen UI | Flux (livewire/flux) | `2.13.1` |
| JS ringan | Alpine.js (bawaan Livewire) | untuk dialog, unggah, pratinjau |
| CSS | Tailwind CSS | `^4.0.0` via `@tailwindcss/vite` |
| Bundler | Vite | `^7.0.7` |
| Font | Inter Variable | `@fontsource-variable/inter` |
| Pratinjau berkas | PDF.js (`resources/js/pratinjau-pdf.js`), `docx-preview ^0.3.7`, gambar | komponen `file-link` milik Modul 1 |
| Ekspor Excel | OpenSpout | `openspout/openspout ^5.15` |
| Autentikasi | Laravel Fortify `^1.44`, Sanctum `^4.0` | |
| Peran & izin | spatie/laravel-permission `^8.5` | peran: `mahasiswa`, `dosen`, `koordinator`, `baaf` |
| Basis data | **PostgreSQL** (layanan lokal 18; dokumen ERD menyebut 17). Nama basis data lokal **`ta_fite`** (tes: `ta_fite_test`), sebelumnya `ta_paperless` | skema dikelola **Sequelize** di folder `schema/` (migrasi JS), bukan migrasi Laravel |
| Antrean | `QUEUE_CONNECTION=sync` (tanpa worker) | |
| Cache & sesi | file (`CACHE_STORE=file`, `SESSION_DRIVER=file`) | penting: lihat bagian 7.3 |
| Penjadwal | Laravel Scheduler | `m2:revisions-check-deadlines` pukul 07.00 WIB |
| Pengujian | Pest `^4.7` + `DatabaseTransactions` pada PostgreSQL asli | CI GitHub Actions (jalan untuk push/PR ke `main` dan `develop`); laporan cakupan lewat `composer test:report`, folder `coverage/` tidak dimasukkan ke git |
| Gaya kode | Laravel Pint | |
| Zona waktu | Disimpan **UTC** (`timestamptz`), ditampilkan **WIB** | |

---

## 3. Arsitektur dan konvensi

- **Modular monolith.** `Modul2ServiceProvider` memuat otomatis setiap folder di `app/Modules/Modul2/Features/<Fitur>`: `bindings.php`, `routes/web.php`, `Views` (namespace `modul2-<slug>`), dan komponen Livewire. Route mendapat prefiks nama `m2.`.
- **Struktur per fitur:** `Data/` (DTO, enum), `Http/` (controller), `Livewire/` (halaman), `Models/` (Eloquent), `Policies/`, `Services/` (logika bisnis), `Views/`.
- **Komunikasi dengan Modul 1 hanya lewat kontrak** `App\Contracts\Modul1\*` (bagian 8). Mode kontrak diatur `MODUL1_CONTRACTS` (`auto` | `fake`); mode `fake` memakai `SampleData` untuk tes tanpa basis data.
- **Otorisasi berlapis:** peran spatie di route (`role:...`), lalu `GroupAccessGate` (anggota / pembimbing 1/2 / penguji 1/2 / koordinator) di dalam service.
- **Berkas** disimpan lewat `FileStorageService` Modul 1; hak akses ditentukan resolver `FileAccessResolver` milik tiap fitur Modul 2 yang diberi tag `modul1.file_access` (bagian 8.3).
- **Pelanggaran aturan bisnis** memakai `RuleViolationException` (HTTP 409) dan validasi memakai `ValidationException` (422). Pelanggaran otorisasi memakai `NotAuthorizedException` (403).
- **Riwayat/audit:** kolom `decision_history jsonb` pada entitas utama, ditambah tabel riwayat eksplisit.

---

## 4. Aktor, peran, dan alur

### 4.1 Aktor

| Aktor | Akun (`AccountType`) | Peran spatie | Peran dalam kelompok (`GroupRole`) |
|---|---|---|---|
| Mahasiswa | `student` | `mahasiswa` | `member` |
| Dosen Pembimbing 1 = **Ketua Sidang** | `lecturer` | `dosen` | `primary_supervisor` |
| Dosen Pembimbing 2 | `lecturer` | `dosen` | `secondary_supervisor` |
| Dosen Penguji 1 / 2 | `lecturer` | `dosen` | `examiner_1`, `examiner_2` |
| Koordinator TA | `coordinator` | `koordinator` | `coordinator` (per prodi) |
| BAAF | `baaf` | `baaf` | `baaf` (lintas prodi FITE) |

Ketua Sidang selalu Pembimbing 1 (BR-09). Penetapan penguji dilakukan di **Modul 1** (menu Kelompok › Penguji), bukan di Modul 2.

### 4.2 Model tahap

Empat kegiatan asesmen, dua fase:

| Fase | Urutan | Kegiatan |
|---|---|---|
| TA-I | 1 | Seminar Proposal |
| TA-I | 2 | Sidang TA-I |
| TA-II | 3 | Seminar Hasil |
| TA-II | 4 | Sidang TA-II |

- Ada satu **tahap kelima bernama "Artefak Akhir"** (mode `timeline_only`) pada konfigurasi prodi. Ia **bukan kegiatan asesmen**: hanya wadah checklist artefak M11, dan **dikecualikan dari semua kueri asesmen** berdasarkan namanya (`lower(name) <> 'artefak akhir'`).
- Tahap yang belum ada di konfigurasi prodi tetap ditampilkan Modul 2 dengan **ID negatif** (`ExamRoomWorkspace::stages()`), dan dianggap "belum dikonfigurasi" sehingga tidak mengunci revisi.
- Urutan tahap selalu mengikuti `stages.order`, bukan ID.
- **Sejak 13 Des:** Modul 1 punya *sub-tahap* di bawah tiap tahap utama. Halaman Modul 2 dan snapshot kelompok (kontrak publik) **hanya membaca empat tahap utama**; sub-tahap tidak pernah menjadi kegiatan asesmen (`stages.parent_stage_id` kosong).

### 4.3 Alur utama (as built)

```
M06  Mahasiswa mengajukan (tahap aktif) → Gate otomatis → Pembimbing: Layak/Siap Maju
     → Koordinator: approval  ── ditolak? → mahasiswa memperbaiki → kembali ke penolak
M07  Koordinator menyusun hari & jam → BAAF menetapkan ruangan/tautan Zoom → BAAF publikasi jadwal
M08  Ruang Ujian: berkas sidang → daftar hadir → pelaksanaan & lembar masukan → rubrik/nilai
     → (nilai terkunci) → berita acara + keputusan (Ketua Sidang) → konfirmasi 3 dosen
M09  Lulus Dengan Perbaikan → revisi terbuka → mahasiswa unggah + tanggapan → persetujuan seluruh dosen
     → tahap berikutnya terbuka
M10  Koordinator: nilai administrasi → rekap nilai akhir → finalisasi → publikasi ke mahasiswa
M11  Mahasiswa: artefak → Pembimbing 1 setujui → BAAF verifikasi → BAAF terbitkan STMS & SKL
     → SIAP YUDISIUM
M12  Dashboard per peran, peringatan dini, statistik, ekspor rekap (berjalan sepanjang proses)
```

**Alur mahasiswa dianggap selesai saat SKL terbit dan mahasiswa berstatus "Siap yudisium" (M11).** M12 bukan tahap lanjutan.

---

## 5. Status fitur per sub-modul

Kolom **Halaman** memakai nama route (`m2.*`) dan URL. "Catatan as-built" hanya memuat hal yang membedakan sistem dari PRD atau yang penting untuk dokumen.

### 5.1 M06 — Pengajuan dan Approval Seminar/Sidang (`Submissions`)

| Fitur | Status | Halaman | Catatan as-built |
|---|---|---|---|
| F06.1 Pengajuan sesuai tahap aktif | ✅ | `m2.submissions.index` `/pengajuan-seminar-sidang` | Tab per tahap (selesai/aktif/terkunci). Berkas ikut diajukan ditampilkan dengan "Lihat". Satu pengajuan aktif per tahap (BR-02). |
| F06.2 Gate kelayakan otomatis | ✅ | (di halaman F06.1) | `EligibilityGateService`: dokumen lengkap, similarity lolos, bimbingan cukup (MoM minimum per tahap), lewat kontrak `ReadinessService`, `DocumentReader`. Lolos hanya bila `ReadinessService` menyatakan kelompok siap; sejak 13 Des syarat itu juga memuat **minimal 1 LA mingguan tervalidasi** (dihitung Modul 1), sedangkan syarat *Formulir bimbingan* **dihapus**. Gagal/API mati = tidak diteruskan (BR-03). |
| F06.3 Persetujuan Layak/Siap Maju | ✅ | `m2.submissions.approvals` `/persetujuan-pembimbing` | Hanya Pembimbing 1 kelompok. Penandaan lengkap/tidak per berkas dan catatan penolakan wajib. |
| F06.4 Approval Koordinator | ✅ | `m2.submissions.queue` `/pengajuan-sidang`, `m2.submissions.group` `/kelompok/{group}/pengajuan-sidang` | Antrean per prodi (**dibaca dari basis data**, bukan hanya cache, sejak 13 Des); berkas harus ditandai Lengkap sebelum Setujui; tolak butuh ≥1 berkas "Tidak lengkap" + catatan. |
| F06.5 Penolakan & pengajuan ulang | ✅ | (halaman F06.1) | **Pengajuan ulang kembali langsung ke pihak yang menolak** (Pembimbing atau Koordinator), tidak mengulang langkah yang sudah menyetujui; bila penolak tak tercatat, ke langkah pertama. Siklus (`cycle`) bertambah; riwayat penolakan tersimpan. |
| F06.6 Pelacakan status | ✅ | (halaman F06.1 + Ringkasan Asesmen) | Status dibaca dari **basis data bila cache kosong/tertinggal** (PR #141). Status tahap *selesai/aktif/terkunci* dan syarat tahap berikutnya kini dibaca lewat kontrak `AssessmentStatusProvider` (DEF-BB-003; bagian 8.4). |

**Status pengajuan (di aplikasi):** `draft`, `pending_supervisor`, `pending_baaf`*, `pending_coordinator`, `approved`, `rejected`.
\* ⚠ **Deviasi:** `pending_baaf`/`ApprovalStep::Baaf` masih ada di kode, tetapi **rantai bawaan = Pembimbing → Koordinator** (BR-04). Langkah BAAF hanya muncul bila konfigurasi prodi memasukkannya.

**Pencerminan ke basis data:** lihat bagian 7.3 (status 9 nilai di `assessment_submissions`).

**Jembatan M06 → M07:** pengajuan yang disetujui Koordinator menjadi `ready_to_schedule` dan masuk antrean "Perlu dijadwalkan".

**Pengajuan ulang setelah *Tidak Lulus dengan Seminar/Sidang Ulang* (DEF-BB-008):** keputusan itu menandai percobaan terakhir `retake_required` sehingga pengajuan lama tidak menahan pengajuan baru; pengajuan berikutnya dibuat sebagai percobaan baru (`attempt_no` = percobaan terakhir + 1). Alur ini membuka kembali pengajuan kegiatan yang sama.

### 5.2 M07 — Penjadwalan (`Scheduling`)

| Fitur | Status | Catatan as-built |
|---|---|---|
| F07.1 Susun hari & jam (Koordinator) | ✅ | Hanya untuk pengajuan yang disetujui dan dewan penguji sudah ada (BR-06). Dialog konfirmasi sebelum meneruskan ke BAAF. |
| F07.2 Ruangan & tautan daring (BAAF) | ✅ | Salah satu (ruangan atau tautan) wajib (BR-07). Ruangan dibaca dari kontrak `RoomReader` (master data Modul 1). |
| F07.3 Publikasi jadwal | ✅ | Jadwal belum lengkap tidak bisa dipublikasikan; dialog konfirmasi; notifikasi `m2.schedule.published`. |
| F07.4 Penjadwalan ulang (Should) | ✅ | Alasan wajib; riwayat di `schedule_changes`; notifikasi `m2.schedule.changed`. **Perubahan jadwal yang masih draf hanya diberitahukan ke BAAF**; kelompok baru diberi tahu bila jadwal sudah `published` (DEF-BB-005). |

Satu route untuk semua peran: `m2.schedules.index` `/jadwal-sidang` (`ScheduleIndexController` memilih tampilan per peran: Mahasiswa, Dosen, Koordinator, BAAF). Status jadwal: `draft` → `published` (kolom `assessment_schedules.status`).

### 5.3 M08 — Pelaksanaan Sidang, Penilaian, Keamanan Dokumen (`Assessment`)

**Ruang Ujian** (`m2.exam-room.show` `/ruang-ujian/{schedule}`, `m2.exam-room.group` `/ruang-ujian/kelompok/{group}`) memiliki 6 tab: **Ringkasan · Berkas sidang · Daftar hadir · Pelaksanaan & masukan · Keputusan & berita acara · Revisi**.

| Fitur | Status | Catatan as-built |
|---|---|---|
| F08.1 Akses berkas sidang | ✅ | Berkas dibaca dari `DocumentReader` (Modul 1); **terkunci sampai jadwal terbit**; pratinjau berkas tercatat (log audit) dan tersedia tombol *tandai semua sudah dipratinjau*. |
| F08.2 Daftar hadir | ✅ | **Diunggah Ketua Sidang dari templat Word** (PDF/JPG/PNG ≤10 MB). Unggahan tersimpan **sebagai draf** dulu, lalu dikirim dengan konfirmasi. Mengikuti Figma. |
| F08.3 Lembar masukan | ✅ | Per dosen per kelompok; berkas dari templat; berversi; dosen hanya melihat miliknya (dosen lain dibatasi); **mahasiswa dapat meninjau**. |
| F08.4 Form rubrik | ✅ | Penguji mengisi nilai 0–100 per butir; draf boleh tidak lengkap. ⚠ **Kolom "Fakta" dihapus** dan "Isi contoh (demo)" dihapus (PR #139); kolom `score_items.evidence` masih ada tetapi selalu kosong. |
| F08.5 Hitung nilai otomatis | ✅ | NS, NB, nilai sementara; bobot dari konfigurasi prodi; menyebut penilai yang belum mengirim (BR-12). |
| F08.6 Berita acara & keputusan | ✅ | **Ketua Sidang (Pembimbing 1)** mengunggah berita acara (nomor manual, unik) dan memilih hasil: `passed_without_revision`, `passed_with_revision`, `failed_retake`. **Dikonfirmasi Pembimbing 2, Penguji 1, Penguji 2** (3 konfirmasi) dengan **dialog "yakin?"**. Unggah ulang membatalkan konfirmasi. Tanpa tombol tolak. Unggahan juga berstatus draf. |
| F08.7 Penilaian proses pembimbingan | ✅ | Pembimbing: komponen NS + NB. |
| F08.8 Penilaian proses pengujian | ✅ | Penguji: komponen `examination`. |
| F08.9 Kunci & buka kunci | ✅ | `m2.score-locks.index` `/kunci-nilai`. Nilai terkunci saat dikirim; **tanpa hash** (ikut ERD). Koordinator melihat **daftar kelompok TA → Pratinjau → tabel nilai terkunci → Buka kunci dengan alasan wajib**; penilai lalu mengirim ulang. |
| F08.10 (dicabut v2.2) | ⛔ | Tabel `online_sessions` dan halaman `m2.online-sessions.show` `/sidang-daring/{schedule}` **dipertahankan** untuk menampilkan tautan Zoom. |

**Halaman pendukung dosen:** `m2.examination.index` `/asesmen/anak-penguji` (tampil untuk semua dosen; kosong bila tidak ada penugasan penguji), `m2.supervision.index` `/asesmen/anak-bimbingan` (peran pembimbing + tombol Buka ruang), (⚠ `/jadwal-sidang/{id}/nilai` `m2.sessions.scores` masih prototipe; pengisian nilai nyata ada di tab Ruang Ujian).
**Halaman BAAF:** `m2.attendance.index` `/daftar-hadir` (melihat daftar hadir; BAAF **tidak** melihat nilai, BR-18).

**Status lembar nilai:** `draft`, `locked`, `unlocked` · **Status lembar masukan:** `draft`, `submitted` · **Hasil asesmen:** tiga nilai di atas.

### 5.4 M09 — Revisi Pasca Sidang (`Revisions`)

| Fitur | Status | Catatan as-built |
|---|---|---|
| F09.1 Daftar revisi otomatis | ✅ | Revisi terbuka otomatis dari keputusan **Lulus Dengan Perbaikan** (sumber: file feedback dosen). |
| F09.2 Unggah revisi + tanggapan | ✅ | `m2.revisions.index` `/revisi`. **Per tahap**; tanggapan per lembar masukan; versi lama tetap; mahasiswa dapat meninjau lembar feedback, berita acara, dan berkas revisinya. Tanpa contoh demo. |
| F09.3 Approval revisi | ✅ | `m2.revisions.approvals` `/persetujuan-revisi` (tab "Revisi" berisi kelompok yang mengirim revisi, ada lencana) dan **langsung di tab Revisi Ruang Ujian**. Status: `in_progress`, `returned`, `completed`. |
| F09.4 Tenggat, pengingat, eskalasi | ✅ | Tenggat ditetapkan **Ketua Sidang di tab Revisi Ruang Ujian**; pemeriksaan harian 07.00 WIB (`m2:revisions-check-deadlines`) mengirim pengingat dan eskalasi ke Ketua Sidang. ⚠ Halaman `/pemantauan/revisi` (`m2.revisions.overdue`) **masih prototipe**. |

**Aturan kunci (⚠ keputusan tim):** tahap berikutnya terbuka **setelah revisi tahap sebelumnya disetujui seluruh dosen**. Tahap yang belum ada di konfigurasi prodi atau tahap "Artefak Akhir" **tidak mengunci** revisi.

### 5.5 M10 — Nilai Akhir (`FinalGrades`)

| Fitur | Status | Catatan as-built |
|---|---|---|
| F10.1 Nilai administrasi | ✅ | `m2.final-grades.index` `/nilai-akhir` (daftar kelompok), `m2.final-grades.show` `/nilai-akhir/{kelompok}`. Tabel menampilkan **nama + NIM**; simpan lewat **dialog konfirmasi**; tombol **Ubah** untuk mengedit. |
| F10.2 Rekap nilai akhir | ✅ | `FinalGradeCalculator`: bobot komponen dari konfigurasi prodi (contoh S1IF: 40% NS + 45% NB + 15% NAD), tanpa pembulatan antara; per fase TA-I/TA-II. |
| F10.3 Konversi huruf | ✅ | `GradeConverterService` memakai skala huruf prodi (`GradeBand`). **Batas lulus tidak ditulis mati: ia mengikuti baris `grade_scales` yang bertanda `is_min_pass`** (menurut PRD v3: **BC**, jadi lulus = `A, AB, B, BC`). ⚠ Sebelum 15 Des, template S1IF Modul 1 dan `ContractSampleSeeder` menandai **C** sebagai batas lulus sehingga C dinyatakan Lulus (DEF-BB-006). Template dan seeder sekarang BC; **skala yang sudah tersimpan di basis data tidak berubah otomatis** dan harus diperbarui Koordinator TA (Konfigurasi › Skala Nilai › Huruf minimum lulus › Simpan semua). Tanda `is_max_extra_window` (jendela Tambahan) tetap di C. Bukti: `tests/Features/Modul2/FinalGrades/BatasLulusSkalaNilaiTest.php`, seeder `Modul2NilaiBatasLulusDemoSeeder`. |
| F10.4 Finalisasi & publikasi | ✅ | Hanya bila semua nilai terkunci dan nilai administrasi terisi (BR-17). Mahasiswa melihat nilai hanya setelah dipublikasikan: `m2.final-grades.mine` `/nilai-saya` (**tanpa tabel skala huruf**; status ditampilkan "Lulus/Tidak lulus"). |
| F10.5 Ekspor nilai Excel | ✅ | `m2.final-grades.export` `/nilai-akhir/ekspor`; hanya Koordinator. |
| F10.6 Sanggahan nilai (Should) | ⛔ | **Hanya model/tabel (`grade_appeals`); tidak ada halaman maupun service.** |

### 5.6 M11 — Artefak Akhir dan Kelulusan (`Graduation`)

| Fitur | Status | Catatan as-built |
|---|---|---|
| F11.1 Checklist artefak | ✅ | `m2.artifacts.mine` `/artefak-akhir`. Butir dibaca dari **konfigurasi prodi**: Koordinator membuat tahap "Artefak Akhir" lalu mengisi Dokumen Wajib (format `url`/`link` = butir tautan). Unggah nyata (tanpa tombol contoh); lihat berkas / buka tautan. |
| F11.2 Persetujuan pembimbing | ✅ | Tab persetujuan artefak untuk Pembimbing 1 (`SupervisorArtifactReview`). Setelah pembimbing menyetujui, **BAAF diberi notifikasi** (DEF-BB-001). |
| ⚠ (di luar PRD v2) Verifikasi BAAF | ✅ | **`m2.graduation.index` `/kelulusan`**: BAAF menerima/mengembalikan per butir setelah pembimbing menyetujui. Status artefak: `not_uploaded → uploaded → supervisor_review → awaiting_baaf → accepted_by_baaf` (atau `needs_fix`). PRD v2 menghapusnya, tetapi **PRD v3 mempertahankannya** (AC-F11.2-01..03, AC-F11.4-01, BR-19, BR-21), sehingga kode kini sesuai PRD (bagian 12). |
| F11.3 STMS | ✅ | `m2.graduation.letters` `/kelulusan/surat`. ⚠ **Surat dibuat & ditandatangani di luar sistem; BAAF mengunggah PDF final (≤5 MB) per mahasiswa lalu menekan Kirim** — bukan dibuat generator F00.8 seperti BR-22. Nomor (mis. `112/STMS/FITE/VII/2027`) dan kode verifikasi (`SITA-STMS-…`) diberikan berurutan per jenis & tahun. Hanya untuk hasil Sidang TA-II ≥ Lulus Dengan Perbaikan (BR-20). Ada **draf surat** yang dapat ditinjau BAAF sebelum Kirim. |
| F11.4 SKL | ✅ | Idem; syarat artefak disetujui + nilai final **berstatus `published`** (BR-21; `LetterIssuance::gradesOk()`, DEF-BB-007, sebelumnya `finalized` ikut dihitung). ⚠ Daftar huruf lulus di gerbang SKL ditulis tetap di kode (`LetterIssuance::PASSING_LETTERS` = A, AB, B, BC), **tidak mengikuti `is_min_pass`**. Setelah **semua STMS dan SKL anggota kelompok terkirim**, kelompok ditandai `is_yudisium_ready` ("Siap yudisium") dan judul + abstrak dicatat ke `repository_entries`. |
| Halaman mahasiswa | ✅ | `m2.graduation.mine` `/kelulusan-saya` ("Kelulusan & Surat"): kartu STMS, kartu SKL, status siap yudisium. Menu terkunci sampai surat terbit. |
| F11.5 Repositori TA (Should) | 🙈 | **Menu Repositori TA disembunyikan** (PR #142); halaman prototipe dihapus. Data tetap dicatat di `repository_entries` (`is_published` selalu `false`; belum ada proses penayangan). |
| F11.6 Arsip digital (lama) | ⛔ | **Dihapus** (PRD v2: Perpustakaan di luar sistem; tabel `archive_handovers` tidak ada). Menu dan halaman "Arsip Digital" BAAF serta kartu "Arsip & repositori" mahasiswa dihapus (PR #142). |

### 5.7 M12 — Dashboard, Monitoring, dan Laporan (`Progress`)

| Fitur | Status | Catatan as-built |
|---|---|---|
| F12.1 Dashboard mahasiswa | ✅ | `m2.overview` `/ringkasan-asesmen` (Mahasiswa): timeline tahap, notifikasi, banner lulus. Beranda Modul 1 juga memuat banner "Tahap berjalan". |
| F12.2 Dashboard dosen | ✅ | Idem route, tampilan Dosen (bimbingan & ujian). |
| F12.3 Dashboard Koordinator | ✅ | Idem route, Koordinator: progres kelompok per tahap. Jika API Modul 1 gagal, menampilkan data terakhir beserta waktunya (AC-F12.3-03). |
| F12.4 Ekspor rekap TA & SK | ✅ | `m2.exports.index` `/ekspor`, `m2.exports.download` `/ekspor/unduh` (Koordinator dan BAAF). **Tanpa kolom nilai** (BR-18). Setiap ekspor dicatat di `report_exports` (jenis `ta_recap_sk`). |
| F12.5 Peringatan dini (Should) | ✅ | Pada dashboard Koordinator; notifikasi `m2.peringatan_dini`; tabel `early_warnings`. |
| F12.6 Statistik lintas prodi & periode (Should) | ✅ | `m2.reports` `/laporan` ("Monitoring & Statistik"), hanya Koordinator. |

Dashboard BAAF juga ada (`BaafDashboardService`, "Ringkasan Asesmen" BAAF).

---

## 6. Perubahan sepanjang pembangunan

### 6.1 Perubahan spesifikasi (PRD/ERD) yang berlaku

| Tanggal | Versi | Perubahan |
|---|---|---|
| 4 Des 2026 | PRD/ERD v2.0 | Dari 50 fitur menjadi 42. Dihapus: verifikasi BAAF pengajuan, penetapan penguji (→ Modul 1), deteksi bentrok, SK Penguji, ketersediaan dosen, beban penguji, F00.9 tanda tangan digital, F11.6 arsip, hash nilai. Baru: F07.1 (jadwal oleh Koordinator), F08.8 (penilaian proses pengujian). Hash SHA-256 nilai dibuang; kunci memakai status + `score_unlocks`. |
| 5 Des 2026 | v2.1 | Mengikuti Figma: daftar hadir, lembar masukan, berita acara, respons revisi, tenggat revisi oleh Ketua Sidang. F09.5 (perpanjangan tenggat) dihapus. ERD menjadi 28 tabel + 4 view. |
| 9 Des 2026 | v2.2 | F08.10 dihapus; 40 fitur (35 Must, 5 Should, 141 SP). |
| 15 Des 2026 | **PRD v3** | `docs/PRD_Modul_2_M06-M12_v3.md`. Tetap 40 fitur / 141 SP. Mempertahankan verifikasi artefak oleh BAAF, STMS/SKL diunggah BAAF (BR-22), SKL hanya bila nilai final dipublikasikan (BR-21), F10.6 dan F11.5 berstatus Backlog (Should). Dipakai sebagai acuan uji SQA. |

### 6.2 Keputusan acuan (dikonfirmasi tim)

| Topik | Mengikuti | Hasil |
|---|---|---|
| Daftar hadir, berita acara, tenggat & respons revisi | **Figma** | Unggah dari templat Word; konfirmasi 3 dosen; tenggat oleh Ketua Sidang |
| Kunci nilai | **PRD/ERD** | Tanpa hash |
| Rubrik | **PRD/ERD** | Tanpa kolom Fakta |
| Arsip Digital | **PRD/ERD** | Dihapus (11 Des) |
| Repositori TA | **Ditunda** | Disembunyikan (11 Des); tidak dibangun |
| Penerbitan STMS/SKL | **Praktik demo** | Unggah PDF oleh BAAF (bukan generator) |

### 6.3 Perbaikan hasil demo (temuan)

Kelompok perbaikan setelah demo 9–11 Des 2026 (nomor mengacu daftar temuan tim; detail ada di pesan commit `git log --grep "temuan demo"`):

| Temuan | Perbaikan |
|---|---|
| 11, 12, 14, 16, 21 | Ruang Ujian: tab Ringkasan terisi; tandai semua pratinjau; berkas contoh dihapus; unggahan daftar hadir/feedback/berita acara berstatus draf |
| 22 | Tenggat & persetujuan revisi langsung di tab Revisi Ruang Ujian |
| 23–25 | Halaman Revisi mahasiswa per tahap, tanpa contoh demo, tabel feedback rapi |
| 26 | Tab Revisi di Persetujuan berisi kelompok yang mengirim revisi, ada lencana |
| 27 | Tahap berikutnya terbuka setelah revisi tahap sebelumnya disetujui seluruh dosen |
| (tanpa nomor) | Tahap Artefak Akhir tidak dihitung sebagai asesmen; tahap di luar konfigurasi tidak mengunci revisi; urut tahap mengikuti `order` |
| 28 | Pengajuan ulang kembali ke pihak yang menolak (PR #140) |
| 29, 30 | Rubrik tanpa kolom Fakta & tanpa "Isi contoh"; konfirmasi berita acara memakai dialog (PR #139) |
| 31 | Kunci Nilai: daftar kelompok → Pratinjau → Buka kunci (PR #138) |
| 32, 33, 39 | Mahasiswa dapat meninjau lembar feedback, berita acara, berkas revisi, artefak; fitur contoh artefak dihapus (PR #136) |
| 34–38 | Nilai Akhir: daftar kelompok rapi, nilai administrasi nama + NIM dengan konfirmasi simpan, tombol Ubah jelas, nilai mahasiswa tanpa tabel skala (PR #137) |
| 40 | Tombol Unggah surat BAAF dapat ditekan; draf surat dapat ditinjau; kartu SKL sesuai desain (PR #135) |
| 41 | Status pengajuan dibaca dari basis data (PR #141) |
| 42 | Arsip Digital dihapus, Repositori TA disembunyikan (PR #142) |

### 6.4 Perubahan setelah snapshot 12 Desember (PR #143–#150 dan commit langsung ke `main`)

| Tanggal | Perubahan | Dampak pada dokumen |
|---|---|---|
| 13 Des | Gate pengajuan tidak lagi memeriksa Formulir bimbingan (dihapus dari Modul 1); kesiapan maju mensyaratkan minimal 1 LA mingguan tervalidasi | 5.1 |
| 13 Des | Modul 2 hanya membaca empat tahap utama; sub-tahap Modul 1 bukan kegiatan asesmen | 4.2 |
| 13 Des | Antrean pengajuan Koordinator membaca basis data, bukan hanya cache | 5.1 |
| 15 Des | **T6-13**: kontrak `AssessmentStatusProvider` + `DatabaseAssessmentStatusProvider` (status asesmen per tahap untuk Modul 1, tanpa data nilai) | 8.1, 8.4 |
| 15 Des | **DEF-BB-001** notifikasi BAAF setelah pembimbing menyetujui artefak; **DEF-BB-003** status tahap dibaca lewat provider; **DEF-BB-004** tampilan dasbor mahasiswa | 5.1, 5.6 |
| 15 Des | **DEF-BB-005** perubahan jadwal draf hanya ke BAAF; **DEF-BB-007** SKL butuh nilai `published`; **DEF-BB-008** Tidak Lulus dengan Seminar/Sidang Ulang membuka kembali pengajuan | 5.1, 5.2, 5.6, 7.3 |
| 15 Des | **DEF-BB-006** batas lulus: template S1IF, `ContractSampleSeeder`, dan fake kontrak Modul 1 memakai BC; DEF-BB-002 bukan defect (verifikasi BAAF memang ada di PRD v3) | 5.5 |
| 15 Des | PRD v3 ditambahkan; laporan cakupan keluar dari git; tes kesiapan maju Modul 1 tidak lagi bergantung jam (UTC vs WIB) | 6.1, 9 |
| 15 Des | Basis data lokal diganti nama menjadi `ta_fite` / `ta_fite_test` | 2, 9 |

Perubahan Modul 1 lain pada periode ini (Kelompok 4; tidak diuraikan di sini): validasi berjenjang MoM/LA, LA mingguan, sub-tahap dan syarat per tahap, template dokumen wajib, jendela Tambahan, penghapusan permanen akun, dan penyesuaian tampilan. Migrasi baru berikut milik Modul 1: `…027` sampai `…060` (M01, M03, M04, M05) dan `20261213000010`.

---

## 7. Data

### 7.1 Tabel Modul 2 yang aktif (29)

| Sub-modul | Tabel |
|---|---|
| M06 | `assessment_submissions`, `submission_approvals`, `submission_files`, `submission_gate_checks` |
| M07 | `assessment_schedules`, `schedule_changes` |
| M08 | `assessment_results`, `attendance_sheets`, `feedback_sheets`, `minutes_submissions`, `minutes_confirmations`, `online_sessions`, `score_sheets`, `score_items`, `score_unlocks`, `assessment_upload_drafts` |
| M09 | `revisions`, `revision_submissions`, `revision_responses`, `revision_approvals`, `revision_notifications` |
| M10 | `administration_scores`, `final_grades`, `grade_appeals` (belum dipakai) |
| M11 | `final_artifacts`, `graduation_letters`, `repository_entries` |
| M12 | `early_warnings`, `report_exports` |

### 7.2 Selisih dengan ERD v2.1 ⚠

| Item ERD | Kondisi nyata |
|---|---|
| `attendance_records` | **Tidak ada**; diganti `attendance_sheets` (migrasi `…017`) |
| `revision_extensions` | **Tidak ada** (F09.5 dihapus) |
| 4 view `v_student_dashboard`, `v_lecturer_dashboard`, `v_coordinator_progress`, `v_ta_statistics` | **Tidak ada**; dashboard dihitung di service PHP (`Progress/Services/*`) |
| `score_items.evidence` | Ada (migrasi `…018`), **tidak diisi** lagi sejak kolom Fakta dihapus |
| `administration_scores.note` | Ada (migrasi `…019-m10`) |
| `assessment_upload_drafts` | Tabel baru, tidak ada di ERD (draf unggahan Ruang Ujian, migrasi `…026`) |
| `archive_handovers` | Memang tidak ada (dihapus) |

Migrasi M2 di `schema/migrations`: `…010` M06, `…011` M07, `…012` M08, `…013` M09, `…014` M10, `…015` M11, `…016` M12, `…017` penyesuaian ERD 2.1, `…018` fakta butir, `…019` catatan nilai administrasi, `…026` draf unggahan.

### 7.3 Status dan penyimpanan pengajuan (penting untuk ERD/CDM/PDM) ⚠

- Tabel `assessment_submissions.status` (CHECK 9 nilai): `submitted`, `gate_failed`, `gate_passed`, `supervisor_approved`, `ready_to_schedule`, `rejected`, `scheduled`, `completed`, `retake_required`.
- **Status kerja M06 tidak hanya di tabel itu.** `SubmissionStore` menyimpan rekaman pengajuan (berkas, riwayat gate, keputusan pembimbing/koordinator) sebagai **JSON di file cache** (lokal) atau memori/sesi (tes). Setiap simpan **dicerminkan** ke `assessment_submissions` oleh `SubmissionDatabaseMirror` (bila `M2_MIRROR_SUBMISSIONS=true`, bawaan; dimatikan di `phpunit.xml`).
- Pemetaan: `PendingSupervisor→gate_passed`, `PendingBaaf/PendingCoordinator→supervisor_approved`, `Approved→ready_to_schedule`, `Rejected→rejected`; `Draft` tidak dicerminkan. Baris berstatus `scheduled`/`completed`/`retake_required` **tidak pernah diturunkan** oleh cermin. Penanda `retake_required` justru ditulis oleh `ExamRoomWorkspace` saat keputusan *Tidak Lulus dengan Seminar/Sidang Ulang* disimpan (dibatalkan bila waktu keputusan direset), dan dibaca `SubmissionDatabaseMirror::retakeAttempt()`.
- **Pembacaan:** `SubmissionStore::find()` memakai cache; bila cache kosong atau tertinggal dari basis data (mis. `cache:clear`, data diisi langsung), **status basis data dipakai** (PR #141). `retake_required` tidak dikembalikan agar mahasiswa dapat mengajukan lagi; rekaman cache dengan nomor percobaan sama atau lebih kecil dari percobaan ulang dibuang (DEF-BB-008).
- Akibatnya: untuk dokumen PDM, sumber kebenaran status = `assessment_submissions`; riwayat berkas/gate/keputusan rinci masih di store (`submission_files`, `submission_gate_checks`, `submission_approvals` belum menjadi sumber utama alur M06) ❓.

### 7.4 Aturan data penting

- Satu hasil: `assessment_results` per jadwal (keputusan + berita acara). Satu `final_grades` per mahasiswa per fase.
- `graduation_letters.type` ∈ `stms`, `skl`; `is_yudisium_ready` hanya pada SKL (CHECK). Baris dibuat **hanya saat Kirim** (tidak ada kolom status kirim); berkas yang belum dikirim cukup tersimpan sebagai berkas kelompok bernama `<NIM>_Umum_surat_<jenis>_v<n>`.
- `repository_entries`: satu per kelompok (UNIQUE `ta_group_id`).
- Nilai terkunci: `score_sheets.status = locked`; pembukaan kunci tercatat di `score_unlocks` (alasan wajib).
- Zona waktu: kolom `timestamptz` UTC.

---

## 8. Hubungan Modul 1 ↔ Modul 2

### 8.1 Kontrak Modul 1 yang dipakai Modul 2 (`App\Contracts\Modul1\*`)

| Kontrak | Fungsi (method utama) | Dipakai untuk | Implementasi Modul 1 |
|---|---|---|---|
| `Groups\GroupAccessGate` | `rolesIn`, `isMember`, `isPrimarySupervisor`, `isSecondarySupervisor`, `isExaminer`, `isCoordinatorOf`, `summary`, `summariesFor` | Otorisasi semua fitur; profil kelompok | `DatabaseGroupAccessGate` |
| `Configuration\ConfigurationReader` | `snapshotForGroup`, `requiredDocumentsForStage` | Tahap, rantai approval, bobot, rubrik, skala huruf, checklist artefak | `SnapshotConfigurationReader` |
| `Readiness\ReadinessService` | `evaluate(group, stage)` | Gate kelayakan (F06.2) | `DatabaseReadinessService` |
| `Documents\DocumentReader` | `forStage(group, stage)` | Berkas pengajuan & berkas sidang (F06, F08.1) | `DatabaseDocumentReader` |
| `Examiners\ExaminerAssignmentService` | `current`, `assign` | Dewan penguji (dibaca; penetapan di Modul 1) | `DatabaseExaminerAssignmentService` |
| `Timeline\TimelineWindowService` | `windowForStage`, `isOpen`, `assertOpen`, `between` | Jendela waktu kegiatan | `WindowService` |
| `MasterData\PeriodReader` | `activePeriod`, `find`, `forStudyProgram`, `studyProgram(s)` | Periode & prodi | `DatabasePeriodReader` |
| `MasterData\RoomReader` | `all`, `find` | Ruangan jadwal (M07) | `DatabaseRoomReader` |
| `Progress\ProgressReader` | `forStudent`, `forLecturer`, `forCoordinator`, `calendarFor` | Dashboard (M12) | `DatabaseGuidanceProgressReader` |
| `Notifications\NotificationService` | `notify`, `notifyMany`, `notifyGroup` | Semua notifikasi | `DatabaseNotificationService` |
| `Files\FileStorageService` | `store`, `replace`, `validate` | Simpan berkas/unggahan | `DatabaseFileStorageService` |
| `Files\FileAccessService` | `metadata`, `canView`, `canDownload`, `downloadUrl`, `previewUrl` | Pratinjau/unduh berkas | `DatabaseFileAccessService` |
| `Files\FileAccessResolver` (tag `modul1.file_access`) | `resolve(file, user, action)` → `?bool` | **Kebalikan arah:** Modul 2 menentukan siapa boleh melihat berkas milik Modul 2 | Resolver di Modul 2 (8.3) |
| `Common\*` | `RuleViolationException`, `Reason`, `NotAuthorizedException`, `ResourceNotFoundException` | Galat standar | — |

**Arah sebaliknya (T6-13, 15 Des):** `App\Contracts\Modul2\Assessment\AssessmentStatusProvider` (`forGroup`, `forGroups`) dibaca Modul 1 dan **diimplementasikan Modul 2** oleh `DatabaseAssessmentStatusProvider` (binding di `Submissions/bindings.php`). Keluarannya `StageAssessmentStatus` (`groupId`, `stageId`, `phase`, `scheduledAt`, `resultLabel`; **tanpa data nilai**) dengan enum `AssessmentPhase` (`not_started`, `submitted`, `scheduled`, `held`, `revision`, `completed`). Bila Modul 2 tidak terpasang, `Shared\Fallbacks\NullAssessmentStatusProvider` mengembalikan semua tahap belum dimulai.

Tersedia juga 12 **Fake** (`Contracts\Modul1\Fakes\*`) dan `SampleData` untuk tes tanpa basis data. Kontrak `Announcements` dan `Examiners\ExaminerCandidateProvider` ada tetapi tidak dipakai Modul 2.

### 8.2 Data Modul 1 yang harus tersedia agar Modul 2 berjalan

Konfigurasi prodi (Koordinator, Modul 1 › Konfigurasi): **4 tahapan asesmen** (+ tahap "Artefak Akhir" dengan Dokumen Wajib untuk checklist), rantai approval, komponen & bobot penilai, rubrik per komponen (butir anak harus ada), skala huruf, dokumen wajib per tahap, periode aktif, ruangan, kelompok TA terbentuk dengan pembimbing 1/2 dan dewan penguji, templat dokumen (daftar hadir, lembar masukan, berita acara). ⚠ `ContractSampleSeeder` baru memuat 2 dari 4 tahap; tahap lain dibuat `Modul2*DemoSeeder`.

### 8.3 Resolver hak akses berkas milik Modul 2

| Fitur | Resolver |
|---|---|
| Assessment | `AttendanceFileAccess`, `FeedbackFileAccess`, `MinutesFileAccess`, `UploadDraftFileAccess` |
| Submissions | `SubmissionFileAccess` |
| Revisions | `RevisionFileAccess` |
| Graduation | `GraduationFileAccess` (termasuk draf surat: akses khusus BAAF) |

Aturan: resolver pertama yang mengembalikan non-null menang.

### 8.4 Modul 1 memanggil Modul 2 (arah sebaliknya)

| Lokasi di Modul 1 | Bergantung pada Modul 2 |
|---|---|
| `Dashboard\Services\MenuBadgeCounter` | Lencana menu: `SubmissionService`, `CoordinatorApprovalService`, `BaafScheduleService`, `CoordinatorScheduleService`, `RevisionWorkspace`, `ArtifactWorkspace`, `BaafArtifactVerification`, `SupervisorArtifactReview`, `LetterIssuance`, `GraduationOverview` |
| `config/modul1.php` (menu per peran) | Item menu M2 (Seminar & Sidang, Nilai & Kelulusan, Kelulusan, Ekspor) mengarah ke route `m2.*`; ada pengunci menu `kelompok`/`kelulusan_terkunci` |
| `Dashboard\Services\DashboardBuilder` | Pintasan `m2_actions` pada Beranda Koordinator (Approval pengajuan, Penjadwalan, Nilai akhir) |
| `Prototypes\routes\web.php` | Memuat route `m2.*` yang belum punya halaman asli sebagai prototipe; stack middleware dari `Modul2ServiceProvider::WEB` |
| Beranda Mahasiswa | Banner "Tahap berjalan" |
| `AssessmentStatusProvider` (kontrak Modul 2) | Dibaca `Documents\Livewire\GroupDocuments` (tab Dokumen per tahap terbuka setelah tahap sebelumnya selesai), `Readiness\Services\DatabaseReadinessService`, `Dashboard\Services\DashboardBuilder`, `Workspace\Services\WorkspaceBuilder` |

### 8.5 ⚠ Deviasi: Modul 2 membaca tabel Modul 1 langsung

Konvensi ERD ("Modul 2 tidak membaca/menulis tabel Modul 1 langsung") **tidak sepenuhnya dipatuhi**. Kueri langsung (`DB::table`) terdapat ke: `ta_groups`, `group_lecturers`, `group_members`, `users`, `stages`, `files`, `study_programs`, `assessment_components`, `required_documents`, `guidance_forms`, `grade_scales`. Perlu dicatat di ERD/CDM sebagai ketergantungan nyata atau dibersihkan kemudian ❓.

### 8.6 Notifikasi Modul 2 (lewat `NotificationService`)

`m2.submission.pending_supervisor`, `.approved_supervisor`, `.rejected_supervisor`, `.pending_coordinator`, `.approved`, `.rejected_coordinator`; `m2.schedule.time_set`, `.venue_changed`, `.published`, `.changed`; `m2.peringatan_dini`; serta notifikasi revisi (pengingat/eskalasi, tercatat di `revision_notifications`), artefak (`notifyMembers`), dan terbitnya surat. Daftar ini contoh yang terverifikasi di kode, belum tentu lengkap.

---

## 9. Seeder, data demo, dan pengujian

| Seeder | Fungsi |
|---|---|
| `Modul2SubmissionDemoSeeder` | Kelompok TAIF-1 siap mengajukan |
| `Modul2ExamRoomDemoSeeder` | Jadwal terbit + Ruang Ujian |
| `Modul2RevisionDemoSeeder` | Data revisi |
| `Modul2FinalGradeDemoSeeder` / `…ResetSeeder` | Nilai akhir |
| `Modul2NilaiBatasLulusDemoSeeder` / `…ResetSeeder` | Kelompok TAIF-2/3/4 dengan nilai B, C, BC lengkap dengan tahap asesmen, lembar nilai terkunci, dan nilai administrasi, untuk memeriksa batas lulus (DEF-BB-006). Hanya local/testing; baris buatannya bertanda `seed:nilai-di-bawah-batas-lulus` dan dapat dihapus seeder reset |
| `Modul2GraduationDemoSeeder` | Checklist artefak (6 butir) dan alur kelulusan |
| `ContractSampleSeeder`, `DemoUserSeeder`, `UjiAlurModul1Seeder` | Data Modul 1 pendukung |

Tes: 67 berkas di `tests/Features/Modul2/{Assessment,FinalGrades,Graduation,Models,Progress,Revisions,Scheduling,Submissions,Support}` memakai PostgreSQL asli (`ta_fite_test`). **CI GitHub adalah patokan**; basis data tes lokal bisa kotor dan menghasilkan kegagalan tidak terkait.

---

## 10. Daftar route Modul 2

| Route | URL | Pengguna |
|---|---|---|
| `m2.overview` | `/ringkasan-asesmen` | Mahasiswa, Dosen, Koordinator, BAAF (dashboard per peran) |
| `m2.submissions.index` | `/pengajuan-seminar-sidang` | Mahasiswa |
| `m2.submissions.approvals` | `/persetujuan-pembimbing` | Dosen (Pembimbing) |
| `m2.submissions.queue` | `/pengajuan-sidang` | Koordinator |
| `m2.submissions.group` | `/kelompok/{group}/pengajuan-sidang` | Koordinator |
| `m2.schedules.index` | `/jadwal-sidang` | Semua peran |
| `m2.examination.index` | `/asesmen/anak-penguji` | Dosen |
| `m2.supervision.index` | `/asesmen/anak-bimbingan` | Dosen |
| `m2.exam-room.show` / `.group` | `/ruang-ujian/{schedule}`, `/ruang-ujian/kelompok/{group}` | Dosen |
| `m2.sessions.scores` ⚠ prototipe | `/jadwal-sidang/{id}/nilai` | Dosen/Koordinator |
| `m2.online-sessions.show` | `/sidang-daring/{schedule}` | Peserta sidang |
| `m2.attendance.index` | `/daftar-hadir` | BAAF |
| `m2.score-locks.index` | `/kunci-nilai` | Koordinator |
| `m2.revisions.index` | `/revisi` | Mahasiswa |
| `m2.revisions.mine` ⚠ prototipe | `/revisi-saya` | (Mahasiswa; halaman asli adalah `/revisi`) |
| `m2.revisions.approvals` | `/persetujuan-revisi` | Dosen |
| `m2.revisions.overdue` ⚠ prototipe | `/pemantauan/revisi` | Koordinator |
| `m2.final-grades.index` / `.show` / `.export` | `/nilai-akhir`, `/nilai-akhir/{kelompok}`, `/nilai-akhir/ekspor` | Koordinator |
| `m2.final-grades.mine` | `/nilai-saya` | Mahasiswa |
| `m2.artifacts.mine` | `/artefak-akhir` | Mahasiswa |
| `m2.graduation.mine` | `/kelulusan-saya` | Mahasiswa |
| `m2.graduation.index` | `/kelulusan` | BAAF |
| `m2.graduation.letters` | `/kelulusan/surat` | BAAF |
| `m2.exports.index` / `.download` | `/ekspor`, `/ekspor/unduh` | Koordinator, BAAF |
| `m2.reports` | `/laporan` | Koordinator |

---

## 11. Panduan memperbarui dokumen lain

| Dokumen | Yang harus disesuaikan |
|---|---|
| **PRD** | PRD v3 sudah memuat sebagian besar poin di bawah; periksa sisanya terhadap bagian 5, 6, dan 6.4. Bagian 5 dan 6 di atas: status F10.6 (tidak dibangun), F11.5 (disembunyikan), F11.6 (dikeluarkan); verifikasi BAAF artefak (bagian 12); STMS/SKL diunggah BAAF (BR-22); rubrik tanpa Fakta; aturan kunci revisi per tahap; pengajuan ulang ke penolak (BR-05); tahap "Artefak Akhir". |
| **ERD / CDM / PDM / DBML** | Bagian 7: hapus `attendance_records`, `revision_extensions`, 4 view; tambah `assessment_upload_drafts`, `score_items.evidence` (tidak terpakai), `administration_scores.note`; jelaskan status 9 nilai dan peran store + cermin; catat pembacaan tabel Modul 1. |
| **FR / NFR / SRS** | Bagian 5 (perilaku) dan 2–3 (teknologi, arsitektur, zona waktu, CI, paperless). NFR: pratinjau PDF/DOCX, keamanan berkas lewat resolver, audit `decision_history`. |
| **User Story & Use Case** | Aktor bagian 4.1; kecualikan F10.6, F11.5, F11.6. Tambahkan skenario Ruang Ujian per tab, Kunci Nilai per kelompok, pengajuan ulang ke penolak. |
| **Class Diagram** | Kelas per fitur (model & service di lampiran A), enum bagian 5 dan 7.3, kontrak bagian 8.1. `ApprovalStep::Baaf` ada di kode tetapi tidak di rantai bawaan. |
| **Activity / Sequence Diagram** | Alur bagian 4.3; titik keputusan: Gate, Layak/Siap Maju, Approval Koordinator, hasil 3 kategori, konfirmasi 3 dosen, revisi → tahap berikutnya, verifikasi BAAF → STMS/SKL → siap yudisium. |
| **Dokumen integrasi Modul 1** | Bagian 8 lengkap. |

---

## 12. Hal terbuka ❓ (belum diputuskan tim)

1. ~~**Verifikasi artefak oleh BAAF.**~~ **Selesai (15 Des):** PRD v3 mempertahankannya; halaman `/kelulusan` tetap.
2. ~~**Pembuatan STMS/SKL.**~~ **Selesai (15 Des):** PRD v3 BR-22 menetapkan surat dibuat dan ditandatangani di luar sistem lalu diunggah BAAF.
3. **F11.5 Repositori TA** (Should): PRD v3 menaruhnya di Backlog; menu masih disembunyikan. Bangun atau keluarkan.
4. **F10.6 Sanggahan nilai** (Should): PRD v3 menaruhnya di Backlog; tabel ada tanpa halaman. Bangun atau keluarkan.
5. **Sumber kebenaran M06:** apakah tabel pendukung (`submission_files`, `submission_gate_checks`, `submission_approvals`) akan menjadi penyimpan utama menggantikan store.
6. **Pembacaan tabel Modul 1 langsung** (bagian 8.5): dibiarkan atau dibersihkan.
7. **Tabel `online_sessions`** dipertahankan walau F08.10 dicabut.
8. **Tiga route prototipe sisa** (`/revisi-saya`, `/pemantauan/revisi`, `/jadwal-sidang/{id}/nilai`): dihapus, atau dibangun (pemantauan revisi terlambat Koordinator cocok dengan F09.4).
9. **`build-tracker-kel5.md`/`build-plan-kel5.md`** sudah usang; perbarui atau arsipkan.
10. **Skala nilai yang sudah tersimpan** (termasuk server SDI) masih menandai C sebagai batas lulus sampai Koordinator TA mengubahnya, atau dibuat migrasi data yang aman (bagian 5.5).
11. **Gerbang SKL memakai daftar huruf tetap** (`LetterIssuance::PASSING_LETTERS`), tidak mengikuti `is_min_pass`: samakan dengan `GradeConverterService` atau catat sebagai ketentuan.
12. **Data demo di server SDI:** akun dan data contoh ikut ter-seed di situs yang dideploy (kata sandi demo `password`); perlu `APP_ENV=production`, kata sandi unik, dan pembersihan data demo.

---

## Lampiran A — Model dan service per fitur (bahan Class Diagram)

| Fitur | Model Eloquent | Service utama |
|---|---|---|
| Submissions | — (rekaman `AssessmentSubmissionRecord` di store) | `SubmissionService`, `SubmissionWorkflow`, `EligibilityGateService`, `CoordinatorApprovalService`, `SubmissionStore`, `SubmissionDatabaseMirror`, `SchedulingStatusPresenter`, `SubmissionFileAccess`, `DatabaseAssessmentStatusProvider` (kontrak Modul 2 → Modul 1) |
| Scheduling | — (tabel via query) | `CoordinatorScheduleService`, `BaafScheduleService`, `LecturerScheduleService`, `StudentScheduleService` |
| Assessment | `AssessmentResult`, `AttendanceSheet`, `FeedbackSheet`, `MinutesSubmission`, `MinutesConfirmation`, `OnlineSession`, `ScoreSheet`, `ScoreItem`, `ScoreUnlock` | `ExamRoomWorkspace`, `ExamDefenseFilesService`, `AttendanceSheetService`, `FeedbackSheetService`, `AssessmentMinutesService`, `ExamScoreWorkspace`, `ScoreCalculatorService`, `ScoreRecapWorkspace`, `ScoreLockService`, `ScoreUnlockWorkspace`, `ExaminedGroupsService`, `OnlineSessionService`, `UploadDraftStore`, `TemplateDokumenAsesmen` |
| Revisions | `Revision`, `RevisionSubmission`, `RevisionResponse`, `RevisionApproval`, `RevisionNotification` | `RevisionWorkspace`, `RevisionListService`, `RevisionSubmissionService`, `RevisionApprovalService`, `RevisionDeadlineService`, `RevisionDeadlineRunner` (+ perintah `CheckRevisionDeadlines`) |
| FinalGrades | `AdministrationScore`, `FinalGrade`, `GradeAppeal` | `FinalGradeWorkspace`, `AdministrationScoreService`, `FinalGradeCalculator`, `GradeConverterService`, `FinalGradePublicationService`, `FinalGradeExportService` |
| Graduation | `FinalArtifact`, `GraduationLetter`, `RepositoryEntry` | `ArtifactWorkspace`, `ArtifactChecklistReader`, `SupervisorArtifactReview`, `BaafArtifactVerification`, `LetterIssuance`, `GraduationOverview`, `GraduationFileAccess` |
| Progress | — (`report_exports`, `early_warnings` via query) | `StudentDashboardService`, `LecturerDashboardService`, `CoordinatorDashboardService`, `BaafDashboardService`, `StatisticsService`, `RecapExportService` |
| Signatures | — | Folder kosong sisa F00.9 (dapat dihapus) |

Enum: `SubmissionStatus`, `ApprovalStep`, `AssessmentOutcome`, `ScoreLockStatus`, `FeedbackSheetStatus`, `MinutesConfirmerRole`, `RevisionStatus`, `RevisionApprovalDecision`, `RevisionNotificationType`, `RevisionNotificationStatus`, `ArtifactStatus`, `PhaseCode`, `GradeConversionStatus`.
