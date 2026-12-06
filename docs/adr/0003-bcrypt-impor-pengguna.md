# ADR 0003 — Bcrypt 10 putaran untuk akun hasil impor massal

- Status: **Diusulkan** (menunggu persetujuan tim; butir M20 di `docs/build-plan.md`)
- Tanggal: 7 Desember 2026
- Fitur: UserManagement (FR-M00-03, impor pengguna Excel)

## Konteks

Impor pengguna (FR-M00-03) harus menyelesaikan 500 baris dalam kurang dari 60 detik. Setiap akun baru mendapat kata sandi awal yang di-hash bcrypt. Dengan 12 putaran (bawaan Laravel, dipakai untuk akun yang dibuat satu per satu), 500 hash saja memakan waktu mendekati batas itu di laptop tim. SRS NFR-25 mensyaratkan bcrypt dengan biaya **minimal 10**.

## Keputusan

- Akun hasil impor massal di-hash dengan bcrypt **10 putaran** (`config('modul1.import_bcrypt_rounds', 10)`, `UserImportService`).
- Akun yang dibuat atau direset satu per satu tetap memakai bawaan Laravel (12 putaran).
- Semua akun hasil impor wajib mengganti kata sandi saat login pertama (`must_change_password = true`); kata sandi baru di-hash dengan bawaan Laravel, jadi hash 10 putaran hanya hidup sampai login pertama.

Hasil uji: impor 500 baris selesai 42,7 detik di PostgreSQL 17 (tes `slow` di `ImporPenggunaTest`, M14).

## Alternatif

| Alternatif | Alasan tidak dipilih |
|---|---|
| 12 putaran untuk impor | Mendekati/melewati 60 detik untuk 500 baris |
| Impor lewat antrean (202 + worker) | Tetap direncanakan (M19) untuk impor besar, tetapi butuh worker `queue:work` yang belum berjalan di semua lingkungan |
| Turun di bawah 10 putaran | Melanggar NFR-25 |

## Akibat

- Memenuhi NFR-25 dan target waktu impor.
- Hash awal sedikit lebih murah ditebak dibanding 12 putaran; dimitigasi oleh wajib ganti kata sandi pada login pertama.
- Bila worker antrean (M19) sudah berjalan, putaran bisa dinaikkan kembali ke 12 lewat konfigurasi tanpa mengubah kode.
