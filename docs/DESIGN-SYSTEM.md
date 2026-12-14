# Design System — Sistem Administrasi TA FITE

Sumber desain: Figma **figma-proyek** › halaman *PROTIPE DAN DESAIN* (layar M·, D·, K·, B·) dan prototipe HTML v6.
Token didefinisikan di `resources/css/app.css` (`@theme`) sehingga tersedia sebagai kelas Tailwind
(`bg-fite-primary`, `text-fite-text-secondary`, `border-fite-border`, `shadow-fite-card`, ...).
Riwayat penyesuaian dengan Figma: [ui-figma.md](ui-figma.md).

## 1. Prinsip

1. **Formal untuk institusi.** Sistem dipakai BAAF, Koordinator TA, dosen, dan mahasiswa IT Del. Utamakan kejelasan:
   judul halaman, ringkasan angka netral, tabel. Hindari gradasi, hiasan latar, ikon besar berwarna, dan warna mencolok.
2. **Yang menunggu tindakan tampil paling atas** dan diberi penanda biru (garis kiri, angka biru, tombol utama).
   Yang tidak menunggu tetap terlihat tetapi tenang (angka abu-abu, tombol sekunder).
3. **Status selalu berteks**, tidak hanya warna (`<x-ui.badge-status>`).
4. **Seragam antarperan.** Beranda keempat peran memakai pola yang sama (§4).

## 2. Warna

### Token mode Terang

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `fite-primary` | `#0066CC` | Tombol utama, tautan, angka yang menunggu tindakan, bilah atas bawaan |
| `fite-primary-dark` | `#004C99` | Hover tombol utama |
| `fite-tint` | `#EFF6FF` | Latar lembut biru (hover tombol `outline`/`link`) |
| `fite-nav-active` | `#EEF5FD` | Menu samping aktif, latar ikon |
| `fite-bg` | `#F6F7F9` | Latar halaman |
| `fite-card` | `#FFFFFF` | Kartu, tabel |
| `fite-subtle` | `#F8FAFC` | Kepala tabel, latar sekunder, hover baris |
| `fite-border` / `fite-divider` | `#E5E7EB` / `#E0E6ED` | Garis kartu dan pemisah |
| `fite-input` | `#D1D5DB` | Garis input dan tombol sekunder |
| `fite-text` | `#111827` | Teks utama |
| `fite-heading` | `#1E2A44` | Judul bagian (17/600) |
| `fite-text-secondary` | `#4B5563` | Keterangan, label |
| `fite-muted` / `fite-placeholder` | `#9CA3AF` / `#9AA3AF` | Ikon redup, placeholder |
| `fite-success` / `fite-warning` / `fite-danger` / `fite-info` | `#28A745` / `#FFC107` / `#DC3545` / `#17A2B8` | Titik status dan peringatan |
| `fite-disabled` | `#EEF0F3` | Tombol nonaktif |
| `fite-header-sub` | `#DBEAFE` | Teks kedua di bilah atas (identitas akun) |

### Mode Gelap

Kelas `dark` pada `<html>` mengganti token yang sama ke versi gelap (latar `#0B1220`, kartu `#111A2B`,
teks `#E6EAF2`, garis `#24324C`), jadi view tidak perlu menulis `dark:` untuk warna token.
Pilihan disimpan per peramban (`localStorage['fite.tema']`), hanya **Terang** dan **Gelap** (tanpa "Sistem").

### Warna bilah atas (seperti CIS IT Del)

Dipilih dari menu akun › *Warna bilah atas*; dipasang sebagai variabel `--fite-kepala` oleh `partials/tema.blade.php`.

| Pilihan | Terang | Teks kedua | Gelap |
|---|---|---|---|
| Biru (bawaan) | `#0066CC` | `#DBEAFE` | `#0C2A4D` |
| Merah | `#C0392B` | `#FEECE9` | `#5C1A15` |
| Hitam | `#1F2937` | `#E5E7EB` | `#0B1220` |
| Hijau | `#0F7A5C` | `#D1FAE5` | `#0A3D2F` |
| Ungu | `#5B4B9E` | `#E9E5FB` | `#2E2654` |

Semua pilihan memenuhi kontras WCAG AA (≥ 4,5 : 1) untuk teks putih dan teks kedua di mode Terang.

### Nada badge status (`tone`)

| Tone | Latar / teks | Contoh status |
|---|---|---|
| `success` | `#F0FDF4` / `#016630` | Disetujui, Layak, Aktif |
| `warning` | `#FFFBEB` / `#973C00` | Menunggu, Menunggu Verifikasi |
| `danger` | `#FEF2F2` / `#9F0712` | Dikembalikan, Perlu Perbaikan, Ditolak |
| `info` | `#EFF6FF` / `#1C398E` | Berkelompok, Diproses |
| `neutral` | `#E5E7EB` / `#1E2939` | Draf, Dibatalkan, Nonaktif |
| `muted` | `#F1F5F9` / `#314158` | Belum ada dokumen |
| `cyan` | `#ECFEFF` / `#005F78` | Informasi tambahan |

## 3. Tipografi, jarak, bentuk

| Unsur | Ukuran / berat | Kelas |
|---|---|---|
| Font | Inter Variable | `font-sans` |
| Judul halaman | 22 px / 600, tracking −1 % | `x-ui.page-header` |
| Judul bagian / kartu | 17 px / 600, tinggi baris 21 px, warna `fite-heading` | `text-[17px] font-semibold leading-[21px] text-fite-heading` |
| Teks isi / tabel | 14 px | `text-sm` |
| Keterangan | 13 px | `text-[13px] text-fite-text-secondary` |
| Label kecil | 12 px | `text-xs` |
| Angka ringkasan | 24 px / 600, angka tabular | `text-2xl font-semibold tabular-nums` |
| Lebar isi | maks. 1056 px | layout `app` |
| Kartu | sudut 12 px, garis `fite-border`, bayangan `0 2px 4px rgba(15,23,41,.08)` | `rounded-xl border border-fite-border shadow-fite-card` |
| Tombol | tinggi 40 px (`md`) / 34 px (`sm`), sudut 8 px | `x-ui.button` |
| Jarak antarbagian | 24 px | `space-y-6` / `gap-6` |

## 4. Pola tata letak

### 4.1 Beranda (keempat peran)

1. **Kepala halaman.** Koordinator dan BAAF: `<x-ui.page-header>` ("Beranda · Koordinator TA S1IF"). Mahasiswa dan Dosen:
   kartu sapaan (`beranda/partials/sambutan`) dengan tahap yang sedang berjalan.
2. **Pita ringkasan.** Satu kartu, empat kolom angka dipisah garis (dua kolom di layar kecil). Label 13 px, angka 24/600,
   keterangan atau tautan 12 px.
3. **Tabel tindakan.** Judul bagian di atas tabel, lalu `<x-ui.table>`; baris yang menunggu di atas dengan angka biru dan
   tombol utama, sisanya tombol sekunder.
4. **Tabel pendukung** (Seminar & Sidang, Program studi, Kelompok Anda), lalu Pengumuman dan Timeline.

### 4.2 Halaman kerja

`page-header` (judul + deskripsi + tombol aksi di kanan) → filter/tab → tabel atau kartu. Daftar kosong memakai
`emptyTitle`/`emptyDescription` di `x-ui.table` atau `<x-ui.empty-state>`, dengan kalimat yang menjelaskan kapan data akan muncul.

### 4.3 Ruang kelompok

Kartu ringkasan kelompok, lalu **panel lipat** `<x-ui.panel-lipat>` "Fitur ruang kelompok" (daftar fitur bernomor,
ikon, tombol Buka; yang belum terbuka diberi penanda *Terkunci* + alasan) dan "Pengajuan perubahan kelompok".

## 5. Ikon

Heroicons lewat Flux: `<flux:icon.nama class="size-4" />` atau `<flux:icon :name="$nama" />`.
Ukuran 16 px di dalam teks/tombol kecil, 18–20 px di menu dan kepala panel. Ikon hanya penjelas; makna utama tetap di teks.

## 6. Bahasa antarmuka

- Bahasa Indonesia baku, kalimat pendek, kata kerja di tombol ("Tetapkan", "Tinjau 1 MoM", "Buka ruang").
- Tanggal dan waktu dalam WIB: "8 Des 2026 · 08.38 WIB" (`<x-ui.waktu>`).
- Nama peran: Mahasiswa, Dosen, Pembimbing 1/2, Penguji 1/2, Koordinator TA, BAAF.
- NIM mahasiswa ditulis berhuruf kapital (11S24028).
