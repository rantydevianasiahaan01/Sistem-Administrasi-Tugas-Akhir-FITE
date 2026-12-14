# Komponen UI — Sistem Administrasi TA FITE

Komponen Blade bersama di `resources/views/components/ui/` (dipanggil `<x-ui.nama>`) dan
`resources/views/components/modul1/` (`<x-modul1.nama>`). Pakai komponen ini sebelum menulis markup baru,
supaya tampilan semua halaman seragam. Warna dan ukuran mengikuti [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md).
Angka "dipakai" = jumlah pemakaian di kode saat dokumen ditulis (10 Des 2026).

## Tata letak dan kerangka

| Komponen | Props | Contoh | Dipakai |
|---|---|---|---|
| `<x-layouts::app>` | `title` | `<x-layouts::app title="Kelola Akun"> ... </x-layouts::app>` | semua halaman |
| `<x-ui.page-header>` | `title`, `description?`; slot = tombol aksi di kanan | `<x-ui.page-header title="Arsip Digital" description="..."><x-ui.button>...</x-ui.button></x-ui.page-header>` | 94 |
| `<x-ui.card>` | atribut `class` (atur padding sendiri, mis. `p-6` atau `p-0`) | `<x-ui.card class="p-6">...</x-ui.card>` | 86 |
| `<x-ui.panel-lipat>` | `id`, `kunci` (kunci localStorage), `judul`, `keterangan?`, `ikon?` | `<x-ui.panel-lipat id="panel-fitur" :kunci="'ruang-fitur-'.$id" judul="Fitur ruang kelompok">...</x-ui.panel-lipat>` | 3 |
| `<x-ui.prototype-note>` | — | Label kuning "Prototipe" di halaman contoh | 39 |

## Data

| Komponen | Props | Catatan |
|---|---|---|
| `<x-ui.table>` | `headers` (array label kolom), `empty`, `emptyTitle`, `emptyDescription`, `start` (nomor baris pertama untuk tabel berhalaman: `$paginator->firstItem()`) | Kolom **No** ditambahkan otomatis. Isi slot berupa `<tr>`/`<td>`. Kolom aksi beri label `''` dan sel `text-end`. Dipakai 39 kali. |
| `<x-ui.panel-table>` | `title`, `description?`, `headers`, `empty`, `emptyText` | Tabel di dalam kartu berjudul (pola Modul 2). Dipakai 25 kali. |
| `<x-ui.badge-status>` | `status` (kunci baku), `tone?` (`success`, `warning`, `danger`, `info`, `neutral`, `muted`, `cyan`, `none`), `dot?` | `status="menunggu"` menghasilkan teks "Menunggu" bernada kuning. Teks bisa diganti lewat slot. Dipakai 155 kali. |
| `<x-ui.info-box>` | `label`, `value?`, `subtle?` | Kotak label + nilai, mis. Status / Layak. |
| `<x-ui.waktu>` | `at` (Carbon/DateTime), `absolut?` (bawaan `true`) | "8 Des 2026 · 08.38 WIB" + keterangan relatif yang diperbarui sendiri ("kemarin"). |
| `<x-ui.empty-state>` | `icon?`, `title`, `description?`; slot = tombol | Untuk daftar kosong di luar tabel. Tulis kapan data akan muncul. |
| `<x-ui.stepper>` | `steps` = `[['label' => ..., 'state' => 'done' \| 'current' \| ...]]` | Langkah alur (dipakai di halaman prototipe dan nilai akhir Modul 2). |

## Aksi dan masukan

| Komponen | Props | Catatan |
|---|---|---|
| `<x-ui.button>` | `variant` (`primary`, `secondary`, `outline`, `danger`, `success`, `link`, `ghost`, `ghost-danger`), `size` (`md` 40 px, `sm` 34 px), `type`, `href?` (menjadi `<a>`), `icon?`, `disabled?` | Tombol dengan `href` menjadi tautan; tambahkan `wire:navigate` untuk pindah halaman tanpa muat ulang. Dipakai 403 kali. |
| `<x-ui.field>` | `label?`, `placeholder`, `options?` (menjadi `<select>`), `type` (`text`, `textarea`, ...), `value?`, `required?` | Kolom formulir sederhana (terutama halaman prototipe). Formulir Livewire umumnya memakai `<flux:input>`/`<flux:select>` dengan `wire:model`. |
| `<x-ui.unggah-berkas>` | `model` (properti Livewire), `accept` (mis. `.pdf,.docx`), `maksMb`, `label?`, `id?`, `bantuan?`, `wajib?`, `ringkas?`, `nonaktif?` | Kotak pilih berkas yang jelas: memeriksa jenis dan ukuran **sebelum** diunggah, menampilkan status (kosong, mengunggah, siap, galat). Batas efektif = yang terkecil dari `maksMb` dan batas server. |
| `<x-ui.modal>` | `name`, `title`, `width?`; slot `footer` | Dibuka dengan event `buka-modal` (`$dispatch('buka-modal', 'kembalikan')` atau dari Livewire `$this->dispatch('buka-modal', 'kembalikan')`), ditutup dengan `tutup-modal` atau Esc. |
| `<x-ui.alert>` | `variant` (`info`, `success`, `warning`, `danger`), `heading?`, `icon?`; slot `action` | Tanpa isi menampilkan flash `session('status')`/`session('error')` otomatis. Dipakai 129 kali. |
| `<x-ui.tabs>` | `tabs` = `['kunci' => 'Label']`, `model` (variabel Alpine, bawaan `tab`) | Tab sisi peramban tanpa muat ulang. Untuk tab yang perlu tersimpan di URL, pakai properti Livewire `#[Url]` (contoh: Penetapan & Publikasi Pembimbing). |
| `<x-ui.pills>` | `pills` = `['kunci' => ['Label', jumlah?]]`, `model` | Saringan berbentuk pil dengan angka. |

## Komponen khusus Modul 1

| Komponen | Props | Catatan |
|---|---|---|
| `<x-modul1.app-header>` | `unread` | Bilah atas: logo, tombol sidebar, pilihan prodi/periode (Koordinator), tema, lonceng, menu akun (Profil, Tampilan Terang/Gelap, Warna bilah atas, Logout). |
| `<x-modul1.sidebar-nav>`, `<x-modul1.bottom-nav>` | — | Menu dari `config/modul1.php` (`menu.<peran>`). Item yang belum tersedia redup + gembok. Hanya satu anak menu yang disorot. |
| `<x-modul1.ruang-kelompok>` | `group`, `actor`, `active`, `counts` | Kerangka halaman di dalam ruang kelompok (judul kelompok + navigasi fitur). |
| `<x-modul1.unduh-template>` | `jenis` (`mom`, `la`, `lembar_bimbingan`, `spm_sempro`), `groupId?`, `bawaan?`, `catatan?` | Tautan unduh template form: template unggahan Koordinator bila ada, selain itu template resmi bawaan (`resources/templates/form/`). |
| `<x-modul1.logo>` | — | Logo IT Del. |

## Pola yang sering dipakai

**Pita ringkasan angka** (Beranda): satu `rounded-xl border` berisi `<dl class="grid grid-cols-2 lg:grid-cols-4">`,
setiap sel `px-6 py-5` dengan label 13 px, angka `text-2xl font-semibold tabular-nums`, keterangan 12 px.
Contoh: `app/Modules/Modul1/Features/Dashboard/Views/beranda/partials/koordinator.blade.php`.

**Tabel tindakan:** judul bagian `text-[17px] font-semibold text-fite-heading` di atas `<x-ui.table>`;
angka menunggu `font-semibold text-fite-primary`, tombol `:variant="$n > 0 ? 'primary' : 'secondary'"`.

**Pilihan di dalam menu Flux** yang tidak boleh menutup menu: elemen `div role="radio" tabindex="0"` dengan
`x-on:click.stop` dan `x-on:keydown.enter.prevent.stop` (lihat `app-header.blade.php`), bukan `<button>`.
