# Architecture Decision Records (ADR)

Catatan keputusan arsitektur Sistem Administrasi TA FITE. Setiap ADR menjelaskan **konteks**, **keputusan**, **alternatif yang ditolak**, dan **akibatnya**, supaya anggota tim yang baru (atau tim berikutnya) tahu *mengapa* sistem dibangun seperti sekarang.

## Daftar

| No. | Judul | Status | Area |
|---|---|---|---|
| [0001](0001-modular-monolith-features-first.md) | Modular monolith *features-first* di satu repo Laravel | Diterima | Struktur |
| [0002](0002-kontrak-publik.md) | Kontrak publik Modul 1 v1.0.0 | Diterima | Integrasi Modul 1–2 |
| [0003](0003-bcrypt-impor-pengguna.md) | Bcrypt 10 putaran untuk akun hasil impor massal | Diusulkan | Keamanan |
| [0004](0004-akun-lokal-dan-autentikasi.md) | Akun lokal tanpa email, sesi web dan token API dari satu autentikator | Diterima | Keamanan |
| [0005](0005-berkas-privat-dan-signed-url.md) | Berkas di disk privat, diunduh lewat signed URL dengan pemeriksaan hak ulang | Diterima | Berkas, keamanan |
| [0006](0006-enkripsi-kolom-catatan.md) | Enkripsi aplikasi untuk kolom catatan bebas | Diterima | Keamanan |
| [0007](0007-snapshot-konfigurasi-kelompok.md) | Konfigurasi prodi sebagai data berversi, dibekukan per kelompok | Diterima | Domain |
| [0008](0008-integritas-data-di-database.md) | Aturan bisnis dijaga dua lapis: layanan dan constraint basis data | Diterima | Data |
| [0009](0009-transaksi-dan-notifikasi-setelah-commit.md) | Transaksi dipegang orkestrator, notifikasi ditulis setelah commit | Diterima | Konsistensi |
| [0010](0010-kesiapan-maju-dihitung-saat-dibaca.md) | Status kesiapan maju dihitung saat dibaca, tidak disimpan | Diterima | Domain, integrasi |

ADR 0004–0010 dicatat **retroaktif** pada 15 Desember 2026: keputusannya sudah diterapkan di `main`, dan ADR ini mendokumentasikannya beserta bukti di kode.

## Hubungan antar-ADR

```mermaid
flowchart LR
    A1[0001 Modular monolith] --> A2[0002 Kontrak publik]
    A1 --> A8[0008 Integritas di DB]
    A2 --> A10[0010 Kesiapan maju]
    A7[0007 Snapshot konfigurasi] --> A10
    A4[0004 Autentikasi] --> A3[0003 Bcrypt impor]
    A5[0005 Berkas privat] --> A9[0009 Setelah commit]
    A4 -. APP_KEY .- A6[0006 Enkripsi kolom]
    A5 -. APP_KEY .- A6
```

## Kapan menulis ADR baru

Tulis ADR bila sebuah keputusan:

- sulit atau mahal dibatalkan (skema, kontrak publik, cara autentikasi, penyimpanan berkas);
- memengaruhi lebih dari satu fitur atau kedua kelompok;
- memilih satu pendekatan di antara beberapa yang masuk akal;
- akan membuat pengembang baru bertanya "kenapa begini?".

Perubahan kecil di dalam satu fitur tidak perlu ADR.

## Cara menulis

1. Salin format ADR yang ada. Nomor berikutnya: **0011**. Nama berkas: `NNNN-judul-singkat-dengan-tanda-hubung.md`.
2. Isi bagian: **Status**, **Tanggal keputusan**, **Pihak**, **Acuan**, lalu **Konteks**, **Keputusan**, **Alternatif yang ditolak**, **Akibat**.
3. Status yang dipakai:
   - **Diusulkan**: menunggu persetujuan tim.
   - **Diterima**: berlaku.
   - **Digantikan oleh NNNN**: tidak berlaku lagi. ADR lama tidak dihapus; tambahkan tautan ke ADR penggantinya.
4. Keputusan yang menyentuh kontrak publik atau skema bersama harus disetujui Kelompok 5 (label `ack:k5`, ADR 0002).
5. Tambahkan baris di tabel **Daftar** di atas.
