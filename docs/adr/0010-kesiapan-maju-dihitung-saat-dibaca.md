# ADR 0010 — Status kesiapan maju dihitung saat dibaca, tidak disimpan

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: Sprint 5–6 (FR-M05-08); perubahan syarat 12 Desember 2026; dicatat 15 Desember 2026
- Pihak: Kelompok 4 (penyedia `ReadinessService`), Kelompok 5 (pemakai di gerbang pengajuan seminar/sidang)
- Acuan: FR-M05-08, FR-M04-05, FR-M05-03, FR-M05-04; ADR 0002; [DatabaseReadinessService.php](../../app/Modules/Modul1/Features/Readiness/Services/DatabaseReadinessService.php)

## Konteks

- "Kesiapan maju" adalah titik serah Modul 1 ke Modul 2. Sebuah kelompok hanya boleh mengajukan seminar/sidang bila setiap anggotanya memenuhi syarat.
- Syaratnya berasal dari **lima fitur berbeda**: Grouping (pembimbing dipublikasikan), Guidance (MoM valid), WeeklyReports (LA tervalidasi), Documents (dokumen disetujui), dan similarity (Turnitin/GenAI lolos).
- Data di fitur-fitur itu bisa berubah ke arah mana pun. Contoh: Koordinator membatalkan MoM, dokumen dikembalikan, hasil similarity ditolak, atau anggota kelompok berubah.
- Syarat juga berubah dari waktu ke waktu. Pada 12 Desember 2026, syarat formulir bimbingan diganti LA mingguan tervalidasi.

## Keputusan

1. **Tidak ada kolom status kesiapan.** `DatabaseReadinessService` menghitung ulang setiap kali dibaca, per anggota, dari data sumber di kelima fitur.
2. **Syarat per anggota:**
   1. pembimbing kelompok sudah dipublikasikan;
   2. bimbingan valid (MoM `approved` dan anggota hadir) ≥ minimum MoM tahap;
   3. LA mingguan kelompok yang divalidasi Koordinator ≥ minimum LA tahap (paling sedikit 1);
   4. dokumen wajib tahap disetujui pembimbing;
   5. Turnitin dan GenAI divalidasi **Lolos** oleh Koordinator dan tidak melewati batas.
3. **Minimum per tahap** diambil dari snapshot kelompok dan pengaturan tahap (ADR 0007). Jumlah dihitung sejak tahap utama sebelumnya dilaksanakan (data Modul 2) atau, bila belum ada, sejak jadwalnya ditutup di timeline.
4. **Hasil berupa DTO dengan alasan.** Setiap syarat yang belum terpenuhi disertai alasan dan angka (mis. "MoM 1 dari 2"), sehingga halaman kesiapan dan gerbang Modul 2 menampilkan penjelasan yang sama.
5. **Modul 2 membaca lewat kontrak publik `ReadinessService`** (ADR 0002), tidak lewat tabel.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Kolom `is_ready` yang diperbarui event dari setiap fitur | Setiap fitur harus ingat memicu pembaruan, termasuk saat pembatalan; status mudah basi dan sulit diperbaiki |
| Job terjadwal yang menghitung ulang berkala | Status bisa salah di antara dua jadwal, tepat saat mahasiswa mengajukan |
| Koordinator menandai "siap" secara manual | Kembali ke proses manual yang ingin dihilangkan; rawan tidak konsisten |
| Modul 2 menghitung sendiri | Aturan Modul 1 ditulis dua kali dan membutuhkan akses ke tabel Modul 1 |

## Akibat

- Positif: status selalu benar dan langsung berubah saat data sumber berubah (misalnya MoM dibatalkan); perubahan syarat cukup di satu kelas; tidak ada data turunan yang perlu dimigrasi saat aturan berubah.
- Negatif: setiap pembacaan menjalankan beberapa kueri. Untuk halaman yang menampilkan banyak kelompok sekaligus (dasbor Koordinator), biaya ini perlu diawasi.
- Status kesiapan **pada saat pengajuan** tidak tersimpan otomatis. Bila dibutuhkan untuk audit, Modul 2 harus mencatat hasilnya saat pengajuan dibuat.
- Perubahan syarat adalah perubahan **perilaku** kontrak publik dan harus dicatat di `CHANGELOG-kontrak.md` (ADR 0002).
