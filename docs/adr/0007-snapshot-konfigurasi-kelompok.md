# ADR 0007 — Konfigurasi prodi sebagai data berversi, dibekukan per kelompok

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: Sprint 4–5 (Rancangan Skema Konfigurasi v2.0); dicatat 15 Desember 2026
- Pihak: Kelompok 4 (pemilik fitur Configuration dan Grouping), Kelompok 5 (pembaca konfigurasi lewat `ConfigurationReader`)
- Acuan: FR-M01-01, FR-M01-02, BR-36, R-16

## Konteks

- Tiga prodi (S1IF, S1SI, S1TE) punya aturan TA berbeda: tahapan, rantai approval, dokumen wajib, batas Turnitin/GenAI, jumlah anggota, minimum bimbingan, komponen penilaian, dan skala nilai. Aturan ini juga bisa berubah antarperiode.
- Koordinator TA harus bisa mengubah aturan tanpa bantuan pengembang.
- Kelompok yang sudah berjalan tidak boleh tiba-tiba terkena aturan baru. Misalnya, menaikkan minimum bimbingan di tengah periode tidak boleh membuat kelompok yang tadinya siap maju menjadi tidak siap.
- Modul 2 (penilaian, kelulusan) membaca komponen penilaian dan skala nilai yang sama.

## Keputusan

1. **Aturan disimpan sebagai data per prodi-periode**: `program_configurations`, `parameters`, `stages`, `stage_approval_steps`, `required_documents`, `assessment_components`, `component_assessor_shares`, `grade_scales`, `result_classifications`. Semua dikelola dari halaman Konfigurasi Prodi oleh Koordinator TA.
2. **Setiap perubahan menaikkan versi** (`ConfigurationVersion::bump`). Versi dinaikkan di transaksi yang sama dengan perubahan, dengan `lockForUpdate` pada baris konfigurasi. Perubahan komponen penilaian juga menaikkan versi lewat listener `BumpVersionOnGradingChange`.
3. **Snapshot saat kelompok dibentuk.** `SnapshotBuilder` menyusun salinan semua aturan aktif (beserta id aslinya) ke `ta_groups.config_snapshot`, dan versinya ke `ta_groups.config_version`. Isi snapshot **tidak berubah** setelah kelompok dibentuk.
4. **Pembaca memakai snapshot kelompok.** Aturan yang berlaku untuk sebuah kelompok (mis. tahap, dokumen wajib, minimum bimbingan di `DatabaseReadinessService`) dibaca dari snapshot lewat `ConfigurationReader::snapshotForGroup`, bukan dari konfigurasi terkini.
5. Id asli disimpan di snapshot agar `files.stage_id` dan `document_submissions.required_document_id` tetap bisa dirujuk.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Aturan di kode atau `config/*.php` | Setiap perubahan butuh pengembang dan deploy; tidak bisa berbeda per prodi-periode |
| Kelompok selalu membaca konfigurasi terkini | Perubahan aturan di tengah periode mengubah nasib kelompok yang sedang berjalan |
| Tabel riwayat (temporal) per baris konfigurasi | Kueri "aturan yang berlaku untuk kelompok X" jadi rumit; snapshot JSON lebih sederhana untuk ukuran data ini |
| Mengunci konfigurasi sepanjang periode | Koordinator tidak bisa memperbaiki kesalahan untuk kelompok yang belum dibentuk |

## Akibat

- Positif: aturan bisa berbeda per prodi dan periode tanpa kode; kelompok yang berjalan terlindungi dari perubahan; jejak versi tersedia untuk audit.
- Negatif: koreksi aturan **tidak** otomatis berlaku untuk kelompok yang sudah dibentuk. Bila koreksi harus berlaku surut, dibutuhkan prosedur atau fitur khusus.
- Snapshot adalah JSON, jadi strukturnya harus dijaga kompatibel. Menambah kunci aman; mengganti nama kunci membuat snapshot lama tidak terbaca.
- Pengecualian yang perlu diketahui: minimum LA tahap dan batas waktu penghitungannya dibaca dari pengaturan tahap terkini (`DatabaseReadinessService::syaratTahap`), sesuai keputusan 12 Desember 2026.
