# Performa Modul 1 — memo baca per request

Diukur 7 Des 2026 pada data demo (`ta_coba`), jumlah query per halaman:

| Halaman | Sebelum | Sesudah |
|---|---|---|
| Koordinator · Pemantauan / daftar kelompok | 227 | 24 (tetap, berapa pun jumlah kelompok) |
| Ruang kelompok · LA mingguan | 154 | 30 |
| Beranda Koordinator | 77 | 25 |
| Beranda Dosen | 95 | 23 |
| Halaman sederhana Koordinator (mis. Topik Dosen) | 38 | 13 |
| Halaman sederhana Mahasiswa (mis. Pengumuman) | 63 | 21 |

## Cara kerjanya

- `App\Shared\Support\RequestMemo` (scoped, satu per request) menyimpan hasil baca yang sering diulang:
  ringkasan & hak akses kelompok (`GroupAccessGate`), periode & prodi (`PeriodReader`), snapshot konfigurasi,
  dokumen wajib, checklist dokumen, lencana menu, usulan judul aktif.
- **Tidak pernah basi:** `SharedServiceProvider` mengosongkan seluruh memo setiap kali ada query tulis
  (INSERT/UPDATE/DELETE/…) atau transaksi di-rollback. Jadi setelah aksi Livewire mengubah data, render
  berikutnya membaca ulang dari database.
- **Tanpa N+1 di halaman daftar:** `GroupReader::groupIdsInProgram()` menandai daftar kelompok yang sedang
  ditampilkan. Saat kelompok pertama dibutuhkan, semua kelompok di daftar itu dimuat dalam satu putaran query
  (`RequestMemo::perGroup()` dan snapshot kelompok di `DatabaseGroupAccessGate`).
- Lencana Koordinator "pembimbing" memakai satu `COUNT`, bukan ringkasan tiap kelompok.

## Aturan saat menambah pembaca baru

1. Baca yang diulang dalam satu halaman → bungkus dengan `$memo->remember('namespace.kunci', fn () => …)`.
2. Data per kelompok yang dipanggil di dalam loop daftar → `$memo->perGroup('namespace', $groupId, fn (array $ids) => peta id → nilai)`.
3. Jangan memo data yang ditulis lewat jalur selain koneksi database Laravel (mis. berkas di disk).

## Produksi

- `CACHE_LIMITER_STORE=file` (atau `redis`): throttle tidak lagi menulis ke tabel `cache` di setiap request.
- Saat deploy: `composer install --no-dev --optimize-autoloader`, `php artisan optimize`, aktifkan OPcache.
