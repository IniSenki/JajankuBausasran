# Rencana Implementasi — JajanKu Bausasran

Dokumen ini memuat daftar fitur, skema database (ERD teks), struktur folder, routing, serta matriks hak akses sebelum proses penulisan kode.

---

## 1. Daftar Fitur yang Dibangun

1. **Portal Publik Ramah Lintas Usia (Lansia Friendly):**
   - Beranda profil Kelurahan Bausasran (dinamis dari `village_profile`) & 3 kartu akses cepat kategori.
   - Katalog produk UMKM aktif (15 produk awal dari 15 UMKM sesuai KB): pencarian live/server-side, filter kategori, filter rentang harga preset, pagination, empty state + Reset Filter.
   - Quick-view modal produk di Beranda **dan** halaman Detail Produk penuh (`product.php?id=...`).
   - Tombol **"Pesan lewat WA"** dengan pesan otomatis exact: `"Halo, saya mau pesan [Nama Produk]"` + pencatatan klik WA (`wa_clicks`, opsional via endpoint ringan).
   - Kontrol Aksesibilitas global: `A-` (100%), `A` (120%), `A+` (140%) & toggle Dark/Light Mode (tersimpan di `localStorage`).
   - Responsif penuh HP/Tablet/Desktop (portrait & landscape), hamburger drawer di mobile, tanpa horizontal scroll.
2. **Chatbot Berbasis Knowledge Base (Dual-Mode):**
   - Antarmuka chat responsif dengan sidebar pertanyaan cepat & cakupan KB.
   - Privacy Guard (deteksi NIK 16 digit, OTP, PIN, password, sandi, alamat rumah pribadi) di client & server.
   - Mode **Fallback Lokal (default)**: skor pencocokan kata kunci terhadap `knowledge_entries` aktif & `products` aktif.
   - Mode **AI Grounded (Gemini API)**: siap dipakai di backend PHP (`modules/chatbot/api.php`) apabila `GEMINI_API_KEY` diisi di `config/env.php`; otomatis fallback lokal jika belum aktif/gagal.
   - Mencatat interaksi aman ke `chatbot_logs` (tanpa menyimpan pesan yang terblokir privasi).
3. **Autentikasi & Otorisasi Aman:**
   - Login berbasis `password_hash` / `password_verify` (bcrypt).
   - Session aman (`httponly`, `samesite=Lax`), `session_regenerate_id(true)` saat login.
   - Token CSRF pada semua form POST & endpoint mutasi.
   - Cek hak akses dan status `is_active` terbaru dari database pada setiap request terproteksi.
   - Logout aman (`POST` dengan CSRF atau halaman konfirmasi/redirect).
4. **Dashboard Admin UMKM (`umkm_admin`):**
   - Lihat & ubah profil usaha sendiri (nama UMKM, nama pengelola, no. WA valid `628...`, alamat produsen, RW, jam operasional).
   - CRUD penuh produk milik sendiri + upload foto (`JPG/PNG/WebP`, maks 2 MB, cek MIME asli) + toggle ketersediaan stok.
   - Pencarian, filter kategori, dan pagination pada daftar produk.
   - Ajukan, ubah, dan hapus informasi Knowledge Base khusus usaha sendiri (masuk sebagai `pending` menunggu verifikasi Super Admin).
5. **Dashboard Super Admin Kelurahan (`super_admin`):**
   - 3 Kartu statistik real-time (Total UMKM, Akun Aktif, Total Produk Publik) + ringkasan KB pending.
   - Buat akun Admin UMKM baru (validasi email unik, WA `628...`, password awal).
   - Pencarian, filter status, & pagination daftar akun UMKM.
   - Toggle aktif/nonaktif akun UMKM (otomatis menyembunyikan/menampilkan produk di katalog publik & memblokir login).
   - Reset kata sandi akun UMKM.
   - CRUD lengkap & verifikasi (Setujui/Tolak/Toggle Aktif) entri Knowledge Base Chatbot (filter kategori/status, pencarian, pagination).
   - Kelola teks Profil Singkat Kelurahan.
   - Pantau riwayat/ringkasan pertanyaan Chatbot (`chatbot_logs`).

---

## 2. Skema Database (ERD Teks)

Database: `jajanku_bausasran` (`utf8mb4` / `utf8mb4_unicode_ci`)

```text
+-----------------------+         1 : 0..1         +-------------------------+
| users                 |--------------------------| umkm_profiles           |
+-----------------------+                          +-------------------------+
| PK id (INT AI)        |                          | PK id (INT AI)          |
|    name               |                          | FK user_id (UNIQUE)     |
| UQ email              |                          | UQ umkm_code            |
|    password_hash      |                          |    umkm_name            |
|    role ENUM          |                          |    whatsapp_number      |
|    is_active (TINYINT)|                          |    producer_location    |
|    created_at         |                          |    rw_area              |
|    updated_at         |                          |    operating_hours      |
+-----------------------+                          |    created_at           |
                                                   |    updated_at           |
                                                   +-------------------------+
                                                        | 1              | 1
                                                        |                |
                                                        | 0..N           | 0..N
                                                   +----+--------+  +----+--------------------+
                                                   | products    |  | knowledge_entries       |
                                                   +-------------+  +-------------------------+
                                                   | PK id       |  | PK id (INT AI)          |
                                                   | FK umkm_id  |  | UQ code                 |
                                                   |    name     |  |    owner_role ENUM      |
                                                   |    category |  | FK umkm_id (NULLABLE)   |
                                                   |    price    |  |    title                |
                                                   |    photo_url|  |    category ENUM        |
                                                   |    desc...  |  |    keywords             |
                                                   |    loc_ovr  |  |    content              |
                                                   |    is_avail |  |    verification_status  |
                                                   |    wa_clicks|  |    is_active            |
                                                   |    created  |  |    created_at           |
                                                   |    updated  |  |    updated_at           |
                                                   +-------------+  +-------------------------+

+-----------------------+         +-------------------------+
| village_profile       |         | chatbot_logs            |
+-----------------------+         +-------------------------+
| PK id (INT)           |         | PK id (INT AI)          |
|    title              |         |    question             |
|    subtitle           |         |    matched_kb_code      |
|    content            |         |    mode ENUM            |
|    address            |         |    created_at           |
|    updated_at         |         +-------------------------+
+-----------------------+
```

Index tambahan untuk performa pencarian & filter:
- `products(category, is_available, price)`
- `products(umkm_id)`
- `knowledge_entries(is_active, verification_status, category)`
- `users(role, is_active)`

---

## 3. Struktur Folder Proyek

```text
JajanKuBausasran/
├── assets/
│   ├── css/
│   │   └── app.css                  # Design system lengkap lokal (tanpa CDN)
│   ├── js/
│   │   └── app.js                   # Dark mode, skala teks, modal, drawer, utilitas
│   ├── img/
│   │   ├── products/                # 5 gambar produk hasil ekspor Stitch (lokal)
│   │   └── placeholder.svg          # Fallback SVG produk
│   └── uploads/
│       └── products/                # Hasil upload foto produk oleh Admin UMKM
├── config/
│   ├── env.php                      # Konfigurasi lokal (DB, base URL, GEMINI_API_KEY opsional)
│   ├── env.example.php              # Template konfigurasi
│   └── database.php                 # Koneksi PDO singleton
├── includes/
│   ├── auth.php                     # Session aman, CSRF, require_login, require_role
│   ├── helpers.php                  # Escape, format Rupiah, WA URL, pagination, upload, ikon SVG
│   ├── header.php                   # Header publik sticky + kontrol aksesibilitas
│   ├── admin_header.php             # Topbar dashboard Admin UMKM / Super Admin
│   ├── sidebar.php                  # Navigasi tab/sidebar dashboard
│   └── footer.php                   # Footer publik bersama
├── modules/
│   ├── chatbot/
│   │   └── api.php                  # Endpoint JSON Chatbot (KB lokal + Gemini + privacy guard)
│   ├── umkm/
│   │   ├── dashboard.php            # Dashboard Admin UMKM (profil, produk, KB usaha)
│   │   ├── product_save.php         # Tambah / ubah produk + upload foto
│   │   ├── product_delete.php       # Hapus produk milik sendiri
│   │   ├── product_toggle.php       # Toggle ketersediaan produk
│   │   ├── profile_save.php         # Ubah profil toko UMKM
│   │   ├── kb_save.php              # Ajukan / ubah entri KB usaha (pending)
│   │   └── kb_delete.php            # Hapus entri KB milik sendiri
│   └── admin/
│       ├── dashboard.php            # Dashboard Super Admin (stat, akun UMKM, KB, profil kelurahan, log)
│       ├── umkm_save.php            # Buat akun Admin UMKM baru + profil UMKM
│       ├── umkm_toggle.php          # Aktifkan / nonaktifkan akun UMKM
│       ├── umkm_reset_pw.php        # Reset password akun UMKM
│       ├── kb_save.php              # Tambah / ubah entri KB resmi
│       ├── kb_toggle.php            # Toggle aktif/nonaktif entri KB
│       ├── kb_verify.php            # Setujui / tolak pengajuan KB UMKM
│       ├── kb_delete.php            # Hapus entri KB
│       └── village_save.php         # Ubah profil singkat kelurahan
├── database/
│   ├── schema.sql                   # CREATE DATABASE + tabel + FK + index (utf8mb4)
│   └── seed.sql                     # 1 Super Admin + 15 UMKM & produk + 25 entri KB + profil kelurahan
├── docs/
│   ├── ringkasan-kb.md
│   ├── inventaris-halaman.md
│   ├── rencana.md
│   ├── pertanyaan-terbuka.md
│   └── laporan-pengujian.md
├── index.php                        # Beranda & Katalog Publik
├── product.php                      # Halaman Detail Produk & Pesan WA
├── wa_track.php                     # Redirect aman + increment wa_clicks
├── chatbot.php                      # Halaman Chatbot Knowledge Base
├── login.php                        # Halaman Login Admin
├── logout.php                       # Logout aman (POST CSRF)
└── README.md                        # Panduan instalasi XAMPP, akun demo, fitur
```

> Folder/file sumber asli (`knowledge_base_jajanku_bausasran.md`, `prd_web_umkm_kelurahan_bausasran.md`, `UI Design Brief_JajanKu Bausasran.zip`) **tidak disentuh/diubah**.

---

## 4. Routing & Endpoint

| URL | Method | Akses | Keterangan |
|---|---|---|---|
| `/JajanKuBausasran/index.php` | GET | Publik | Beranda + Katalog (query: `q`, `cat`, `price`, `page`) |
| `/JajanKuBausasran/product.php?id={id}` | GET | Publik | Detail produk aktif dari UMKM aktif |
| `/JajanKuBausasran/wa_track.php?id={id}` | GET | Publik | Tambah counter klik WA lalu redirect ke `https://wa.me/...` |
| `/JajanKuBausasran/chatbot.php` | GET | Publik | UI Chatbot Knowledge Base |
| `/JajanKuBausasran/modules/chatbot/api.php` | POST | Publik | API JSON Chatbot (validasi CSRF + privacy guard) |
| `/JajanKuBausasran/login.php` | GET/POST | Publik | Form login & proses autentikasi |
| `/JajanKuBausasran/logout.php` | POST | Login | Hapus session & redirect ke login |
| `/JajanKuBausasran/modules/umkm/dashboard.php` | GET | `umkm_admin` | Dashboard mandiri UMKM (tab: `produk`, `profil`, `kb`) |
| `/JajanKuBausasran/modules/umkm/product_save.php` | POST | `umkm_admin` | Create / Update produk milik sendiri |
| `/JajanKuBausasran/modules/umkm/product_delete.php` | POST | `umkm_admin` | Delete produk milik sendiri |
| `/JajanKuBausasran/modules/umkm/product_toggle.php` | POST | `umkm_admin` | Toggle stok tersedia/habis |
| `/JajanKuBausasran/modules/umkm/profile_save.php` | POST | `umkm_admin` | Update profil usaha sendiri |
| `/JajanKuBausasran/modules/umkm/kb_save.php` | POST | `umkm_admin` | Create / Update pengajuan KB usaha |
| `/JajanKuBausasran/modules/umkm/kb_delete.php` | POST | `umkm_admin` | Delete KB usaha sendiri |
| `/JajanKuBausasran/modules/admin/dashboard.php` | GET | `super_admin` | Dashboard Kelurahan (tab: `umkm`, `kb`, `kelurahan`, `log`) |
| `/JajanKuBausasran/modules/admin/umkm_save.php` | POST | `super_admin` | Buat akun UMKM baru |
| `/JajanKuBausasran/modules/admin/umkm_toggle.php` | POST | `super_admin` | Aktif/nonaktif akun UMKM |
| `/JajanKuBausasran/modules/admin/umkm_reset_pw.php` | POST | `super_admin` | Reset password akun UMKM |
| `/JajanKuBausasran/modules/admin/kb_save.php` | POST | `super_admin` | Create / Update KB resmi |
| `/JajanKuBausasran/modules/admin/kb_toggle.php` | POST | `super_admin` | Aktif/nonaktif KB |
| `/JajanKuBausasran/modules/admin/kb_verify.php` | POST | `super_admin` | Setujui / tolak pengajuan KB UMKM |
| `/JajanKuBausasran/modules/admin/kb_delete.php` | POST | `super_admin` | Hapus entri KB |
| `/JajanKuBausasran/modules/admin/village_save.php` | POST | `super_admin` | Simpan profil singkat kelurahan |

---

## 5. Matriks Keamanan Minimum

- **Prepared Statements (PDO)** di 100% query database (`ATTR_EMULATE_PREPARES => false`).
- **Output Escaping** dengan helper `e($value)` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- **CSRF Protection** dengan token acak per sesi `hash_equals` di semua form & AJAX POST.
- **Session Hardening:** `httponly`, `samesite=Lax`, `use_strict_mode=1`, `session_regenerate_id(true)` saat login.
- **Authorization Enforcement:** setiap endpoint mengecek `role`, `is_active`, dan kepemilikan `umkm_id` (error `403 Forbidden` jika mencoba akses data milik orang lain/role lain).
- **Upload Safety:** validasi ukuran ≤ 2 MB, ekstensi & MIME asli (`finfo`), nama file acak, larang eksekusi PHP via `.htaccess` di `assets/uploads/`.
- **Error Handling:** pesan ramah Bahasa Indonesia untuk pengguna, detail teknis tidak dibocorkan di UI publik.
