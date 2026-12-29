# ADR 0004 — Akun lokal tanpa email, sesi web dan token API dari satu autentikator

- Status: Diterima (dicatat retroaktif; sudah diterapkan di `main`)
- Tanggal keputusan: 30 November 2026 (Keputusan Struktur Repo: tanpa registrasi, lupa kata sandi, dan 2FA); dicatat 15 Desember 2026
- Pihak: Kelompok 4 (pemilik fitur Auth dan UserManagement), Kelompok 5 (pemakai token `modul2:*`)
- Acuan: FR-M00-01, FR-M00-03, FR-M00-10, FR-M00-15, BR-15, NFR-25

## Konteks

- Pengguna sistem adalah mahasiswa, dosen, Koordinator TA, dan BAAF di satu fakultas. Identitas resmi mereka adalah **NIM/NIP**, bukan email. Kampus tidak menyediakan SSO yang bisa dipakai, dan BR-15 melarang kolom email.
- Akun harus dibuat dan dikendalikan BAAF. Tidak boleh ada pendaftaran mandiri.
- Sistem punya dua jenis klien: halaman web Livewire (sesi) dan klien API (`/api/v1`) untuk SPA maupun skrip/integrasi. Modul 2 juga memakai API yang sama.
- Satu aturan login (username peka huruf, akun nonaktif, rehash) harus berlaku sama di semua jalur. Jika ditulis dua kali, aturannya akan berbeda.

## Keputusan

1. **Akun lokal, login dengan username (NIM/NIP).** Tabel `users` tanpa email. Username disimpan persis seperti didaftarkan dan **peka huruf besar/kecil** (`AccountAuthenticator`, catatan 8–9 Des 2026).
2. **Satu autentikator untuk semua jalur.** `AccountAuthenticator::attempt()` dipakai oleh form web Fortify, `POST /api/v1/auth/login` (sesi SPA), dan `POST /api/v1/auth/tokens` (token).
   - Hash palsu tetap dihitung bila username tidak ada, agar waktu respons tidak membocorkan username.
   - Akun nonaktif baru ditolak **setelah** kata sandi benar.
   - `Hash::needsRehash()` menaikkan cost hash lama saat login.
3. **Fortify hanya untuk login web.** Semua fitur opsional Fortify dimatikan (`config/fortify.php` → `features: []`): tanpa registrasi, lupa kata sandi, verifikasi email, 2FA, atau passkey. Ganti kata sandi ditangani fitur Auth sendiri (`PasswordChanger`).
4. **Dua mode Sanctum:**
   - **Sesi stateful** untuk SPA dari domain `SANCTUM_STATEFUL_DOMAINS` (`$middleware->statefulApi()`).
   - **Personal access token** untuk klien lain, dengan ability **per modul**: `modul1:*` membuka rute Modul 1, `modul2:*` membuka rute Modul 2. Token hanya ditampilkan satu kali.
5. **Siklus hidup akun dijaga middleware dan layanan:**
   - `EnsureAccountIsActive` dan `EnsurePasswordIsChanged` dipasang di setiap tumpukan rute modul.
   - Akun baru dan akun hasil reset wajib mengganti kata sandi saat login pertama (`must_change_password`).
   - Reset oleh BAAF dan penonaktifan akun mengakhiri **semua** sesi dan token (`DatabaseSessionTerminator::terminateAll`). Ganti kata sandi oleh pemilik mengakhiri sesi dan token **lain** saja.
6. **Peran dengan spatie/laravel-permission**, satu peran per jenis akun (`AccountType` → `mahasiswa`, `dosen`, `koordinator`, `baaf`). Hanya satu Koordinator TA aktif per prodi, dijaga indeks unik parsial `users_one_active_coordinator_per_program`.
7. **Pembatasan laju:** `throttle:login` 5 kali per menit per (username + IP) untuk login web, login API, pembuatan token, dan ganti kata sandi.

## Alternatif yang ditolak

| Alternatif | Alasan ditolak |
|---|---|
| Login dengan email + lupa kata sandi lewat email | Bertentangan dengan BR-15; tidak semua pengguna punya email kampus aktif; butuh layanan SMTP |
| SSO kampus (LDAP/OAuth) | Tidak tersedia untuk proyek ini; dapat ditambahkan kemudian sebagai jalur login tambahan ke `AccountAuthenticator` |
| Laravel Passport (OAuth2) | Terlalu berat untuk klien internal; tidak ada pihak ketiga yang perlu alur OAuth |
| Satu ability untuk semua rute API | Token untuk integrasi Modul 2 tidak perlu akses ke rute administrasi Modul 1 |
| Username tidak peka huruf (`lower()` di kueri dan unik) | Diminta klien: NIM ditulis persis seperti terdaftar (mis. `11S24028`) |

## Akibat

- Positif: satu tempat untuk aturan login; akun sepenuhnya dikendalikan BAAF; token dibatasi per modul; kebocoran sesi diputus saat kata sandi berubah.
- Negatif: tanpa "lupa kata sandi", pengguna yang lupa harus datang ke BAAF untuk reset.
- Risiko yang belum ditangani: token Sanctum tidak punya masa berlaku (`config/sanctum.php` → `expiration: null`). Lihat temuan K-01 di [presentasi/ANALISIS-KRIPTOGRAFI.md](../presentasi/ANALISIS-KRIPTOGRAFI.md).
- Batas laju per (username + IP) tidak membatasi serangan ke satu akun dari banyak IP.
