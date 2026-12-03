# Dokumen acuan (S-0.2)

Salinan dokumen yang dirujuk Panduan Inisialisasi Repo dan build plan, supaya pekerjaan bisa dilakukan hanya dari repo. Isi berkas di folder ini **tidak diubah** dari aslinya; perubahan dicatat di dokumen baru atau di versi berikutnya.

| Berkas | Isi | Dipakai untuk |
|---|---|---|
| [Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md](Spesifikasi_Kontrak_Publik_Modul1_v1.0_30Nov.md) | 15 interface publik di 10 domain + `AssessmentStatusProvider` (§3), pemetaan route Modul 2 (§4), Fake dan skenario `SampleData` (§5), kunci permukaan dan tes Arch (§6) | **Fase 7** (S-7.1 s.d. S-7.4), S-8.3, S-8.4, S-8.7, `ContractSampleSeeder` (S-10.6), tag `contracts-v1.0.0` (S-12.3) |
| [Perubahan_ERD_v1.8_30Nov.md](Perubahan_ERD_v1.8_30Nov.md) | Perubahan ERD v1.7 → v1.8 (tanpa spatie teams, tanpa `active_team_id`) | Review migrasi (S-10.4) |

ERD lengkap ada di [`docs/ERD.md`](../ERD.md).

## Belum ada di repo

| Dokumen | Keterangan |
|---|---|
| Keputusan Struktur Repo (30 Nov) | Dirujuk §3.5 (kontrak internal) dan §7.1. Tidak menghalangi Fase 7: daftar dan isi kontrak publik sudah lengkap di Spesifikasi Kontrak |
| SRS Modul 1 Rev30Nov | Tersedia sebagai .docx; belum dikonversi ke Markdown |
| SQL drawDB ERD v1.8 Part 1–4 | Hanya acuan kolom; skema sudah ditulis ulang di `schema/` (PR #22) |
