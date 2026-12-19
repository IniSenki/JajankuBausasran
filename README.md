# JajanKu Bausasran — Web Katalog & Pemesanan UMKM Kelurahan Bausasran

Platform katalog dan pemesanan UMKM resmi Kelurahan Bausasran, Kecamatan Danurejan, Kota Yogyakarta. Dirancang ramah lintas usia (termasuk lansia) dengan dukungan **Dark/Light Mode**, **Ukuran Teks (`A-`, `A`, `A+`)**, pemesanan langsung via **WhatsApp**, **Dashboard Admin UMKM**, **Dashboard Super Admin Kelurahan**, dan **Chatbot berbasis Knowledge Base**.

---

## Fitur Utama

1. **Portal Publik (Pembeli / Warga / Wisatawan / Lansia)**
   - Profil singkat Kelurahan Bausasran dan akses cepat 3 kategori (**Minuman**, **Makanan**, **Jajanan**).
   - Katalog dinamis berisi **15 produk aktif** dari **15 UMKM** (minimal 5 produk per kategori).
   - Pencarian kata kunci (nama produk, deskripsi, nama UMKM), filter kategori, filter rentang harga preset (`< Rp15.000`, `Rp15.000 – Rp30.000`, `> Rp30.000`), dan pagination.
   - Modal pratinjau cepat produk **dan** halaman Detail Produk penuh (`product.php?id=...`).
   - Tombol **"Pesan lewat WA"** tanpa keranjang belanja, dengan teks otomatis exact: `Halo, saya mau pesan [Nama Produk]`.
   - Kontrol aksesibilitas global: **Dark/Light Mode** & **Ukuran Teks (`A-`, `A`, `A+`)** tersimpan di `localStorage`.
   - Responsif di HP, Tablet/iPad, dan Desktop (portrait & landscape).
2. **Chatbot Knowledge Base (Dual-Mode)**
   - Menjawab berdasarkan entri `knowledge_entries` aktif & terverifikasi di MySQL.
   - **Mode Fallback Lokal (default):** aktif tanpa API key eksternal.
   - **Mode AI Grounded (Gemini API):** aktif otomatis di backend saat `gemini_api_key` diisi di `config/env.php`.
   - **Guard Privasi:** memblokir NIK 16 digit, OTP, PIN, kata sandi, rekening, dan alamat pribadi lengkap.
3. **Dashboard Admin UMKM (`umkm_admin`)**
   - Kelola profil usaha (nama UMKM, pengelola, nomor WA `628...`, alamat, RW, jam layanan).
   - CRUD produk milik sendiri lengkap dengan upload foto (`JPG`/`PNG`/`WebP`, maks. 2 MB), toggle ketersediaan stok, pencarian, filter kategori, dan pagination.
   - Pantau jumlah klik tombol **Pesan lewat WA**.
   - Ajukan/ubah/hapus informasi Knowledge Base usaha sendiri (berstatus *Menunggu Verifikasi* Super Admin).
4. **Dashboard Super Admin Kelurahan (`super_admin`)**
   - Statistik real-time: Total UMKM, Akun Aktif, Total Produk Publik.
   - Buat akun Admin UMKM baru, cari/filter/pagination, reset kata sandi, dan aktifkan/nonaktifkan akses akun.
   - Menonaktifkan akun UMKM otomatis menyembunyikan seluruh produknya dari katalog publik dan memblokir login.
   - CRUD lengkap & verifikasi (*Setujui* / *Tolak*) entri Knowledge Base Chatbot.
   - Kelola profil singkat Kelurahan Bausasran & pantau riwayat pertanyaan Chatbot.

---

## Cara Instalasi di XAMPP (Langkah 1-2-3)

1. **Letakkan proyek di `htdocs`**
   Pastikan folder proyek berada di:
   ```text
   <lokasi-xampp>\htdocs\JajanKuBausasran\
   ```
   Lalu nyalakan **Apache** dan **MySQL** dari **XAMPP Control Panel**.

2. **Impor Database**
   - Buka `http://localhost/phpmyadmin/` (atau gunakan MySQL CLI).
   - Impor file `database/schema.sql` terlebih dahulu (akan otomatis membuat database `jajanku_bausasran` dengan charset `utf8mb4`).
   - Setelah itu impor file `database/seed.sql` untuk mengisi data awal (profil kelurahan, 15 UMKM & 15 produk aktif, 1 akun demo nonaktif, 26 entri KB, dan log contoh).

   Atau melalui terminal PowerShell:
   ```powershell
   & "C:\xampp\mysql\bin\mysql.exe" -u root < database/schema.sql
   & "C:\xampp\mysql\bin\mysql.exe" -u root < database/seed.sql
   ```

3. **Sesuaikan Konfigurasi (Opsional) & Jalankan**
   - Konfigurasi default XAMPP sudah tersedia di `config/env.php` (`host: 127.0.0.1`, `user: root`, `pass: ""`, `name: jajanku_bausasran`).
   - Jika ingin mengaktifkan **Mode AI Grounded (Gemini)** pada Chatbot, isi nilai `'gemini_api_key'` di `config/env.php`.
   - Buka browser ke: **`http://localhost/JajanKuBausasran/`**

---

## Akun Demo per Peran

| Peran | Email | Kata Sandi | Status | Keterangan |
|---|---|---|---|---|
| **Super Admin Kelurahan** | `admin@kelurahanbausasran.id` | `AdminBausasran2026!` | Aktif | Kelola akun UMKM, verifikasi KB, profil kelurahan |
| **Admin UMKM** (Minuman Segar Mas Dimas) | `dimas@umkmbausasran.id` | `UmkmBausasran2026!` | Aktif | Kelola produk, profil usaha, ajukan KB |
| **Admin UMKM** (Dapur Bu Ratna) | `buratna@umkmbausasran.id` | `UmkmBausasran2026!` | Aktif | Akun kedua untuk uji isolasi data antar-UMKM |
| **Admin UMKM** (Kue Basah Bu Endang) | `nonaktif@umkmbausasran.id` | `UmkmBausasran2026!` | **Nonaktif** | Uji blokir login & produk otomatis tersembunyi |

*(Seluruh akun `UMKM-01` s.d. `UMKM-15` memakai kata sandi demo yang sama: `UmkmBausasran2026!`.)*

---

## Keamanan & Arsitektur

- PHP 8+ native terstruktur dengan **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`).
- Password di-hash menggunakan **bcrypt** (`password_hash` / `password_verify`).
- Session aman (`HttpOnly`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id(true)` saat login).
- Proteksi **CSRF** pada seluruh form POST & endpoint JSON Chatbot.
- Output escaping (`htmlspecialchars`) untuk mencegah XSS.
- Pengecekan otorisasi peran, status `is_active`, dan kepemilikan `umkm_id` di setiap endpoint (`403 Forbidden` bila melanggar).
- Validasi upload foto berdasarkan ukuran (≤ 2 MB) dan MIME asli (`finfo`) dengan `.htaccess` pemblokir eksekusi skrip di `assets/uploads/`.
- Aset CSS, JS, ikon SVG, dan gambar produk disimpan 100% lokal (tidak bergantung CDN internet).

---

## Catatan & Keterbatasan

- Nomor WhatsApp pada data contoh adalah nomor dummy dari Knowledge Base (`6281200001001` dst.).
- Fitur peta interaktif Google Maps (*embed*) dialokasikan untuk versi berikutnya (*v2*) sesuai PRD.
- Mode AI Grounded memerlukan API key Gemini yang valid di `config/env.php` serta koneksi internet dari server PHP; tanpa itu, sistem berjalan aman dalam **Mode Knowledge Base Lokal**.
- Tidak mencakup keranjang belanja multi-produk atau payment gateway (sesuai ruang lingkup PRD).

---

## Dokumentasi Proyek

- `docs/ringkasan-kb.md` — Ringkasan Knowledge Base & aturan bisnis
- `docs/inventaris-halaman.md` — Inventarisasi desain Stitch & aset
- `docs/rencana.md` — Arsitektur, ERD teks, routing, dan keamanan
- `docs/pertanyaan-terbuka.md` — Rekonsiliasi perbedaan & asumsi
- `docs/laporan-pengujian.md` — Bukti verifikasi & hasil pengujian
