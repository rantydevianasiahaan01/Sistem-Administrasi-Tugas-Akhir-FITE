# ADR 0002 — Kontrak publik Modul 1 v1.0.0

- Status: Diterima
- Tanggal keputusan: 30 November 2026
- Pihak: Kelompok 4 (penyedia) dan Kelompok 5 (pemakai)
- Acuan: `docs/ref/Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md`

## Konteks

Modul 2 membutuhkan data dan layanan Modul 1 (akses kelompok, jendela timeline, konfigurasi prodi, berkas, notifikasi, pengumuman, master data, dokumen, kesiapan, kemajuan, penguji). Kelompok 5 harus bisa mulai Sprint 4 sebelum implementasi Modul 1 selesai, dan perubahan Modul 1 tidak boleh diam-diam merusak Modul 2.

Pada 30 November 2026 Kelompok 5 menyerahkan penentuan **nama, metode, dan daftar kontrak** kepada Kelompok 4.

## Keputusan

1. Kontrak publik berada di `app/Contracts/Modul1/<Domain>/`: **15 interface** beserta DTO `final readonly`, enum, dan exception (`ContractException` dan turunannya, dipetakan ke 403/404/409 di `bootstrap/app.php`). Kontrak masukan dari Modul 2 (`AssessmentStatusProvider`) berada di `app/Contracts/Modul2/`. Total 62 berkas.
2. Versi awal **1.0.0**. Interface: `GroupAccessGate`, `ExaminerCandidateProvider`, `ExaminerAssignmentService`, `TimelineWindowService`, `ConfigurationReader`, `FileStorageService`, `FileAccessService`, `FileAccessResolver`, `NotificationService`, `AnnouncementService`, `PeriodReader`, `RoomReader`, `DocumentReader`, `ReadinessService`, `ProgressReader`.
3. **Fake + `SampleData`** (`app/Contracts/Modul1/Fakes/`) untuk setiap kontrak yang diimplementasikan Kelompok 4. `Modul1ContractFallbackProvider` mengikat Fake hanya bila implementasi asli belum terikat; `MODUL1_CONTRACTS=fake` memaksa semua Fake. `ContractSampleSeeder` mengisi database dengan skenario dan id yang sama.
4. **Kunci permukaan:** `tests/Contracts/surface.lock.json` merangkum tanda tangan publik; tes gagal bila kontrak berubah tanpa memperbarui kunci di PR yang sama.
5. **Kesetaraan Fake vs asli:** tes kontrak yang sama dijalankan terhadap Fake dan implementasi asli (`->with(['fake', 'real'])`).
6. **Dua golongan perubahan** (Spesifikasi §6.2):

| Golongan | Contoh | Prosedur | Versi |
|---|---|---|---|
| Tambahan | Interface/metode baru, properti baru di DTO keluaran, case enum baru, parameter opsional di belakang, kode `reasons` baru | Label `contract:additive`; Kelompok 5 diberi tahu | minor |
| Merusak | Mengubah/menghapus metode, parameter, properti, case; mengubah arti nilai; parameter wajib baru di DTO masukan; mengubah exception/kode HTTP; apa pun pada `FileAccessResolver` atau `AssessmentStatusProvider` | Label `ack:k5` + persetujuan Kelompok 5; metode lama `#[\Deprecated]` satu sprint | major |
| Perilaku | Aturan atau urutan hasil berubah tanpa mengubah tanda tangan | Catat di CHANGELOG; tes kesetaraan diperbarui; `ack:k5` bila hasil skenario contoh berubah | patch/minor |

7. Riwayat dicatat di `CHANGELOG-kontrak.md`; tag git `contracts-v1.0.0` menandai v1.0.0.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Modul 2 membaca tabel Modul 1 langsung | Skema Modul 1 jadi tidak bisa diubah tanpa merusak Modul 2; aturan bisnis (akses kelompok, jendela) ditulis dua kali |
| Kontrak memakai model Eloquent | Membocorkan skema dan relasi; tidak bisa dipalsukan tanpa database |
| Setiap perubahan kontrak perlu persetujuan Kelompok 5 (NFR-24 apa adanya) | Memperlambat perubahan tambahan yang tidak merusak; dipersempit ke perubahan merusak |

## Akibat

- Kelompok 5 bekerja sejak Sprint 4 dengan Fake; implementasi asli menggantikan Fake tanpa mengubah kode Modul 2.
- Setiap perubahan kontrak terlihat di diff `surface.lock.json` dan memicu review kedua kelompok (CODEOWNERS).
- Kelompok 4 harus menjaga Fake tetap setara dengan implementasi asli.
