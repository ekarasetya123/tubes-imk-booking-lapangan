# Daftar Foto yang Perlu Disediakan Manual (TAHAP 2)

File di bawah ini **tidak di-commit ke repo** (tidak ada foto sungguhan di repo karena alat pembuat gambar tidak tersedia dan pembuatan ilustrasi dilarang). Pemilik proyek menempatkan file gambar secara manual di `assets/img/foto/` sesuai daftar berikut.

## Aturan foto (wajib)

- Sumber hanya **Unsplash**, **Pexels**, atau **Pixabay** dengan lisensi bebas komersial **tanpa wajib atribusi**.
- DILARANG mengambil dari Google Images / Bing Images.
- Format: **JPG**, maksimal **2 MB** per file.
- Jika foto belum tersedia, biarkan aplikasi menggunakan **fallback gradien** (`foto_lapangan()` di `includes/helpers.php`) — **JANGAN mengarang ilustrasi atau mengambil gambar dari sumber tidak jelas**.

## Daftar file yang dibutuhkan

| File | Lokasi | Digunakan di | Keterangan |
|------|--------|--------------|------------|
| `hero.jpg` | `assets/img/foto/hero.jpg` | `public/index.php` (hero beranda) | Foto lapangan olahraga luas, resolusi cukup lebar agar rapi di desktop (fallback gradien sudah aktif). |
| `lapangan-1.jpg` | `assets/img/foto/lapangan-1.jpg` | kartu lapangan id=1 (futsal) | Foto lapangan futsal. |
| `lapangan-2.jpg` | `assets/img/foto/lapangan-2.jpg` | kartu lapangan id=2 (futsal) | Foto lapangan futsal. |
| `lapangan-3.jpg` | `assets/img/foto/lapangan-3.jpg` | kartu lapangan id=3 (badminton) | Foto lapangan badminton. |
| `lapangan-4.jpg` | `assets/img/foto/lapangan-4.jpg` | kartu lapangan id=4 (badminton) | Foto lapangan badminton. |
| `futsal-default.jpg` | `assets/img/foto/futsal-default.jpg` | fallback jika `lapangan-{id}.jpg` belum ada | Foto generik lapangan futsal. |
| `badminton-default.jpg` | `assets/img/foto/badminton-default.jpg` | fallback jika `lapangan-{id}.jpg` belum ada | Foto generik lapangan badminton. |

## Prioritas pemilihan foto (dari `foto_lapangan()`)

1. `assets/img/foto/lapangan-{id}.jpg` — foto spesifik per lapangan.
2. `assets/img/foto/{jenis}-default.jpg` — fallback per jenis (futsal / badminton).
3. Div gradien CSS — fallback terakhir agar **tidak ada gambar rusak** (terlihat saat foto belum diunggah pemilik).

## Cara pemasangan

1. Buat folder `assets/img/foto/` jika belum ada.
2. Letakkan file JPG di atas ke dalam folder tersebut.
3. Pastikan `config.php` sudah disalin dan database diimport, lalu buka `http://localhost/lapanganku/public/index.php`.
4. Foto akan muncul otomatis; jika salah satu file hilang, fallback gradien akan menampilkan teks jenis lapangan.

## File SVG lama (sudah tidak digunakan)

File-file ini masih ada di `assets/img/` tetapi **sudah tidak dirujuk oleh kode PHP** (diganti oleh fallback gradien):

- `illust-hero.svg`, `illust-auth.svg`, `illust-lapangan.svg`, `illust-empty.svg`
- `bola-sepak.svg`, `shuttlecock-raket.svg`

Pemilik boleh menghapus atau meninggalkan file-file ini; tidak mempengaruhi tampilan karena tidak ada referensi di HTML/PHP.
