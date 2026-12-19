# Ringkasan Knowledge Base & PRD — JajanKu Bausasran

Dokumen ini merupakan ringkasan terstruktur dari `knowledge_base_jajanku_bausasran.md` dan `prd_web_umkm_kelurahan_bausasran.md` sebagai acuan tunggal logika bisnis sistem **JajanKu Bausasran**.

---

## 1. Gambaran Umum Sistem

- **Nama sistem:** JajanKu Bausasran (Web UMKM Kelurahan Bausasran)
- **Lokasi layanan:** Kelurahan Bausasran, Kecamatan Danurejan, Kota Yogyakarta (Jl. Bausasran No. 32)
- **Tujuan utama:**
  1. Memudahkan pembeli (warga lokal, wisatawan, lansia/pendamping) melihat katalog produk UMKM (Minuman, Makanan, Jajanan), menyesuaikan tampilan (Dark/Light Mode & skala teks), dan memesan langsung lewat WhatsApp tanpa keranjang belanja.
  2. Memudahkan pelaku UMKM mengelola profil usaha, produk, dan pengajuan informasi KB usaha secara mandiri.
  3. Memudahkan pihak Kelurahan (Super Admin) memantau dan mengendalikan akses akun UMKM serta mengelola Knowledge Base resmi untuk Chatbot.

---

## 2. Entitas Data & Struktur

| Entitas | Tabel DB | Atribut Kunci | Relasi |
|---|---|---|---|
| Pengguna / Akun | `users` | `id`, `name`, `email` (unique), `password_hash`, `role` (`super_admin`, `umkm_admin`), `is_active`, `created_at` | 1:1 ke `umkm_profiles` (untuk role `umkm_admin`) |
| Profil UMKM | `umkm_profiles` | `id`, `user_id` (FK, unique), `umkm_code` (`UMKM-01`..), `umkm_name`, `whatsapp_number` (`628...`), `producer_location`, `rw_area`, `operating_hours`, `created_at` | Milik 1 `users`, 1:N ke `products` & `knowledge_entries` |
| Produk UMKM | `products` | `id`, `umkm_id` (FK), `name`, `category` (`minuman`, `makanan`, `jajanan`), `price` (INT ≥ 500), `photo_url`, `description`, `location_override`, `is_available`, `wa_clicks`, `created_at`, `updated_at` | Milik 1 `umkm_profiles` |
| Knowledge Base | `knowledge_entries` | `id`, `code` (`KB-01`, `KB-PRD-01`, dst.), `owner_role` (`super_admin`, `umkm_admin`), `umkm_id` (FK nullable), `title`, `category`, `keywords`, `content`, `verification_status` (`approved`, `pending`, `rejected`), `is_active`, `created_at`, `updated_at` | Opsional milik `umkm_profiles` |
| Profil Kelurahan | `village_profile` | `id`, `title`, `subtitle`, `content`, `address`, `updated_at` | Tunggal (CMS ringan profil beranda) |
| Log Chatbot (opsional) | `chatbot_logs` | `id`, `user_question`, `matched_kb_code`, `mode` (`local_kb`, `gemini_grounded`, `fallback`, `privacy_blocked`), `created_at` | Independen (audit kualitas KB) |

---

## 3. Aturan Bisnis

1. **Kategori & Jumlah Produk Awal:**
   - 3 kategori wajib: `minuman` (Minuman), `makanan` (Makanan), `jajanan` (Jajanan).
   - Minimal 5 produk per kategori pada data awal (total **15 produk aktif** dari **15 UMKM** sesuai KB).
2. **Pemesanan via WhatsApp (Tanpa Cart / Checkout Online):**
   - Tidak ada keranjang belanja multi-produk atau payment gateway.
   - Setiap kartu dan halaman detail produk menyediakan tombol **"Pesan lewat WA"** yang membuka:
     `https://wa.me/{whatsapp_number}?text={rawurlencode("Halo, saya mau pesan " . $product_name)}`
   - Format pesan otomatis **wajib tepat**: `Halo, saya mau pesan [Nama Produk]`.
   - Jika nomor WA tidak valid/kosong, tampilkan pesan ramah bahwa kontak penjual sedang diperbarui dan jangan arahkan ke tautan rusak.
3. **Pencarian & Filter Harga:**
   - Pencarian mencocokkan kata kunci pada nama produk, deskripsi, atau nama UMKM.
   - Filter kategori: `semua`, `minuman`, `makanan`, `jajanan`.
   - Filter rentang harga preset:
     - Semua harga
     - Di bawah Rp15.000 (`price < 15000`)
     - Rp15.000 – Rp30.000 (`15000 <= price <= 30000`)
     - Di atas Rp30.000 (`price > 30000`)
   - Jika hasil kosong, tampilkan empty state ramah dengan tombol **"Reset Filter"**.
4. **Aksesibilitas & Responsivitas:**
   - Toggle **Dark/Light Mode** tersimpan di `localStorage` (`bausasran_theme`).
   - Kontrol **Ukuran Teks** 3 level: `A-` (100% / Normal), `A` (120% / Besar), `A+` (140% / Sangat Besar), tersimpan di `localStorage` (`bausasran_scale`).
   - Responsif di HP (`< 768px`), Tablet (`768px–1024px`), dan Desktop (`> 1024px`), portrait maupun landscape, tanpa horizontal scroll.
5. **Pengendalian Akses Akun UMKM oleh Super Admin:**
   - Super Admin dapat membuat akun `umkm_admin` baru, memantau daftar UMKM & jumlah produknya, serta mengaktifkan/menonaktifkan akun.
   - Akun `umkm_admin` yang dinonaktifkan (`is_active = 0`):
     - **Ditolak saat login** dengan pesan jelas agar menghubungi pengelola Kelurahan Bausasran.
     - **Semua produknya otomatis disembunyikan** dari katalog publik, detail produk, dan hasil pencarian chatbot.
     - Jika sedang login ketika akunnya dinonaktifkan, request berikutnya otomatis memutus sesi dan mengarahkan ke halaman login.
6. **Upload Foto Produk:**
   - Format yang didukung: `JPG`, `PNG`, `WebP`.
   - Batas ukuran maksimum: **2 MB**.
   - Disimpan ke `assets/uploads/products/` dengan nama acak aman (UUID/random hex), validasi MIME asli (`finfo`), dan placeholder bila gagal/belum ada foto.
7. **Chatbot & Knowledge Base (Dual-Mode):**
   - Sumber jawaban **hanya** entri `knowledge_entries` yang `is_active = 1` dan `verification_status = 'approved'` (serta data produk aktif dari UMKM aktif).
   - **Mode Fallback Lokal (default):** pencocokan kata kunci berbobot tanpa API key.
   - **Mode AI Grounded (Gemini API):** aktif di backend hanya jika `GEMINI_API_KEY` diisi di `config/env.php`; jika gagal/kosong, otomatis fallback ke mode lokal.
   - **Guard Privasi:** deteksi NIK (16 digit angka) atau kata sensitif (`otp`, `pin`, `password`, `sandi`, `nik`, `alamat rumah pribadi`), blokir pengiriman ke AI/log, dan tampilkan peringatan privasi.
   - **Pengajuan KB oleh Admin UMKM:** masuk dengan status `pending` (`is_active = 0`) dan memerlukan persetujuan Super Admin sebelum aktif di Chatbot publik.

---

## 4. Validasi Input Wajib

| Field | Aturan Validasi Server |
|---|---|
| `email` | Wajib, format email valid, unik pada `users` |
| `password` | Wajib saat create/login, minimal 6 karakter saat create/reset |
| `whatsapp_number` | Wajib, hanya digit, harus diawali `628` dengan panjang 10–15 digit |
| `name` (produk) | Wajib, 3–120 karakter |
| `category` (produk) | Harus salah satu dari: `minuman`, `makanan`, `jajanan` |
| `price` | Wajib, bilangan bulat ≥ 500 dan ≤ 50.000.000 |
| `description` | Wajib, minimal 10 karakter |
| `photo` | Opsional (update) / opsional dengan fallback placeholder (create), MIME `image/jpeg`, `image/png`, `image/webp`, maks 2 MB |
| `kb.category` | Harus salah satu dari 7 kategori resmi KB: `profil_kelurahan`, `katalog_produk`, `pemesanan`, `aksesibilitas`, `admin_umkm`, `super_admin`, `chatbot_kebijakan` |
| `kb.title`, `keywords`, `content` | Wajib diisi, dibersihkan dari whitespace berlebih |

---

## 5. Hak Akses per Peran

| Fitur / Aksi | Publik (Pembeli / Lansia) | Admin UMKM (`umkm_admin`) | Super Admin (`super_admin`) |
|---|:---:|:---:|:---:|
| Lihat Beranda, Profil Kelurahan, Katalog | ✅ | ✅ | ✅ |
| Cari, Filter Kategori/Harga, Pagination | ✅ | ✅ | ✅ |
| Lihat Detail Produk & Pesan lewat WA | ✅ | ✅ | ✅ |
| Dark/Light Mode & Ukuran Teks (`A-`, `A`, `A+`) | ✅ | ✅ | ✅ |
| Gunakan Chatbot Knowledge Base | ✅ | ✅ | ✅ |
| Login / Logout Portal Admin | — | ✅ | ✅ |
| Ubah Profil Usaha Sendiri (WA, Alamat, Jam) | — | ✅ | — (atau kelola via akun UMKM) |
| CRUD Produk Milik Sendiri | — | ✅ | — |
| Akses / Edit / Hapus Produk UMKM Lain | ❌ (403) | ❌ (403) | ✅ (Pantau semua) |
| Ajukan Info KB Usaha Sendiri (`pending`) | — | ✅ | — |
| Edit / Hapus Pengajuan KB Milik Sendiri | — | ✅ | — |
| Buat & Kelola Akun Admin UMKM | ❌ (403) | ❌ (403) | ✅ |
| Aktifkan / Nonaktifkan Akun UMKM | ❌ (403) | ❌ (403) | ✅ |
| Reset Kata Sandi Akun UMKM | ❌ (403) | ❌ (403) | ✅ |
| CRUD & Verifikasi Knowledge Base Resmi | ❌ (403) | ❌ (403) | ✅ |
| Edit Profil Singkat Kelurahan | ❌ (403) | ❌ (403) | ✅ |
| Lihat Statistik Ringkas & Log Chatbot | ❌ (403) | ❌ (403) | ✅ |

---

## 6. Istilah Penting

- **UMKM:** Usaha Mikro, Kecil, dan Menengah di wilayah Kelurahan Bausasran.
- **Auto-Chat WA:** Tautan `wa.me` yang otomatis mengisi teks `"Halo, saya mau pesan [Nama Produk]"`.
- **Fallback Lokal:** Mekanisme jawaban Chatbot berbasis pencocokan kata kunci dari tabel `knowledge_entries` di MySQL tanpa memanggil API eksternal.
- **AI Grounded:** Jawaban Chatbot menggunakan Gemini API dengan konteks yang dibatasi ketat pada entri KB aktif (tidak boleh mengarang fakta).
- **Knowledge Entry:** Satu topik pengetahuan terstruktur di database yang bisa dikelola Super Admin dan diajukan Admin UMKM.
