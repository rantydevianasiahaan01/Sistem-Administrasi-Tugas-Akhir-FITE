# ADR 0005 — Berkas di disk privat, diunduh lewat signed URL dengan pemeriksaan hak ulang

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: Sprint 5 (fitur Files, FR-M00-05); dicatat 15 Desember 2026
- Pihak: Kelompok 4 (pemilik fitur Files), Kelompok 5 (pemakai `FileStorageService`, `FileAccessService`, penyedia `FileAccessResolver`)
- Acuan: FR-M00-05, FR-M05-05, FR-M05-06, BR-42, AS-05, NFR-26; R9 di [ARCHITECTURE.md](../ARCHITECTURE.md)

## Konteks

- Hampir semua alur TA menghasilkan berkas: bukti pendaftaran, proposal judul, Form MoM, LA mingguan, dokumen tahap, bukti Turnitin/GenAI, lampiran pengumuman, dan berkas Modul 2 (berita acara, revisi, surat).
- Hak melihat sebuah berkas bergantung pada **pemiliknya**: anggota kelompok, pembimbing, penguji, Koordinator prodi, atau BAAF. Aturan ini berbeda di tiap fitur, dan fitur Files tidak boleh mengenal fitur lain (R1).
- Berkas tidak boleh dapat diakses hanya karena seseorang mengetahui URL atau path-nya.
- Berkas yang rusak di penyimpanan harus terdeteksi sebelum dikirim ke pengguna.

## Keputusan

1. **Satu fitur pemilik tabel `files`.** Semua unggahan lewat kontrak publik `FileStorageService::store/replace`. Validasi seragam lewat rule bersama `ValidUploadedFile`: ekstensi, **MIME asli**, dan ukuran.
2. **Disk privat.** Berkas disimpan di disk `local` (`storage/app/private`) dengan path `modul1/files/<YYYY>/<MM>/<uuid>.<ext>`. Tidak pernah dilayani langsung oleh server web. Nama tampilan (`NIM_Tahap_Jenis_vN.ext`) terpisah dari path fisik.
3. **Hak akses diputuskan fitur pemilik.** Setiap fitur yang punya berkas mendaftarkan `FileAccessResolver` dengan tag `modul1.file_access` di `bindings.php`-nya (Modul 1 dan Modul 2). `DatabaseFileAccessService` menanyai resolver satu per satu sampai ada yang mengenali berkas.
   - Tidak ada resolver yang mengenali → **404** (keberadaan berkas tidak dibocorkan, NFR-26).
   - Dikenali tetapi ditolak, atau akun nonaktif → **403**.
4. **Signed URL berumur 5 menit** (`URL::temporarySignedRoute`, BR-42), dibuat saat pengguna mengklik. Rute unduh/pratinjau dilindungi `auth` + `signed`, dan **hak akses diperiksa ulang** untuk pengguna yang membuka URL. URL yang bocor tidak bisa dipakai akun lain.
5. **Integritas.** Checksum SHA-256 dihitung saat simpan dan diverifikasi ulang (streaming, `hash_equals`) setiap kali berkas dikirim. Bila tidak cocok → **409** dan dicatat di log.
6. **Versi, bukan timpa.** Unggah ulang membuat baris dan berkas baru, sedangkan versi lama ditandai tidak aktif (`replace` dengan `lockForUpdate`).
7. **Transaksi tetap milik pemanggil.** Bila transaksi pemanggil dibatalkan setelah berkas tertulis, berkas yatim dibersihkan oleh `files:prune-orphans` setelah masa tenggang 24 jam.
8. **Respons aman:** `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`. Hanya PDF, PNG, dan JPEG yang ditampilkan inline; tipe lain selalu diunduh.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Disk `public` + URL langsung | Siapa pun yang tahu URL bisa mengunduh; tidak bisa dicabut |
| Setiap fitur menyimpan berkasnya sendiri | Validasi, penamaan, checksum, dan pembersihan ditulis berulang; Modul 2 harus meniru semuanya |
| Fitur Files memeriksa hak akses semua fitur | Files jadi bergantung pada semua fitur (melanggar R1 dan R5) |
| Signed URL tanpa pemeriksaan ulang | URL yang dibagikan ke orang lain tetap berlaku selama masa hidupnya |
| Berkas di kolom `bytea` PostgreSQL | Basis data membengkak; cadangan dan streaming jadi lambat |

## Akibat

- Positif: satu jalur unggah/unduh untuk dua modul; hak akses tetap di fitur yang memahami aturannya; URL bocor tidak berguna; kerusakan berkas terdeteksi.
- Negatif: fitur baru yang menyimpan berkas **wajib** menulis resolver. Tanpa resolver, berkasnya selalu 404.
- Berkas tidak dienkripsi di disk, dan SHA-256 tanpa kunci hanya mendeteksi kerusakan, bukan pemalsuan oleh pihak yang bisa menulis ke disk dan basis data. Lihat temuan K-02 di [presentasi/ANALISIS-KRIPTOGRAFI.md](../presentasi/ANALISIS-KRIPTOGRAFI.md).
- Cadangan harus mencakup basis data **dan** `storage/app/private` bersamaan ([BACKUP.md](../BACKUP.md)).
