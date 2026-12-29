# ADR 0009 — Transaksi dipegang orkestrator, notifikasi ditulis setelah commit

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: 30 November 2026 (aturan R6, Keputusan Struktur Repo); dicatat 15 Desember 2026
- Pihak: Kelompok 4 (pemilik fitur Notifications), Kelompok 5 (pemakai `NotificationService`)
- Acuan: FR-M00-07, R6 di [ARCHITECTURE.md](../ARCHITECTURE.md), Spesifikasi Kontrak §3.7

## Konteks

- Satu aksi pengguna sering menyentuh beberapa fitur sekaligus. Contoh: menyetujui usulan judul menetapkan Pembimbing 1, menulis judul kelompok, lalu memberi tahu anggota.
- Bila setiap fitur membuka transaksinya sendiri, kegagalan di tengah jalan meninggalkan data setengah jadi.
- Notifikasi yang terkirim untuk aksi yang akhirnya **dibatalkan** membingungkan pengguna. Contoh: "Pembimbing Anda sudah dipublikasikan", padahal publikasinya gagal.
- Modul 2 memanggil `NotificationService` dari dalam transaksinya sendiri.

## Keputusan

1. **Transaksi milik orkestrator.** Service yang memulai aksi pengguna membuka `DB::transaction`. Layanan yang dipanggilnya tidak membuka transaksi baru (paling jauh savepoint), dan beberapa layanan memeriksa bahwa mereka dipanggil di dalam transaksi (`ConfigurationVersion::assertInTransaction`).
2. **Notifikasi ditulis setelah commit.** `DatabaseNotificationService::notify` menghitung penerima **saat dipanggil** (memakai data yang dilihat transaksi), tetapi menulis baris notifikasi lewat `DB::afterCommit`.
   - Transaksi dibatalkan → tidak ada notifikasi.
   - Tanpa transaksi → langsung ditulis.
3. **Penerima hanya akun aktif.** `dedupeKey` mencegah notifikasi ganda ke penerima yang sama (kunci advisory per penerima + kunci).
4. **Tautan dihitung saat dibaca.** Notifikasi menyimpan `route_name` + `route_params`; URL tujuan dibuat oleh `NotificationPresenter`. Rute yang belum terdaftar tidak menggagalkan pengiriman.
5. **Efek samping lain mengikuti pola yang sama.** Pembersihan berkas yatim (`files:prune-orphans`, ADR 0005) menangani berkas yang sudah tertulis saat transaksi dibatalkan.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Notifikasi langsung di dalam transaksi | Notifikasi ikut ter-rollback hanya bila tabelnya sama; tidak aman untuk kanal lain (mis. email nanti) dan tetap terkirim bila dikirim sebelum gagal |
| Event + listener antre (`ShouldQueue`) | Butuh worker antrean yang berjalan di semua lingkungan; belum tersedia di server kampus saat keputusan dibuat |
| Outbox table + pemroses terpisah | Lebih andal, tetapi terlalu berat untuk notifikasi dalam aplikasi pada skala ini |
| Tiap fitur membuka transaksi sendiri | Data setengah jadi saat langkah berikutnya gagal |

## Akibat

- Positif: tidak ada notifikasi palsu untuk aksi yang gagal; aksi lintas fitur atomik; Modul 2 mendapat perilaku yang sama tanpa usaha tambahan.
- Negatif: bila proses berhenti tepat setelah commit dan sebelum callback `afterCommit` berjalan, notifikasi hilang. Ini diterima untuk notifikasi dalam aplikasi.
- Pengembang harus ingat: jangan membuka transaksi di layanan yang dipanggil orkestrator, dan jangan mengirim efek samping eksternal sebelum commit. Aturan ini dijaga lewat review dan tes kegagalan, bukan tes Arch.
