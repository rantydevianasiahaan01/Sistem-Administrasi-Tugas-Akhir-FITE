## Ringkasan
<!-- Apa yang berubah dan mengapa. Sebut FR/BR terkait (mis. FR-M03-07). -->

## Fitur dan tabel
- Fitur: `Modul1/Features/...` atau `Modul2/Features/...`
- Tabel yang ditulis (harus milik fitur ini):

## Periksa
- [ ] Tidak ada impor dari `Features/<fitur lain>`; tidak ada relasi Eloquent lintas fitur
- [ ] Transaksi dipegang orkestrator; notifikasi setelah commit
- [ ] Policy memakai `GroupAccessGate`; uji lintas kelompok/prodi/peran ditulis
- [ ] Aturan "satu yang aktif" punya constraint database dan dipetakan ke 409/422
- [ ] Perbedaan antarprodi lewat konfigurasi, bukan percabangan kode
- [ ] Kontrak publik berubah? Golongan: tambahan (`contract:additive`) / merusak (`ack:k5`) / tidak ada. Bila berubah: `surface.lock.json` diperbarui dan `CHANGELOG-kontrak.md` dicatat
- [ ] Skema berubah? Migrasi baru di `schema/`, dijalankan ke dua database; tabel bersama → `ack:k5`
- [ ] `vendor/bin/pint --test` dan `vendor/bin/pest` lolos
- [ ] `docs/build-tracker.md` (atau `build-tracker-kel5.md`) diperbarui

## Tes
<!-- Tes yang ditambah/diubah dan hasil suite (jumlah lolos). -->
