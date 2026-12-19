# Laporan Pengujian & Verifikasi — JajanKu Bausasran

Tanggal Pengujian: 19 Desember 2026  
Lingkungan: XAMPP Windows — Apache (`httpd`), PHP 8.5.13, MySQL/MariaDB (`127.0.0.1:3306`)  
URL Uji: `http://localhost/JajanKuBausasran/`

---

## 1. Ringkasan Verifikasi Lingkungan & Kode

| Pemeriksaan | Hasil | Detail |
|---|---|---|
| Status Apache & MySQL XAMPP | **LULUS** | Proses `httpd` (PID 7600, 8912) dan `mysqld` (PID 14308) aktif |
| Impor `database/schema.sql` | **LULUS** | Database `jajanku_bausasran` (`utf8mb4`) dibuat tanpa error |
| Impor `database/seed.sql` | **LULUS** | Seluruh tabel terisi (lihat tabel jumlah baris di bawah) |
| Lint PHP (`php -l` semua file) | **LULUS** | **33 file PHP**, **0 syntax error** |
| Pengecekan aset lokal | **LULUS** | 8 aset lokal terdeteksi & seluruhnya HTTP 200 (0 error 404) |
| Pengujian End-to-End HTTP & Negatif | **LULUS** | **37 / 37 skenario lulus** |

### Jumlah Baris Tabel Setelah Impor (`seed.sql`)

| Tabel | Jumlah Baris | Keterangan |
|---|---:|---|
| `users` | 17 | 1 Super Admin + 15 Admin UMKM aktif + 1 akun demo nonaktif |
| `umkm_profiles` | 16 | 15 UMKM aktif (`UMKM-01`–`UMKM-15`) + 1 UMKM demo nonaktif |
| `products` | 16 | 15 produk aktif (5 Minuman, 5 Makanan, 5 Jajanan) + 1 produk dari akun nonaktif |
| `knowledge_entries` | 26 | 10 KB umum (`KB-01`–`KB-10`) + 15 KB produk (`KB-PRD-01`–`KB-PRD-15`) + 1 pengajuan `pending` |
| `village_profile` | 1 | Profil singkat Kelurahan Bausasran |
| `chatbot_logs` | 3 | Contoh riwayat interaksi awal |

---

## 2. Tabel Skenario Pengujian End-to-End & Negatif

| # | Skenario Uji | Ekspektasi | Hasil | Status |
|---|---|---|---|---|
| 1 | Buka Beranda & Katalog (`index.php`) | HTTP 200, tanpa PHP warning/notice | HTTP 200, bersih | **LULUS** |
| 2 | Filter Kategori Minuman (`?cat=minuman`) | Hanya menampilkan produk Minuman | HTTP 200, bersih | **LULUS** |
| 3 | Filter Harga `< Rp15.000` (`?price=under15`) | Hanya produk harga < 15.000 | HTTP 200, bersih | **LULUS** |
| 4 | Pencarian kata kunci (`?q=gudeg`) | Menampilkan Nasi Gudeg Krecek Komplit | HTTP 200, bersih | **LULUS** |
| 5 | Pagination halaman 2 (`?page=2`) | Menampilkan sisa produk aktif | HTTP 200, bersih | **LULUS** |
| 6 | Pencarian kosong (`?q=produkxyz999`) | Empty state + tombol Reset Filter | HTTP 200, bersih | **LULUS** |
| 7 | Detail Produk aktif (`product.php?id=1`) | Detail lengkap + tombol WA | HTTP 200, bersih | **LULUS** |
| 8 | Halaman Chatbot (`chatbot.php`) | UI chat + quick prompt + status mode | HTTP 200, bersih | **LULUS** |
| 9 | Halaman Login (`login.php`) | Form login + CSRF + toggle sandi | HTTP 200, bersih | **LULUS** |
| 10 | Produk akun nonaktif di katalog publik | Otomatis disembunyikan | Tidak tampil di hasil pencarian | **LULUS** |
| 11 | Akses langsung detail produk akun nonaktif (`?id=16`) | Ditolak 404 | HTTP 404 | **LULUS** |
| 12 | Verifikasi semua aset CSS/JS/gambar lokal | 0 error 404 | 8/8 aset HTTP 200 | **LULUS** |
| 13 | Redirect WhatsApp (`wa_track.php?id=1`) | 302 ke `wa.me/6281200001001` dengan pesan exact | `https://wa.me/6281200001001?text=Halo%2C%20saya%20mau%20pesan%20Wedang%20Uwuh%20Rempah%20Bausasran` | **LULUS** |
| 14 | Chatbot API: `"Bagaimana cara pesan lewat WA?"` | Mode `local_kb`, sumber `KB-04` | Cocok `KB-04` | **LULUS** |
| 15 | Chatbot API: `"Berapa harga Wedang Uwuh?"` | Mode `local_kb`, memuat `12.000` | Cocok `KB-PRD-01` | **LULUS** |
| 16 | Chatbot API: pertanyaan di luar KB | Mode `fallback` + arahan ramah | Mode `fallback` | **LULUS** |
| 17 | Chatbot API: Guard Privasi (NIK 16 digit) | Diblokir & tidak disimpan mentah | Mode `privacy_blocked` | **LULUS** |
| 18 | Chatbot API: Token CSRF tidak valid | Ditolak | HTTP 403 | **LULUS** |
| 19 | Akses Dashboard UMKM tanpa login | Redirect ke `login.php` | HTTP 302 ke `login.php` | **LULUS** |
| 20 | Akses Dashboard Super Admin tanpa login | Redirect ke `login.php` | HTTP 302 ke `login.php` | **LULUS** |
| 21 | Login dengan kata sandi salah | Ditolak dengan pesan error jelas | HTTP 200, pesan "tidak sesuai" | **LULUS** |
| 22 | Login dengan akun UMKM nonaktif | Ditolak dengan pesan ramah | HTTP 200, pesan "dinonaktifkan" | **LULUS** |
| 23 | Login Admin UMKM (`dimas@umkmbausasran.id`) | Redirect ke Dashboard UMKM | HTTP 302 ke `modules/umkm/dashboard.php` | **LULUS** |
| 24 | Dashboard Admin UMKM terbuka | HTTP 200, nama UMKM sesuai | HTTP 200, bersih | **LULUS** |
| 25 | Admin UMKM mencoba akses Dashboard Super Admin | Ditolak 403 Forbidden | HTTP 403 | **LULUS** |
| 26 | Admin UMKM mencoba hapus produk UMKM lain (`id=1`) | Ditolak 403 Forbidden | HTTP 403 | **LULUS** |
| 27 | Admin UMKM tambah produk baru | Tersimpan di DB & tampil di tabel | Produk uji tampil (`ID=19`) | **LULUS** |
| 28 | Admin UMKM edit produk | Nama & harga terupdate di MySQL | Terupdate (`14500`) | **LULUS** |
| 29 | Admin UMKM toggle stok produk | Status berubah menjadi `0` (habis) | `is_available = 0` | **LULUS** |
| 30 | Admin UMKM hapus produk uji | Baris terhapus dari MySQL | `COUNT(*) = 0` | **LULUS** |
| 31 | Login Super Admin (`admin@kelurahanbausasran.id`) | Redirect ke Dashboard Super Admin | HTTP 302 ke `modules/admin/dashboard.php` | **LULUS** |
| 32 | Semua 4 tab Dashboard Super Admin (`umkm`, `kb`, `kelurahan`, `log`) | HTTP 200, tanpa error PHP | Semua 4 tab bersih | **LULUS** |
| 33 | Super Admin buat akun UMKM baru | Tersimpan di `users` & `umkm_profiles` | User ID=20 (`is_active=1`) | **LULUS** |
| 34 | Super Admin nonaktifkan akun UMKM | `is_active` berubah jadi `0` | `is_active = 0` | **LULUS** |
| 35 | Super Admin tambah entri KB resmi | Tersimpan di `knowledge_entries` | KB ID=29 | **LULUS** |
| 36 | Super Admin hapus entri KB uji | Baris terhapus dari MySQL | `COUNT(*) = 0` | **LULUS** |
| 37 | Pembersihan data uji & logout aman | Database kembali ke kondisi seed awal | Bersih | **LULUS** |

---

## 3. Temuan & Perbaikan Selama Pengujian

1. **Path `require_once` pada `modules/chatbot/api.php`:** awalnya tertulis `/includes/auth.php`, seharusnya `/../../includes/auth.php`. Diperbaiki dan seluruh 5 tes Chatbot API lulus.
2. **Status code CSRF tidak valid:** Apache Windows mengonversi `419` (non-standar) menjadi `500`. Diubah ke `403 Forbidden` (standar RFC) di `includes/auth.php` dan `modules/chatbot/api.php`.
3. **Ambang skor pencocokan Chatbot Lokal:** diperketat menggunakan pencocokan batas kata (`\b...\b`) dan skor minimum `>= 4` agar pertanyaan di luar domain tidak mudah menghasilkan *false positive* dan jatuh ke mode `fallback` yang tepat.

---

## 4. Bukti Screenshot Visual (Chrome Headless)

Screenshot tersimpan di folder `docs/screenshots/`:
- `01-beranda-desktop.png` — Beranda & Katalog UMKM (Desktop `1280×1450`)
- `02-beranda-mobile.png` — Beranda & Katalog UMKM (Mobile `500×900`, bebas overflow)
- `03-detail-desktop.png` — Halaman Detail Produk & Pesan WA (Desktop `1280×960`)
- `04-chatbot-desktop.png` — Chatbot Knowledge Base (Desktop `1280×900`)
- `05-login-desktop.png` — Portal Login Admin (Desktop `1280×820`)
- `06-chatbot-mobile.png` — Chatbot Knowledge Base (Mobile `500×900`, bebas overflow)
