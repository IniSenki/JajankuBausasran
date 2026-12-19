# Product Requirements Document (PRD): Web UMKM Kelurahan Bausasran

## 1. Problem Statement

* **Siapa yang dirugikan:** Pelaku UMKM di Kelurahan Bausasran (khususnya sektor minuman, makanan, dan jajanan), warga lokal, wisatawan/pengunjung dari luar area, serta kalangan lanjut usia (lansia) yang ingin mengakses produk lokal.

* **Mengapa:** Informasi produk UMKM lokal saat ini tersebar atau sulit ditemukan dalam satu wadah resmi, menyulitkan pembeli—baik warga maupun wisatawan—untuk melihat katalog lengkap, harga, dan lokasi produsen secara cepat. Selain itu, antarmuka digital yang terlalu kompleks atau tidak responsif di berbagai perangkat sering kali menyulitkan pengguna lintas usia (terutama lansia), sementara pelaku UMKM membutuhkan sistem manajemen katalog mandiri yang tetap terpantau oleh pihak kelurahan tanpa harus membangun sistem transaksi pembayaran (*checkout*) yang rumit.

## 2. Target User & 2 Persona

### Target User Utama

* **Pembeli (Warga Lokal & Wisatawan):** Seluruh kalangan usia yang ingin mencari, membandingkan, dan memesan produk UMKM (minuman, makanan, jajanan) dari Kelurahan Bausasran langsung melalui WhatsApp dari berbagai perangkat (handphone, tablet/iPad, atau desktop).

* **Admin UMKM:** Pelaku usaha terdaftar yang mengelola nama produk, foto, deskripsi, harga, dan lokasi produsen mereka secara mandiri.

* **Super Admin Kelurahan:** Pengelola resmi Kelurahan Bausasran yang membuat/mengelola akun Admin UMKM, memantau aktivitas, dan menjaga kualitas data di platform.

### Persona 1 — Ibu Ratna (58 tahun, Warga Lokal / Pembeli)

* **Latar belakang:** Warga Kelurahan Bausasran yang sering membeli jajanan dan minuman tradisional untuk acara keluarga atau arisan, biasanya mengakses web lewat handphone atau tablet dalam orientasi *portrait* maupun *landscape*.

* **Kebutuhan:** Ingin melihat daftar jajanan dan makanan lokal dengan tulisan yang besar/jelas, tampilan sederhana yang pas di layar perangkatnya, dan langsung terhubung ke WhatsApp penjual tanpa harus mengisi formulir keranjang belanja yang panjang.

* **Frustrasi:** Teks pada website yang terlalu kecil, kontras warna yang menyilaukan mata, tampilan web yang terpotong saat layar diputar, dan navigasi menu yang membingungkan.

### Persona 2 — Mas Dimas (29 tahun, Pemilik UMKM Minuman & Admin UMKM)

* **Latar belakang:** Pelaku UMKM minuman di Bausasran yang memasarkan produk ke warga sekitar dan wisatawan.

* **Kebutuhan:** Ingin halaman khusus yang mudah digunakan dari ponsel maupun desktop untuk memperbarui foto produk, harga, deskripsi, serta lokasi usahanya kapan saja, sehingga pembeli yang masuk ke WhatsApp sudah tahu produk yang ingin dipesan.

* **Frustrasi:** Pembeli sering bertanya berulang kali soal harga dan lokasi, atau foto produk yang tersebar di media sosial tidak terorganisasi rapi.

## 3. Goals & Non-Goals

### Goals

* Menyediakan web katalog terpadu berisi profil singkat Kelurahan Bausasran dan minimal **15 produk UMKM** (minimal 5 produk per kategori: *Minuman, Makanan, Jajanan*).

* Mempermudah proses pemesanan melalui tombol **"Pesan lewat WA"** dengan format pesan otomatis (*auto-chat*): `"Halo, saya mau pesan [Nama Produk]"`.

* Menyediakan **Dashboard Multi-Admin** (per UMKM) dan **Super Admin** (kelurahan) yang terhubung ke database nyata dan di-hosting melalui **GitHub & Railway**.

* Menghadirkan antarmuka yang **responsif penuh** (menyesuaikan ukuran layar serta orientasi *portrait/landscape* di handphone, tablet/iPad, dan desktop) serta inklusif untuk seluruh kalangan usia dengan dukungan **Dark/Light Mode**, **Perbesar/Perkecil Teks**, **Pencarian**, dan **Filter Harga**.

* Mencapai status selesai dengan **lolos uji *usability*** kepada representasi pengguna.

### Non-Goals

* Tidak membangun sistem pembayaran online (*payment gateway*), keranjang belanja (*cart*) multi-produk, atau manajemen logistik/kurir pengiriman.

* Tidak menyematkan peta interaktif Google Maps pada tahap MVP (dialokasikan ke *v2*).

* Tidak menggantikan komunikasi negosiasi jumlah/pengambilan barang di WhatsApp antara pembeli dan penjual.

## 4. User Stories

* **Sebagai pembeli (warga lokal/wisatawan)**, saya ingin membaca profil singkat Kelurahan Bausasran dan menjelajahi produk berdasarkan kategori *Minuman, Makanan, dan Jajanan*, supaya saya mengenal potensi UMKM lokal dengan mudah.

* **Sebagai pembeli**, saya ingin mencari produk berdasarkan nama dan memfilter rentang harga, supaya saya cepat menemukan produk yang sesuai dengan kebutuhan dan anggaran saya.

* **Sebagai pembeli lintas usia (termasuk lansia)**, saya ingin mengatur mode *Dark/Light* serta memperbesar/memperkecil ukuran teks, supaya saya nyaman membaca informasi produk tanpa mata cepat lelah.

* **Sebagai pembeli di berbagai perangkat**, saya ingin tampilan website otomatis menyesuaikan ukuran layar dan orientasi perangkat (handphone, tablet/iPad, desktop; *portrait* maupun *landscape*), supaya saya tidak perlu *zoom-in/out* atau menggeser layar ke samping.

* **Sebagai pembeli**, saya ingin menekan tombol **"Pesan lewat WA"** pada halaman/kartu produk, supaya saya langsung diarahkan ke WhatsApp produsen dengan teks otomatis `"Halo, saya mau pesan [Nama Produk]"`.

* **Sebagai Admin UMKM**, saya ingin masuk ke dashboard akun saya sendiri dari handphone maupun desktop untuk menambah dan mengedit nama produk, foto, deskripsi, harga, dan lokasi produsen, supaya katalog toko saya selalu akurat dan terbaru.

* **Sebagai Super Admin Kelurahan**, saya ingin memantau serta mengendalikan akses akun setiap Admin UMKM (tambah, nonaktifkan, atau reset akses), supaya seluruh data yang tampil di web resmi kelurahan tetap terkontrol dan aman.

## 5. Daftar Fitur (MVP / v2 / Nanti)

### MVP (Must-Have)

* Halaman **Profil Singkat Kelurahan Bausasran**.

* Halaman **Katalog Produk UMKM** dengan 3 kategori (*Minuman, Makanan, Jajanan*), masing-masing berisi minimal 5 produk (total minimal 15 produk).

* Fitur **Pencarian produk** dan **Filter harga**.

* Fitur aksesibilitas **Dark/Light Mode** dan **Perbesar/Perkecil Teks**.

* **Desain Responsif & Adaptif Orientasi Perangkat** (*handphone, tablet/iPad, desktop* pada mode *portrait* dan *landscape*).

* Tombol **"Pesan lewat WA"** dengan tautan *deep-link* WhatsApp berformat auto-chat `"Halo, saya mau pesan [Nama Produk]"`.

* **Dashboard Multi-Admin (UMKM):** Login per UMKM untuk CRUD (Create, Read, Update, Delete) nama produk, foto produk, deskripsi, harga, dan lokasi produsen.

* **Dashboard Super Admin (Kelurahan):** Kelola akun Admin UMKM (buat akun, pantau daftar UMKM, aktifkan/nonaktifkan akses).

* Koneksi ke **Database nyata** dan *deployment* melalui **GitHub + Railway**.

### v2 (Nice-to-Have)

* **Peta Interaktif (*Embed* Google Maps)** untuk menampilkan lokasi produsen di setiap halaman detail produk.

* Filter tambahan berdasarkan nama UMKM atau jarak/area RW di Kelurahan Bausasran.

* Statistik sederhana di Dashboard Super Admin & Admin UMKM (jumlah klik tombol "Pesan lewat WA" per produk).

### Nanti (Future Roadmap)

* Fitur keranjang multi-produk dengan 1 format rekap pesan WhatsApp.

* Ulasan/rating pembeli atau lencana "Produk Terlaris".

## 6. Functional Requirements Detail (Fitur MVP)

* **FR-01 — Navigasi & Profil Kelurahan:**

  * Menampilkan menu utama yang sederhana dan jelas: *Beranda/Profil Kelurahan, Katalog Produk (Minuman, Makanan, Jajanan), dan Login Admin*.

  * Halaman Profil menampilkan deskripsi singkat Kelurahan Bausasran dan gambaran umum potensi UMKM-nya.

* **FR-02 — Katalog, Pencarian & Filter Harga:**

  * Setiap kategori (*Minuman, Makanan, Jajanan*) wajib menampilkan minimal 5 produk awal.

  * Setiap kartu/detail produk menampilkan: Foto produk, Nama produk, Harga (Rupiah), Nama UMKM, Deskripsi, Lokasi produsen (teks alamat/tautan), dan tombol **"Pesan lewat WA"**.

  * Pencarian mencocokkan kata kunci nama/deskripsi produk secara langsung.

  * Filter harga memungkinkan pengguna menyaring produk berdasarkan rentang harga tertentu (mis. di bawah Rp15.000, Rp15.000–Rp30.000, di atas Rp30.000, atau *min–max*).

* **FR-03 — Tombol Pesan lewat WhatsApp:**

  * Saat tombol diklik, sistem membuka `https://wa.me/{nomor_wa_umkm}?text={encoded_message}`.

  * Format teks otomatis wajib tepat: `Halo, saya mau pesan [Nama Produk]`.

* **FR-04 — Aksesibilitas (Dark/Light Mode & Ukuran Teks):**

  * *Toggle* **Dark/Light Mode** tersedia di *header*/navigasi global dan mengubah tema warna seluruh halaman dengan kontras yang tetap terbaca jelas.

  * Kontrol **Perbesar/Perkecil Teks** (mis. tombol `A-`, `A`, `A+`) mengubah skala ukuran font utama di seluruh halaman publik, dengan status tersimpan di *browser* (`localStorage`).

* **FR-05 — Autentikasi & Otorisasi Multi-Admin & Super Admin:**

  * Login menggunakan *email/username* dan *password* yang terenkripsi.

  * **Role `umkm_admin`**: Hanya dapat melihat, menambah, mengubah, dan menghapus produk milik UMKM-nya sendiri.

  * **Role `super_admin`**: Dapat membuat akun `umkm_admin` baru, melihat seluruh UMKM & produk terdaftar, serta mengaktifkan/menonaktifkan akses akun `umkm_admin`.

* **FR-06 — CRUD Produk di Dashboard Admin UMKM:**

  * Admin UMKM dapat menginput/mengedit: Nama produk, Kategori (`minuman`, `makanan`, `jajanan`), Harga, Foto produk (unggah gambar), Deskripsi produk, dan Lokasi produsen.

  * Perubahan yang disimpan langsung masuk ke database dan tampil di halaman katalog publik.

* **FR-07 — Responsivitas Multi-Device & Orientasi Layar:**

  * Tata letak halaman publik dan *dashboard* admin wajib mendukung *mobile-first responsive design* untuk 3 kelas perangkat: **Handphone** (< 768px), **Tablet/iPad** (768px–1024px), dan **Desktop** (> 1024px).

  * Grid katalog produk menyesuaikan secara otomatis (contoh: 1 kolom pada *handphone portrait*, 2 kolom pada *handphone landscape* / *tablet portrait*, 3–4 kolom pada *tablet landscape* / *desktop*).

  * Navigasi utama beralih ke menu ringkas (*hamburger menu* / *drawer*) pada layar kecil agar tidak menumpuk, dan kembali ke baris navigasi horizontal pada layar tablet/desktop.

  * Tidak ada *horizontal scrolling* yang tidak disengaja baik pada mode *portrait* maupun *landscape*.

## 7. Sketsa Data Model (Entitas & Field Kunci)

### `users`

* `id` (UUID/Int, PK)

* `name` (String)

* `email` (String, Unique)

* `password_hash` (String)

* `role` (Enum: `super_admin`, `umkm_admin`)

* `is_active` (Boolean — default `true`)

* `created_at` (Timestamp)

### `umkm_profiles`

* `id` (UUID/Int, PK)

* `user_id` (FK -> `users.id`)

* `umkm_name` (String)

* `whatsapp_number` (String — format internasional `628...`)

* `producer_location` (Text — alamat produsen)

* `created_at` (Timestamp)

### `products`

* `id` (UUID/Int, PK)

* `umkm_id` (FK -> `umkm_profiles.id`)

* `name` (String)

* `category` (Enum: `minuman`, `makanan`, `jajanan`)

* `price` (Integer — nominal Rupiah)

* `photo_url` (String)

* `description` (Text)

* `location_override` (Text, nullable — jika lokasi produksi berbeda dari alamat utama UMKM)

* `is_available` (Boolean — default `true`)

* `updated_at` (Timestamp)

### `village_profile` *(opsional untuk fleksibilitas konten)*

* `id` (Int, PK)

* `title` (String)

* `content` (Text)

* `updated_at` (Timestamp)

## 8. Edge Case & Failure State

* **Nomor WhatsApp UMKM tidak valid atau kosong:** Sistem mencegah Admin UMKM menyimpan profil tanpa nomor WA berformat angka valid (`628...`); jika tombol WA diklik pada data bermasalah, tampilkan pesan ramah bahwa kontak penjual sedang diperbarui.

* **Admin UMKM mencoba mengakses/mengedit produk UMKM lain:** Backend menolak permintaan dengan status `403 Forbidden`.

* **Akun Admin UMKM dinonaktifkan oleh Super Admin:** Admin terkait langsung ditolak saat login dan muncul pesan untuk menghubungi pengelola Kelurahan Bausasran.

* **Hasil pencarian atau filter harga kosong:** Tampilkan pesan jelas (mis. *"Produk tidak ditemukan untuk pencarian/harga ini"*) beserta tombol *"Reset Filter"*.

* **Gagal unggah foto atau format file tidak didukung:** Validasi format (`JPG/PNG/WebP`) dan batas ukuran file (mis. maks 2MB), serta tampilkan gambar *placeholder* jika URL foto rusak.

* **Teks diperbesar hingga ukuran maksimum atau rotasi layar (*portrait* <-> *landscape*):** Tata letak kartu produk, modal form admin, dan navigasi harus tetap responsif tanpa memotong teks, menumpuk tombol **"Pesan lewat WA"**, atau memunculkan *overflow* horizontal.

## 9. Success Metrics

* **Kelengkapan Data Awal:** Minimal **15 produk aktif** tampil di web (≥ 5 produk per kategori: *Minuman, Makanan, Jajanan*).

* **Fungsi End-to-End di Production (Railway):** **100%** alur CRUD produk oleh Admin UMKM, kendali akun oleh Super Admin, serta tautan *auto-chat* WA berjalan tanpa error di *deployment* Railway.

* **Kesesuaian Responsif Multi-Device:** **0** isu *overflow* horizontal atau elemen tumpang-tindih saat diuji pada resolusi representatif handphone, tablet/iPad, dan desktop (mode *portrait* dan *landscape*).

* **Kelulusan Uji Usability:** Minimal **80%–85%** peserta uji coba (mencakup perwakilan usia muda hingga lansia serta pelaku UMKM) mampu menyelesaikan tugas utama (mencari produk, mengatur ukuran teks/tema, menekan tombol pesan WA, dan mengedit produk bagi admin) tanpa kebingungan berarti.

## 10. Open Questions (Pertanyaan Terbuka)

1. **Stack teknologi & database:** Bahasa/framework apa yang akan digunakan (mis. Next.js/Node.js + PostgreSQL atau Laravel + MySQL) dan di mana file foto produk akan disimpan (penyimpanan *persistent volume* Railway atau layanan penyimpanan objek seperti Cloudinary/S3)?

2. **Rentang filter harga:** Apakah filter harga menggunakan pilihan rentang tetap (*preset* seperti `< Rp15.000`, `Rp15.000–Rp30.000`, `> Rp30.000`) atau *input* manual *min–max*?

3. **Skala ukuran teks:** Berapa tingkat pembesaran teks yang diinginkan (mis. 3 tingkat: *Normal 100%, Besar 120%, Sangat Besar 140%*)?

4. **Mekanisme hapus/edit saat akun UMKM dinonaktifkan:** Jika Super Admin menonaktifkan akun `umkm_admin`, apakah produk UMKM tersebut otomatis disembunyikan dari katalog publik atau tetap tampil?

5. **Parameter uji *usability*:** Berapa jumlah responden dan metode uji yang ditetapkan dosen/tim (mis. skenario tugas langsung dengan *System Usability Scale / SUS* atau observasi kualitatif)?