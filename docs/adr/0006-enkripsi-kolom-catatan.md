# ADR 0006 — Enkripsi aplikasi untuk kolom catatan bebas

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: Sprint 6 (FR-M00-11 AC1); dicatat 15 Desember 2026
- Pihak: Kelompok 4
- Acuan: FR-M00-11 AC1, NFR-06; [EncryptedText.php](../../app/Shared/Casts/EncryptedText.php)

## Konteks

- FR-M00-11 AC1 mensyaratkan data sensitif tersimpan terenkripsi AES-256.
- Data paling sensitif di Modul 1 adalah **catatan bebas** yang ditulis dosen dan Koordinator: umpan balik LA dan MoM, alasan pengembalian dan pembatalan, komentar review dokumen, dan catatan validasi similarity. Isinya penilaian pribadi terhadap mahasiswa.
- Kolom terstruktur (status, tanggal, id, persentase) dipakai untuk kueri, filter, dan constraint, sehingga tidak bisa dienkripsi tanpa merusak fungsi sistem.
- Saat fitur ini dibuat, sudah ada baris lama berisi teks biasa.

## Keputusan

1. **Enkripsi di lapisan aplikasi**, bukan di basis data, lewat cast Eloquent `App\Shared\Casts\EncryptedText` yang membungkus `Crypt::encryptString` (AES-256-CBC, IV acak per nilai, HMAC-SHA256, kunci `APP_KEY`).
2. **Cakupan terbatas pada catatan bebas** (konstanta `EncryptedText::COLUMNS`):

   | Tabel | Kolom |
   |---|---|
   | `la_feedbacks` | `content` |
   | `mom_feedbacks` | `content` |
   | `weekly_activity_reports` | `return_note`, `cancel_reason` |
   | `minutes_of_meetings` | `return_note`, `cancel_reason` |
   | `document_reviews` | `comment` |
   | `similarity_checks` | `note` |

3. **Migrasi bertahap.** Cast tetap membaca baris lama yang masih teks biasa. Baris lama dienkripsi saat disimpan ulang, atau sekaligus lewat `php artisan security:encrypt-columns [--dry-run]` (per 500 baris, aman dijalankan ulang).
4. **Daftar kolom dan model dijaga tes.** `EnkripsiKolomTest` memastikan setiap kolom di `COLUMNS` benar-benar memakai cast di modelnya.
5. **`APP_PREVIOUS_KEYS`** dibaca `config/app.php`, sehingga data lama tetap terbaca setelah kunci diganti.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| `pgcrypto` di PostgreSQL | Kunci harus dikirim dalam setiap kueri dan bisa muncul di log; logika tersebar di SQL |
| Enkripsi seluruh disk/volume saja | Tidak melindungi dari pembacaan lewat akun basis data atau cadangan SQL; tetap disarankan sebagai lapis tambahan |
| Mengenkripsi semua kolom | Merusak kueri, indeks, constraint, dan laporan |
| Cast bawaan Laravel `encrypted` | Gagal saat membaca baris lama teks biasa; tidak punya daftar kolom yang bisa dipakai perintah migrasi |

## Akibat

- Positif: isi catatan tidak terbaca dari dump basis data atau akses SQL langsung; pemakaian di kode transparan (cukup deklarasi cast).
- Negatif: kolom terenkripsi tidak bisa dicari atau diurutkan dengan SQL.
- **`APP_KEY` menjadi aset kritis.** Kehilangan kunci berarti catatan tidak bisa dibaca lagi; kebocoran kunci berarti semua catatan terbuka. Kunci harus dicadangkan terpisah dari basis data.
- Perlu tindak lanjut (temuan K-03 di [presentasi/ANALISIS-KRIPTOGRAFI.md](../presentasi/ANALISIS-KRIPTOGRAFI.md)):
  - dekripsi yang gagal saat ini diam-diam menampilkan ciphertext tanpa log;
  - belum ada perintah untuk mengenkripsi ulang dengan kunci baru, sehingga kunci lama belum bisa dibuang setelah rotasi.
