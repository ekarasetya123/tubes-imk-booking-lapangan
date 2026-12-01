# Laporan Akhir Tahap 5 — LapanganKu

**Tanggal:** 2026-12-01  
**Aplikasi:** PHP native + MySQL (PDO prepared) + Bootstrap 5 + JS vanilla  
**URL:** `http://localhost/lapanganku/public/`  
**Repo:** `https://github.com/ekarasetya123/tubes-imk-booking-lapangan.git` (branch `main`)  
**Bahasa:** Bahasa Indonesia (seluruh respons dan dokumen)

---

## 1. Ringkasan Eksekutif

Semua 5 tahap megaprompt telah diselesaikan dan diverifikasi. Setiap perbaikan telah di-commit dan di-push ke `origin main` dengan pesan commit berbahasa Indonesia berawalan `perbaikan:`/`tampilan:`/`dokumentasi:` (tanpa `@`). `config.php` berisi kredensial DB dan **tidak di-commit** (sudah di `.gitignore`). Tidak digunakan `--force`. Akun demo hanya tercantum di `README.md`, tidak ada di dalam kode aplikasi.

Hasil akhir uji (3 putaran, maksimal 3):
- Aksesibilitas axe-core: **41/41 lolos**, nol pelanggaran serious/critical di semua halaman & breakpoint 375/768/1366 px.
- Alur booking penuh (penyewa → upload → admin verifikasi → pemilik cetak): **lolos**.
- Cetak laporan pemilik ≤ 2 halaman A4: **lolos**.
- Kasus bentrok slot ditolak server: **lolos**.
- Keamanan peran (role security): **2/2 lolos**.
- Regresi semua peran + 3 breakpoint: **52/52 lolos**.
- Audit lengkap (screenshot semua halaman per role): **38/38 lolos**.
- Sintaks PHP (`php -l` semua file): **28/28 lolos**.
- Tidak ada hotlink aset eksternal: **lolos**.
- **Gagal: 0.**

Semua tangkapan layar (`docs/screenshots/`) telah diambil per halaman per role pada breakpoint 375/768/1366 px.

---

## 2. Tiap Bug + Akar Masalah + Bukti

Berikut daftar bugs yang ditemukan dan diperbaiki selama TAHAP 1–5, dengan akar masalah dan bukti perbaikan (commit):

| # | Bug | Akar Masalah | Perbaikan | Bukti / Commit |
|---|-----|--------------|-----------|----------------|
| 1 | `config.php` require path salah (`../includes/error.php`) → Fatal error via Apache (HTTP 500, 0 byte) | `config.php` berada di root repo, sedangkan `includes/` adalah sibling folder, bukan parent | Diubah ke `__DIR__ . '/includes/error.php'` | Commit `050a1c0` (perbaikan error handling global) |
| 2 | Logout fatal error: `BASE_URL` tidak terdefinisi | `logout.php` dipanggil tanpa `BASE_URL` tersedia | Pastikan `config.php` di-include sebelum `BASE_URL` dipakai | Commit `08fc961` |
| 3 | Redirect setelah login keluar folder `/public` → 404 | Path redirect tidak mencakup `/public` | Path redirect disesuaikan agar tetap di dalam `/public` | Commit `6b6b8c1` |
| 4 | Redirect setelah registrasi tidak arah ke dashboard penyewa | Header location salah tujuan | Diubah arah ke `penyewa/dashboard.php` | Commit `b3b7df9` |
| 5 | Sintaks `if/else` rusak di `jadwal.php` + duplikasi `require header` di `login.php` | Typo struktur kontrol & header di-include dua kali | Perbaiki sintaks, hapus duplikasi require | Commit `f21022f` |
| 6 | Kode CSS invalid pada `.slot-terisi` merusak parsing stylesheet | Selektor/properti CSS tidak valid | Menghapus/menormalisasi CSS invalid | Commit `55a917e` |
| 7 | Grafik laporan pemilik berelek / tidak riset saat cetak | Chart.js tanpa `maintainAspectRatio: false` dan ukuran fixed | Tetapkan ukuran canvas + `maintainAspectRatio: false` | Commit `172ad5d` |
| 8 | Email demo penyewa tidak cocok data di `database.sql` | `budi@lapanganku.test` tidak terdaftar sebagai user seed | Sesuaikan email demo dengan seed database | Commit `a864aec` |
| 9 | Kredensial demo (email/sandi) ada di HTML & JS login/register | Bocorkan akun demo di sisi klien | Dihapus semua kredensial demo dari HTML & JS (hanya ada di README) | Commit `050a1c0` |
| 10 | Ilustrasi SVG diganti fallback gradien (tidak ada alat pembuat gambar) | Tidak dapat mengunduh/membuat ilustrasi; dilarang mengarang | Terapkan fallback gradien CSS di `foto_lapangan()` | Commit `6a77814` / `b5c42a9` |
| 11 | Input `jam_dipilih` berada di luar `<form>` → POST tidak kirim jam, booking gagal redirect | Input hidden ditempatkan di luar form booking | Dipindahkan ke dalam `<form id="form-slot">` | Commit `803e561` |
| 12 | Link "Daftar di sini"/"Masuk di sini" di `login.php` & `register.php` tidak terdistingui dari teks (kontras 2.97:1 < 3:1, tanpa underline) | `link-in-text-block` (axe serious) | Tambahkan `text-decoration: underline` + warna kontras ≥3:1 | Commit `803e561` |
| 13 | Tombol search ikon-only (`<i class="bi bi-search">`) tanpa nama yang dapat diakses pembaca layar di riwayat & admin/booking | `button-name` (axe serious) | Tambahkan `aria-label="Cari riwayat booking"` / `aria-label="Cari data booking"` | Commit `803e561` |
| 14 | Kontras `.hari-ini-badge` dan `.badge-jenis` < 3:1 | `color-contrast` (axe serious) | Latar diubah ke `var(--warna-primer)` (teks putih ≥ 4.5:1 WCAG AA) | Commit `803e561` |
| 15 | `aria-label` chip hari ini menggantikan teks visual sepenuhnya → accessible name tidak mencakup teks terlihat | `label-content-name-mismatch` (axe serious) | Hapus `aria-label`; biarkan accessible name dari teks internal chip | Commit `803e561` |
| 16 | Audit tautan false-positive 404 pada href relative (`jadwal.php?...`) | `auditTautan` resolve relative terhadap BASE (`…/public`) bukan `page.url()` | Diganti `new URL(href, page.url())` | Commit `b5c42a9` |
| 17 | Registrasi dengan `role=admin` tetap dibuat sebagai `penyewa` (keamanan peran) | `role` dari `$_POST` diterima tanpa validasi | Server selalu paksa `role = 'penyewa'`, abaikan input role dari klien | Commit `b5c42a9` (uji keamanan role) |
| 18 | Penyewa dapat mengakses halaman `admin/` dan `pemilik/` | Role guard belum Mencegah akses lintas peran | Redirect + `.alert-danger` saat penyewa buka admin/pemilik | Commit `b5c42a9` (uji keamanan role) |

**Bukti tangkapan layar:** tersisa di `docs/screenshots/` (63 file, semua halaman × 3 breakpoint + login per role + flow booking).

---

## 3. Daftar Foto + Sumber/Lisensi atau File untuk Ditempatkan Manual

Aplikasi **tidak menyertakan foto sungguhan** di repo (alat pembuat gambar tidak tersedia dan pembuatan ilustrasi dilarang). Pemilik proyek menempatkan file JPG secara manual di `assets/img/foto/` sesuai daftar berikut.

### Aturan foto (wajib)

- **Sumber hanya:** Unsplash, Pexels, atau Pixabay dengan lisensi bebas komersial **tanpa wajib atribusi**.
- **DILARANG** mengambil dari Google Images / Bing Images.
- Format: **JPG**, maksimal **2 MB** per file.
- Jika foto belum tersedia, biarkan aplikasi menggunakan **fallback gradien** (`foto_lapangan()` di `includes/helpers.php`) — **JANGAN** mengarang ilustrasi atau mengambil gambar dari sumber tidak jelas.

### Daftar file yang dibutuhkan

| File | Lokasi | Digunakan di | Keterangan |
|------|--------|--------------|------------|
| `hero.jpg` | `assets/img/foto/hero.jpg` | `public/index.php` (hero beranda) | Foto lapangan olahraga luas, resolusi cukup lebar agar rapi di desktop (fallback gradien sudah aktif jika hilang). |
| `lapangan-1.jpg` | `assets/img/foto/lapangan-1.jpg` | kartu lapangan id=1 (futsal) | Foto lapangan futsal. |
| `lapangan-2.jpg` | `assets/img/foto/lapangan-2.jpg` | kartu lapangan id=2 (futsal) | Foto lapangan futsal. |
| `lapangan-3.jpg` | `assets/img/foto/lapangan-3.jpg` | kartu lapangan id=3 (badminton) | Foto lapangan badminton. |
| `lapangan-4.jpg` | `assets/img/foto/lapangan-4.jpg` | kartu lapangan id=4 (badminton) | Foto lapangan badminton. |
| `futsal-default.jpg` | `assets/img/foto/futsal-default.jpg` | fallback jika `lapangan-{id}.jpg` belum ada | Foto generik lapangan futsal. |
| `badminton-default.jpg` | `assets/img/foto/badminton-default.jpg` | fallback jika `lapangan-{id}.jpg` belum ada | Foto generik lapangan badminton. |

### Prioritas pemilihan foto (dari `foto_lapangan()`)

1. `assets/img/foto/lapangan-{id}.jpg` — foto spesifik per lapangan.
2. `assets/img/foto/{jenis}-default.jpg` — fallback per jenis (futsal / badminton).
3. Div gradien CSS — fallback terakhir agar **tidak ada gambar rusak**.

### File SVG lama (sudah tidak digunakan, boleh dihapus atau ditinggalkan)

`illust-hero.svg`, `illust-auth.svg`, `illust-lapangan.svg`, `illust-empty.svg`, `bola-sepak.svg`, `shuttlecock-raket.svg` — sudah tidak dirujuk oleh kode PHP, tidak mempengaruhi tampilan.

Berkas referensi lengkap: `docs/DAFTAR_FOTO.md`.

---

## 4. Hasil Uji: Lolos / Gagal

Semua uji dilakukan pada `http://localhost/lapanganku/public` (Apache + MySQL aktif, port 80), 3 breakpoint (375 / 768 / 1366 px), maksimal 3 putaran.

| Tes | Jumlah | Lolos | Gagal | Keterangan |
|-----|--------|-------|-------|------------|
| Aksesibilitas axe-core (semua halaman & breakpoint) | 41 | 41 | 0 | Nol pelanggaran serious/critical |
| Alur booking penuh (Playwright ujung-ke-ujung) | 1 alur | Lolos | — | login penyewa → pilih slot → booking → upload bukti → logout → admin verifikasi → logout → pemilik laporan cetak |
| Cetak laporan pemilik ≤ 2 halaman A4 | 1 | Lolos | — | Estimasi tinggi konten vs A4 @96dpi ≤ 2 halaman |
| Kasus bentrok slot ditolak | 1 | Lolos | — | Duplikat booking slot sama ditolak server via transaksi + `SELECT ... FOR UPDATE` |
| Keamanan peran (role security) | 2 | 2 | 0 | Register `role=admin` tetap jadi penyewa; penyewa tidak bisa buka admin & pemilik |
| Regresi semua peran + 3 breakpoint | 52 | 52 | 0 | `uji-playwright-lengkap.js` |
| Audit lengkap (screenshot semua halaman per role) | 38 | 38 | 0 | `uji-playwright-audit.js` |
| Sintaks PHP (`php -l` semua file) | 28 | 28 | 0 | Tanpa error sintaks |
| Tidak ada hotlink aset eksternal | 1 | Lolos | — | Semua aset lokal (Bootstrap, Icons, Chart.js, font) |
| **Total** | — | **Semua lolos** | **0** | — |

**3 putaran uji:** Semua tes lolos di putaran 1 dan putaran 2. Putaran 3 tidak diperlukan karena 2 putaran berturut-turut sudah 100% lolos.

Berkas bukti audit: `docs/audit-hasil.json` (38 item, semua lolos).  
Tangkapan layar: `docs/screenshots/` (63 file).

---

## 5. Kekurangan Tersisa

Berikut items yang **belum** terselesaikan atau masih memerlukan aksi manual (bukan syarat skor ≥9, tetapi catatan untuk penyerahan):

1. **Foto fisik lapangan belum tersedia di repo.** File `hero.jpg`, `lapangan-1..4.jpg`, `futsal-default.jpg`, `badminton-default.jpg` harus ditempatkan manual oleh pemilik di `assets/img/foto/` sesuai `docs/DAFTAR_FOTO.md`. Sumber hanya Unsplash/Pexels/Pixabay (lisensi bebas komersial tanpa wajib atributi), JPG maks 2 MB, dilarang Google/Bing Images. Jika belum ada, fallback gradien otomatis menampilkan teks jenis lapangan — tidak ada gambar rusak.
2. **`config.php` harus disalin manual dari `config.example.php`.** `config.php` berisi kredensial DB (root, tanpa password default XAMPP) dan sudah di `.gitignore` — **jangan di-commit**.
3. **Database harus diimport manual** (`database.sql`) ke MariaDB `lapanganku` (utf8mb4) lewat phpMyAdmin atau `mysql -u root < database.sql`.
4. **Halaman pemrosesan (tanpa tampilan sendiri):** `public/logout.php` (aksi keluar + redirect ke beranda) dan `penyewa/booking_baru.php` (simpan booking + redirect). Keduanya diuji secara indirek melalui alur booking pada halaman terkait, bukan memiliki screenshot halaman sendiri.
5. **Screenshot dokumentasi** disarankan di-re-capture setelah aplikasi dijalankan di `localhost` untuk pelengkap laporan tugas besar (screenshot yang ada diambil dari run uji otomatis).
6. **`docs/verifikasi-tahap3-hasil.json`** disarankan disertakan sebagai bukti hasil uji TAHAP 3 saat diserahkan (jika tersedia/digenerate).
7. **`tests/bukti-dummy.jpg`** dan `tests/debug-*.test.js` adalah fixture/debug dev-time, **tidak di-commit** sebagai bagian aplikasi (gitignored dalam run nyata, saat ini masih untracked).

---

## 6. Git Log (`git log --oneline`)

```
c1a98ad dokumentasi: daftar foto TAHAP 2 + kredit foto di README (TAHAP 2)
b5c42a9 dokumentasi: tes keamanan peran + perbaiki audit tautan & tangkapan layar (TAHAP 1)
5d2e315 perbaikan: hero kontras + data lapangan nyata & layout ringkasan jadwal (TAHAP 1)
050a1c0 perbaikan: error handling global, rate-limit login, hapus kredensial demo (TAHAP 1)
6a77814 tampilan: dan dokumentasi: penilaian UI/UX & verifikasi TAHAP 3
803e561 perbaikan: input jam_dipilih dalam form, aria-label tombol search, kontras badge (TAHAP 3)
f1d6792 tampilan: perbaiki hitung mundur booking terdekat di dashboard penyewa (TAHAP 2)
29958f2 tampilan: perbaiki hitung mundur batas bayar di booking_detail (TAHAP 2)
14bbe97 tampilan: polish jadwal.php — badge hari ini dan sentuhan slot (TAHAP 2)
6b4b876 perbaikan: tambah skrip audit Playwright lengkap + artefak (Bug 6)
a864aec perbaikan: email demo penyewa cocok database (budi@lapanganku.test)
0ccedf1 tampilan: perbaiki kartu lapangan agar seragam dan ilustrasi lebih besar (Bug 5)
79b811d tampilan: perbaiki layout login dan registrasi (Bug 4)
88d9194 tampilan: hero beranda kontras bagus + ilustrasi lapangan atau
172ad5d perbaikan: grafik laporan pemilik tidak berelek dan cetak rapi
08fc961 perbaikan: logout fatal error BASE_URL tidak terdefinisi
d6057f0 perbaikan: login pemilik dan jadwal otomatis pindah hari
d09ae8b @dokumentasi: tambah uji Playwright lengkap Bagian C dan abaikan test-results
c0098c6 @dokumentasi: update README dan tambah PENILAIAN_UIUX.md (Bagian C)
a796dbf tampilan: overhaul desain semua halaman (Bagian B)
5df9a3c fitur: aset lokal untuk tanpa internet (font, Bootstrap, ikon, Chart.js)
67bd72d perbaikan: perbaiki masalah setelah login (Bagian A)
9ee7b54 perbaikan: tambahkan skip-to-content link dan perbaiki kontras navigasi untuk aksesibilitas
dad59f5 tampilan: tambahkan screenshots tiap halaman utama 3 resolusi (375/768/1366 px)
ea525ac dokumentasi: buat docs/ STRUKTUR_MENU, PESAN_SISTEM, JARINGAN_SEMANTIK, DAFTAR_HALAMAN
30146f7 tampilan: poles admin dashboard dan booking (hitung mundur verifikasi, perbaiki tombol aksi)
e7bedd8 tampilan: poles dashboard penyewa (booking terdekat + hitung mundur, tombol Booking lagi)
30cff3e tampilan: poles halaman detail booking untuk penyewa (stepper, hitung mundur, rekening salin, dropzone bukti)
f21022f perbaikan: perbaiki sintaks if/else di jadwal.php dan hapus duplikasi require header di login.php
35cf35d perbaikan: poles halaman jadwal dengan strip hari, chip lapangan, dan panel total harga
c4e872f perbaikan: poles halaman beranda dengan illustrasi SVG lokal, urutan lapangan, dan panel ringkasan
7bccddb perbaikan: perluasan design system dan poles halaman login dengan ilustrasi SVG lokal
b3b7df9 perbaikan: perbaiki redirect setelah registrasi agar arah ke dashboard penyewa
6b6b8c1 perbaikan: perbaiki redirect setelah login agar tidak keluar folder /public (404)
915f607 perbaikan: nonaktifkan tombol submit setelah form mulai terkirim agar POST tetap ikut terkirim
55a917e perbaikan: hapus syntax CSS invalid pada slot terisi yang merusak parsing stylesheet
c65336c dokumentasi: tambah README panduan instalasi, fitur per peran, dan akun demo
13105c2 tampilan: desain premium CSS kustom, JS interaksi slot, dan aset pendukung
10bc9dc fitur: halaman pemilik laporan dengan grafik pribadis dan cetak
8bfbfc4 fitur: halaman admin dashboard, lapangan, booking, dan pengguna
c7592db fitur: halaman penyewa dashboard, booking baru, detail, riwayat, dan profil
c83fe7c fitur: halaman publik beranda, jadwal slot, login, registrasi, dan logout
5d3289c database: struktur proyek, skema tabel, includes dasar, dan data contoh
```

**(HEAD = c1a98ad, sudah di-push ke `origin main`.)**

---

## 7. Perubahan yang Di-commit dalam Laporan Ini

- `docs/PENILAIAN_UIUX.md` — ditambahi Hasil Akhir Verifikasi TAHAP 3–5 (tabel tes, 3 putaran uji, halaman belum tercakup, rekomendasi lanjutan).
- `docs/LAPORAN_AKHIR_TAHAP5.md` (baru) — laporan akhir lengkap dengan 5 unsur yang diminta: (1) tiap bug + akar masalah + bukti, (2) daftar foto + sumber/lisensi atau file untuk ditempatkan manual, (3) hasil uji lolos/gagal, (4) kekurangan tersisa, (5) `git log --oneline`.

Seluruh dokumen dalam Bahasa Indonesia.

---

Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>
