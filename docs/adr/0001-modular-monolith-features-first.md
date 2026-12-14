# ADR 0001 — Modular monolith *features-first* di satu repo Laravel

- Status: Diterima
- Tanggal keputusan: 26 November 2026 (struktur repo), dipertegas 30 November 2026 (kontrak publik, lihat ADR 0002)
- Pihak: Kelompok 4 (Modul 1) dan Kelompok 5 (Modul 2)

## Konteks

Sistem Administrasi TA FITE dibangun dua kelompok dalam empat sprint pendek. Modul 2 (asesmen, nilai, kelulusan) bergantung pada data Modul 1 (akun, konfigurasi prodi, kelompok, pembimbing, dokumen). Tim perlu:

- bekerja paralel tanpa saling menunggu dan tanpa merusak kode kelompok lain;
- satu database dengan integritas yang dijaga constraint (aturan "satu yang aktif", FK komposit prodi-periode);
- satu proses deploy di server kampus;
- batas tanggung jawab yang bisa diperiksa otomatis, bukan hanya lewat review.

## Keputusan

1. **Satu aplikasi Laravel 13 di akar repo** dengan Livewire 4 + Flux untuk halaman web dan API `/api/v1` (Sanctum).
2. **Features-first:** kode dikelompokkan per fitur (`app/Modules/Modul1/Features/<Fitur>/`), bukan per lapisan teknis. Setiap fitur memiliki model, service, policy, controller, Livewire, view, route, dan `bindings.php` sendiri. Modul 1 punya 19 fitur di lapis L0–L5.
3. **Batas modul:** fitur tidak memakai namespace fitur lain; antarfitur lewat kontrak internal (`App\Modules\Modul1\Contracts`), Modul 2 hanya lewat kontrak publik (`App\Contracts\Modul1`). Satu tabel satu pemilik.
4. **PostgreSQL 17** sebagai satu-satunya database; skema dikelola **Sequelize** di `schema/`, `php artisan migrate` diblokir.
5. Aturan R1–R13 (`docs/ARCHITECTURE.md`) dijaga tes Arch Pest, tes kunci kontrak, Pint, dan CI.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Monorepo SPA (frontend terpisah + API) | Dua basis kode dan dua deploy untuk tim kecil; Livewire cukup untuk kebutuhan halaman; API tetap tersedia untuk klien lain |
| Dua aplikasi terpisah (satu per modul) | Data dan akun yang sama harus disinkronkan; transaksi lintas modul (mis. penetapan penguji) jadi sulit |
| MySQL | Tidak punya indeks unik parsial dan `UNIQUE NULLS NOT DISTINCT` yang dipakai aturan "satu yang aktif" |
| Struktur bawaan Laravel (per lapisan: `app/Models`, `app/Http/...`) | Batas fitur dan kepemilikan tidak terlihat; konflik merge antarkelompok di folder yang sama |
| Migrasi Laravel | Kelompok 5 dan penyiapan skema memakai Sequelize; satu sumber skema mencegah dua riwayat migrasi |

## Akibat

- Positif: kerja paralel dengan konflik kecil; pelanggaran batas modul tertangkap tes; satu deploy; integritas data di database.
- Negatif: lebih banyak kontrak dan DTO untuk ditulis; relasi Eloquent lintas fitur tidak boleh dipakai (perlu Reader); pengembang harus menjalankan `schema/` sebelum tes.
- Fitur baru dibuat dengan `scripts/new-feature.ps1` agar strukturnya seragam.
