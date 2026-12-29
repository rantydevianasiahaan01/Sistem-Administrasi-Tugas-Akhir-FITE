# ADR 0008 — Aturan bisnis dijaga dua lapis: layanan dan constraint basis data

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: 27 November 2026 (ERD v1.8, migrasi awal); dicatat 15 Desember 2026
- Pihak: Kelompok 4 dan Kelompok 5 (skema bersama)
- Acuan: [ERD.md](../ERD.md), [SCHEMA.md](../SCHEMA.md), `architect.md` §6.3, ADR 0001

## Konteks

- Banyak aturan TA berbentuk "hanya satu yang aktif": satu periode aktif per prodi, satu Koordinator TA aktif per prodi, satu kelompok aktif per mahasiswa, satu usulan judul aktif per kelompok, satu template aktif per jenis.
- Pelanggaran aturan ini sering terjadi lewat **permintaan bersamaan** (dua dosen mengambil usulan yang sama, dua klik "simpan"), yang tidak bisa dicegah hanya dengan pemeriksaan di kode.
- Dua kelompok menulis ke skema yang sama. Bug di satu modul tidak boleh merusak data yang dijaga modul lain.
- Pengguna harus menerima pesan yang jelas, bukan halaman error 500.

## Keputusan

1. **Lapis pertama: layanan.** Setiap aturan diperiksa di Service dan menghasilkan pesan yang bisa dibaca: **422** untuk isian tidak valid, **409** untuk bentrok dengan keadaan saat ini (lewat `ValidationException`, `RuleViolationException`, dan turunan `ContractException`).
2. **Lapis terakhir: constraint PostgreSQL.** Aturan yang sama ditegakkan oleh basis data (sekitar 160 constraint di `schema/migrations`):
   - **Indeks unik parsial** untuk aturan "satu yang aktif", misalnya `users_one_active_coordinator_per_program`, `academic_periods_one_active_per_program`, `form_templates_one_active_per_type`.
   - **CHECK** untuk nilai yang diizinkan, misalnya `ta_groups_room_stage_check` (tahap ruang `a`/`b`/`c`).
   - **FK komposit** untuk menjaga konsistensi prodi-periode dan jenis akun (mis. validator similarity harus Koordinator).
3. **Penguncian baris** untuk aliran yang rawan bentrok: `SELECT … FOR UPDATE` (`lockForUpdate`) pada klaim usulan judul, penggantian berkas, kenaikan versi konfigurasi, dan pembacaan kredensial impor. Kunci advisory dipakai untuk deduplikasi notifikasi.
4. **Pemetaan error basis data ke HTTP** di `bootstrap/app.php`, sehingga pelanggaran constraint tidak pernah menjadi 500:

   | SQLSTATE | Arti | HTTP |
   |---|---|---|
   | `23505` | unique_violation | 409 |
   | `23503` | foreign_key_violation | 409 |
   | `23514` | check_violation | 422 |

5. **Skema hanya lewat Sequelize** (ADR 0001). `migrate*`, `db:wipe`, dan `schema:dump` diblokir oleh `BlockedSchemaCommand`, termasuk di tes. Tes memakai `DatabaseTransactions`, bukan `RefreshDatabase`.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Hanya validasi di kode | Tidak aman terhadap permintaan bersamaan dan bug di modul lain |
| Hanya constraint basis data | Pesan error tidak ramah dan tidak menjelaskan alasan bisnisnya |
| Kunci aplikasi (cache lock/mutex) | Bergantung pada cache bersama; constraint basis data lebih sederhana dan selalu berlaku |
| MySQL | Tidak mendukung indeks unik parsial (lihat ADR 0001) |

## Akibat

- Positif: data tetap konsisten walau ada bug atau balapan permintaan; error basis data berubah menjadi 409/422 yang bisa dipahami klien.
- Negatif: aturan ditulis dua kali (kode dan SQL) dan harus dijaga tetap sama. Perubahan aturan berarti perubahan kode **dan** migrasi Sequelize.
- Pesan dari pemetaan SQLSTATE bersifat umum ("Data bentrok dengan data yang sudah ada."). Karena itu, lapis layanan tetap harus menangkap kasus yang umum lebih dulu.
- Contoh perubahan aturan yang menyentuh dua lapis: saat username diubah menjadi peka huruf besar/kecil (ADR 0004), constraint `users_username_lowercase_check` dihapus lewat migrasi `20261209000023-m00-username-huruf-besar.js`, bersamaan dengan perubahan kode.
