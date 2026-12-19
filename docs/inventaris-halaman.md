# Inventaris Halaman Desain Google Stitch — JajanKu Bausasran

Seluruh desain berada di dalam `UI Design Brief_JajanKu Bausasran.zip` (read-only) dan terdiri atas **6 layar unik** yang masing-masing memiliki varian **Desktop** dan **Mobile** (total 12 file HTML).

---

## 1. Ringkasan Design System dari Stitch

| Token | Nilai Light Mode | Nilai Dark Mode |
|---|---|---|
| `primary` | `#973311` (Terracotta Hangat) | `#FFB59F` |
| `primary-container` | `#B84A27` | `#B84A27` |
| `secondary` (WA CTA / Aktif) | `#1B6B45` (Hijau Hutan) | `#8AD7A8` |
| `secondary-container` | `#A3F0C0` | `#015C38` |
| `tertiary` | `#005C7A` | `#7DD1FA` |
| `error` | `#BA1A1A` | `#FFB4AB` |
| `error-container` | `#FFDAD6` | `#93000A` |
| `background / surface` | `#FFF8F6` (Krem Hangat) | `#1B110E` (Coklat Gelap) |
| `surface-container-lowest` | `#FFFFFF` | `#160C09` |
| `surface-container-low` | `#FFF1ED` | `#241916` |
| `surface-container` | `#FFE9E4` | `#281D1A` |
| `surface-container-high` | `#F9E4DE` | `#332724` |
| `surface-variant` | `#FCDCD3` | `#57423C` |
| `on-surface` | `#241916` | `#F4DED8` |
| `on-surface-variant` | `#57423C` | `#DEC0B8` |
| `outline` | `#8B716A` | `#A68B83` |
| `outline-variant` | `#DEC0B8` | `#57423C` |
| Tipografi Display/Headline | `Lora` (Bold 700, fallback Georgia/serif) | — |
| Tipografi Body/Title/Label | `Plus Jakarta Sans` (400/600/700, fallback system-ui) | — |
| Border Radius | `sm: 8px`, `md: 12px`, `lg: 16px`, `xl: 20px`, `full: 9999px` | — |
| Touch Target Minimum | `40px–48px` (ramah lansia & layar sentuh) | — |

---

## 2. Daftar Halaman & Pemetaan ke File PHP

| # | Layar di Desain Stitch | Varian | File PHP Tujuan | Fungsi Utama | Komponen UI | Data Dinamis (DB) |
|---|---|---|---|---|---|---|
| 1 | `beranda_katalog_umkm` | Desktop & Mobile | `index.php` | Beranda profil kelurahan + Katalog produk UMKM publik + Quick-view modal | Sticky Header (logo, nav, `A-`/`A`/`A+`, tema, hamburger mobile), Hero section + 3 kartu kategori cepat, Searchbar, Filter chip kategori & harga, Grid kartu produk (`4:3` img, badge kategori, harga tabular, nama UMKM, lokasi, CTA "Pesan lewat WA"), Pagination, Empty State + Reset Filter, Modal Detail Produk, Footer | `village_profile`, `products` JOIN `umkm_profiles` JOIN `users` (hanya `is_active = 1`), hitungan produk per kategori |
| 2 | `detail_produk_pesan_wa` | Desktop & Mobile | `product.php?id=...` | Halaman detail penuh satu produk & panel pemesanan langsung WhatsApp | Header kontekstual ("Kembali ke Katalog" + kontrol aksesibilitas), Breadcrumb, Foto besar `4:3`, Kartu Produsen (nama UMKM, status terdaftar, alamat lengkap, jam buka), Badge kategori & status stok, Judul, Harga, Deskripsi lengkap, Panel Pesan WA (pratinjau pesan otomatis `"Halo, saya mau pesan [Nama Produk]"` + tombol hijau besar), Grid 3 produk terkait, Footer | `products` JOIN `umkm_profiles` JOIN `users` (cek `is_active = 1`), 3 produk terkait acak/sejenis |
| 3 | `chatbot_knowledge_base` | Desktop & Mobile | `chatbot.php` + `modules/chatbot/api.php` | Asisten Informasi UMKM berbasis Knowledge Base (dual-mode lokal & Gemini) | Shared Public Header, Bar judul & badge status mode (`Mode Knowledge Base` / `Mode AI Grounded`), Disclaimer resmi, Area percakapan (bubble user & bot + tag sumber KB + CTA WA/Detail), Alert Privacy Guard (deteksi NIK/OTP/PIN/password), Form input chat, Sidebar desktop / chips mobile "Pertanyaan Cepat" & Cakupan KB, Footer | `knowledge_entries` (`is_active = 1 AND verification_status = 'approved'`), `products` aktif, `chatbot_logs` |
| 4 | `login_admin` | Desktop & Mobile | `login.php` | Autentikasi Admin UMKM & Super Admin Kelurahan | Header minimalis ("Kembali ke Katalog Publik" + toggle tema), Auth Card terpusat, Alert error/akun dinonaktifkan, Form Email & Kata Sandi (dengan tombol show/hide password), CSRF token, Info akun demo ringkas untuk kemudahan uji (tanpa bypass auth!) | `users` (verifikasi `password_verify` & `is_active`) |
| 5 | `dashboard_admin_umkm` | Desktop & Mobile | `modules/umkm/dashboard.php` + endpoint aksi (`product_save.php`, `product_delete.php`, `profile_save.php`, `kb_save.php`, `kb_delete.php`) | Dashboard mandiri Admin UMKM untuk profil toko, CRUD produk, & pengajuan KB | Admin Topbar (nama UMKM, link Katalog Publik, tema, Keluar), Toast notifikasi, Kartu Ringkasan Profil Usaha + modal edit profil, Toolbar cari/filter kategori/pagination + tombol "Tambah Produk", Tabel responsif (desktop) / kartu bertumpuk (mobile) daftar produk sendiri, Modal Form Tambah/Edit Produk (dengan upload foto JPG/PNG/WebP maks 2 MB + status ketersediaan), Seksi "Knowledge Base Usaha Saya" + modal ajukan/edit/hapus info KB | `umkm_profiles` milik user login, `products` milik `umkm_id` tersebut, `knowledge_entries` milik `umkm_id` tersebut |
| 6 | `dashboard_super_admin` | Desktop & Mobile | `modules/admin/dashboard.php` + endpoint aksi (`umkm_save.php`, `umkm_toggle.php`, `umkm_reset_pw.php`, `kb_save.php`, `kb_toggle.php`, `kb_verify.php`, `kb_delete.php`, `village_save.php`) | Dashboard pengawasan Kelurahan: kelola akun UMKM, verifikasi & CRUD Knowledge Base, profil kelurahan | Admin Topbar, 3 Stat Cards (`Total UMKM`, `Akun Aktif`, `Total Produk Publik`), Tabel/kartu daftar Akun Admin UMKM (pencarian, filter status, pagination, toggle Aktif/Nonaktif, reset password, tombol Buat Akun UMKM + modal), Tabel/kartu Knowledge Base Chatbot (filter status/kategori, pencarian, pagination, verifikasi pengajuan `pending`, toggle aktif, edit, hapus, modal Tambah/Edit KB), Form/Tab Edit Profil Kelurahan | `users`, `umkm_profiles`, `products` (agregat count), `knowledge_entries`, `village_profile`, `chatbot_logs` |

---

## 3. Aset Gambar dari Ekspor Stitch

Total 5 gambar unik (beresolusi tinggi PNG) telah diidentifikasi dari zip desain Stitch dan akan disalin ke `assets/img/products/` sebagai gambar produk lokal:

| Hash MD5 | Sumber di Zip | Penamaan Lokal di `assets/img/products/` | Kegunaan |
|---|---|---|---|
| `4A8FEBFD` | `detail_produk_pesan_wa_desktop/images/image_3.png` | `wedang-uwuh.png` | Kategori Minuman (Wedang Uwuh, Jamu, Kopi/Teh) |
| `1B3B47BD` | `dashboard_admin_umkm_mobile/images/image_2.png` | `es-dawet.png` | Kategori Minuman Dingin (Es Dawet, Es Teh Tarik) |
| `89B1F29D` | `detail_produk_pesan_wa_desktop/images/image_1.png` | `nasi-gudeg.png` | Kategori Makanan (Nasi Gudeg, Bakmi, Nasi Bakar) |
| `AD1E59FE` | `detail_produk_pesan_wa_desktop/images/image_2.png` | `nasi-pecel.png` | Kategori Makanan (Sega Pecel, Soto Ayam) |
| `FEAB2A66` | `detail_produk_pesan_wa_desktop/images/image_4.png` | `klepon-pandan.png` | Kategori Jajanan (Klepon, Nagasari, Arem-arem, Lumpia, Risoles) |

> Seluruh file gambar asli akan disalin dalam versi terkompresi/ringan (atau langsung jika ukuran aman) dan ditambah `assets/img/placeholder.svg` sebagai fallback aman jika ada file yang gagal dimuat.
