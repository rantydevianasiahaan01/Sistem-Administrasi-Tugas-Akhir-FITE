# Dokumen acuan (S-0.2)

Salinan dokumen yang dirujuk Panduan Inisialisasi Repo dan build plan, supaya pekerjaan bisa dilakukan hanya dari repo. Isi berkas di folder ini **tidak diubah** dari aslinya; perubahan dicatat di dokumen baru atau di versi berikutnya.

| Berkas | Isi | Dipakai untuk |
|---|---|---|
| [SRS Modul1_FR NFR Kelompok4_Rev30Nov.md](SRS%20Modul1_FR%20NFR%20Kelompok4_Rev30Nov.md) | SRS Modul 1 Rev30Nov (konversi Markdown dari .docx): analisis dokumen acuan, 57 FR (47 Must, 10 Should) per sub-modul M00–M05 beserta kriteria penerimaan, NFR, antarmuka dengan Modul 2, keterlacakan FR → sprint | Kriteria penerimaan setiap FR (DoD build plan §5), tes wajib per fitur |
| [Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md](Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md) | 15 interface publik di 10 domain + `AssessmentStatusProvider` (§3), pemetaan route Modul 2 (§4), Fake dan skenario `SampleData` (§5), kunci permukaan dan tes Arch (§6) | **Fase 7** (S-7.1 s.d. S-7.4), S-8.3, S-8.4, S-8.7, `ContractSampleSeeder` (S-10.6), tag `contracts-v1.0.0` (S-12.3) |
| [Perubahan_ERD_v1.8_30Nov.md](Perubahan_ERD_v1.8_30Nov.md) | Perubahan ERD v1.7 → v1.8 (tanpa spatie teams, tanpa `active_team_id`) | Review migrasi (S-10.4) |

ERD lengkap ada di [`docs/ERD.md`](../ERD.md) (v1.8.2, dicocokkan dengan migrasi) dan [`docs/SCHEMA.md`](../SCHEMA.md).

## Keputusan Struktur Repo (30 Nov)

Berkas aslinya (`claude/Keputusan_Struktur_Repo_Modul1_30Nov.md`) tidak tersedia, jadi tidak disalin ke folder ini. Semua isinya yang dirujuk dokumen lain sudah tercatat di repo dan diperiksa terhadap kode pada 7 Desember 2026:

| Bagian Keputusan | Isi | Tempat di repo |
|---|---|---|
| §1–§2 | Bentuk modular monolith, aturan batas fitur/modul R1–R13 | [`architect.md`](../architect.md) §6, [`ARCHITECTURE.md`](../ARCHITECTURE.md) "Aturan R1–R13" (beserta tes yang menjaganya) |
| §3, §3.2 | 19 fitur Modul 1, lapis L0–L5, pemecahan FR per fitur | `architect.md` §5.2, `ARCHITECTURE.md` "Lapisan fitur", build plan §4.1 |
| §3.3 | Kepemilikan 54 tabel (satu tabel satu pemilik, R10) | `architect.md` §5.2 dan `ARCHITECTURE.md` "Kepemilikan tabel" (dicocokkan dengan model Eloquent di tiap fitur) |
| §3.5 | Kontrak publik vs internal | Spesifikasi Kontrak §3 (menggantikan daftar di Keputusan), `architect.md` §5.3 |
| §7.1–§7.2 | Struktur folder dan `scripts/new-feature.ps1` | `ARCHITECTURE.md` "Struktur fitur Modul 1", `scripts/new-feature.ps1` |

Bila berkas asli ditemukan, salin ke folder ini tanpa diubah dan catat selisihnya dengan dokumen di atas.

## Tidak disalin

| Dokumen | Alasan |
|---|---|
| SQL drawDB ERD v1.8 Part 1–4 | Hanya acuan kolom untuk impor ke drawDB; skema ditulis ulang di `schema/` (PR #22) dan dirangkum di `ERD.md` v1.8.2 |
