# Knowledge Base — JajanKu Bausasran (Web UMKM Kelurahan Bausasran)

Dokumen ini menjadi basis pengetahuan (*Knowledge Base*) resmi untuk **Chatbot JajanKu Bausasran** (baik pada **mode fallback lokal** maupun **mode AI Grounded** saat `GEMINI_API_KEY` diaktifkan di backend). Seluruh entri disusun selaras dengan struktur halaman pada `UI Design Brief_JajanKu Bausasran.zip` dan PRD Web UMKM Kelurahan Bausasran.

## 1. Struktur Metadata Entri Knowledge Base

Setiap entri mengikuti skema tabel `knowledge_entries` agar mudah diimpor ke database dan dikelola oleh **Super Admin** maupun **Admin UMKM**:

| Field | Keterangan | 
| ----- | ----- | 
| `id` | Kode unik entri (contoh: `KB-01` atau `KB-PRD-01`) | 
| `owner_role` | Pemilik entri (`super_admin` atau `umkm_admin`) | 
| `umkm_id` | Relasi ke profil UMKM (`null` untuk informasi umum kelurahan/sistem) | 
| `title` | Judul topik pengetahuan | 
| `category` | Kategori (`profil_kelurahan`, `katalog_produk`, `pemesanan`, `aksesibilitas`, `admin_umkm`, `super_admin`, `chatbot_kebijakan`) | 
| `keywords` | Kata kunci pencocokan untuk mode *fallback* lokal | 
| `content` | Isi informasi resmi yang dipakai untuk menjawab pertanyaan | 
| `is_active` | Status aktif (`true` / `false`) | 

## 2. Daftar Entri Knowledge Base Umum (Sistem & Panduan)

### KB-01 — Profil Singkat JajanKu Bausasran

* **owner_role:** `super_admin`
* **category:** `profil_kelurahan`
* **keywords:** `bausasran`, `jajanku`, `profil`, `kelurahan`, `tentang`, `apa itu`
* **content:** **JajanKu Bausasran** adalah web katalog dan pemesanan UMKM resmi di Kelurahan Bausasran. Platform ini mempertemukan warga lokal, wisatawan, dan pengguna lintas usia dengan pelaku UMKM lokal dalam satu wadah sederhana untuk melihat produk **Minuman, Makanan, dan Jajanan** serta memesan langsung melalui WhatsApp.
* **is_active:** `true`

### KB-02 — Kategori & Jumlah Produk UMKM

* **owner_role:** `super_admin`
* **category:** `katalog_produk`
* **keywords:** `kategori`, `menu`, `minuman`, `makanan`, `jajanan`, `produk`, `katalog`
* **content:** Katalog UMKM di JajanKu Bausasran terbagi menjadi **3 kategori utama**: **Minuman**, **Makanan**, dan **Jajanan**. Masing-masing kategori berisi minimal **5 produk** dari UMKM terdaftar di Kelurahan Bausasran (total minimal 15 produk aktif pada versi awal).
* **is_active:** `true`

### KB-03 — Cara Mencari Produk & Filter Harga

* **owner_role:** `super_admin`
* **category:** `katalog_produk`
* **keywords:** `cari`, `pencarian`, `filter`, `harga`, `murah`, `rentang`, `tidak ketemu`
* **content:** Pengguna dapat menggunakan kolom **Pencarian** untuk mengetik nama atau deskripsi produk, serta **Filter Harga** untuk menyaring produk sesuai rentang anggaran. Jika tidak ada produk yang cocok, klik tombol **Reset Filter** untuk menampilkan kembali seluruh produk.
* **is_active:** `true`

### KB-04 — Cara Pemesanan Produk lewat WhatsApp

* **owner_role:** `super_admin`
* **category:** `pemesanan`
* **keywords:** `pesan`, `beli`, `order`, `wa`, `whatsapp`, `auto chat`, `checkout`, `bayar`
* **content:** JajanKu Bausasran tidak menggunakan keranjang belanja (*cart*) atau pembayaran online di dalam web. Untuk memesan, buka kartu atau halaman **Detail Produk**, lalu klik tombol **"Pesan lewat WA"**. Anda akan diarahkan langsung ke WhatsApp produsen dengan format pesan otomatis: *"Halo, saya mau pesan [Nama Produk]"*. Pembayaran, jumlah pesanan, dan pengambilan/pengiriman disepakati langsung dengan penjual di WhatsApp.
* **is_active:** `true`

### KB-05 — Informasi Lokasi Produsen

* **owner_role:** `super_admin`
* **category:** `katalog_produk`
* **keywords:** `lokasi`, `alamat`, `produsen`, `toko`, `map`, `peta`, `google maps`
* **content:** Setiap halaman **Detail Produk** menampilkan informasi alamat/lokasi produsen UMKM dalam bentuk teks (dan tautan bila tersedia). Fitur peta interaktif (*embed* Google Maps) direncanakan hadir pada pembaruan versi berikutnya (*v2*).
* **is_active:** `true`

### KB-06 — Fitur Aksesibilitas (Dark/Light Mode & Ukuran Teks)

* **owner_role:** `super_admin`
* **category:** `aksesibilitas`
* **keywords:** `dark mode`, `light mode`, `gelap`, `terang`, `tema`, `huruf`, `teks`, `besar`, `kecil`, `lansia`
* **content:** Web ini dirancang ramah untuk seluruh kalangan usia, termasuk lansia. Anda dapat mengganti tema **Dark/Light Mode** melalui tombol tema di navigasi atas, serta mengatur ukuran tulisan dengan tombol **Perbesar/Perkecil Teks (`A-`, `A`, `A+`)**. Pengaturan akan tersimpan otomatis di browser Anda.
* **is_active:** `true`

### KB-07 — Dukungan Multi-Device & Orientasi Layar

* **owner_role:** `super_admin`
* **category:** `aksesibilitas`
* **keywords:** `hp`, `handphone`, `tablet`, `ipad`, `desktop`, `laptop`, `portrait`, `landscape`, `responsif`
* **content:** JajanKu Bausasran dapat diakses dengan nyaman melalui **Handphone, Tablet/iPad, dan Desktop** baik pada orientasi **portrait** maupun **landscape**. Tata letak katalog dan navigasi menyesuaikan ukuran layar secara otomatis tanpa perlu menggeser layar ke samping.
* **is_active:** `true`

### KB-08 — Panduan Dashboard Admin UMKM

* **owner_role:** `super_admin`
* **category:** `admin_umkm`
* **keywords:** `admin umkm`, `login`, `dashboard`, `tambah produk`, `edit produk`, `hapus produk`, `foto`, `deskripsi`
* **content:** Pelaku UMKM yang sudah memiliki akun dapat masuk melalui halaman **Login Admin**. Di dalam **Dashboard Admin UMKM**, Anda dapat menambah, mengubah, dan menghapus produk milik usaha Anda sendiri (nama produk, kategori, harga, foto produk, deskripsi, dan lokasi produsen). Format foto yang didukung: `JPG`, `PNG`, atau `WebP` (maks. 2 MB).
* **is_active:** `true`

### KB-09 — Peran & Kendali Super Admin Kelurahan

* **owner_role:** `super_admin`
* **category:** `super_admin`
* **keywords:** `super admin`, `kelurahan`, `akun`, `nonaktif`, `daftar umkm`, `pantau`, `kendali`
* **content:** **Super Admin Kelurahan** bertugas membuat dan mengelola akun Admin UMKM, memantau daftar UMKM beserta produk yang terdaftar, mengaktifkan/menonaktifkan akses akun Admin UMKM, serta mengelola *Knowledge Base* umum kelurahan.
* **is_active:** `true`

### KB-10 — Kebijakan Privasi, Batasan Chatbot & Fallback

* **owner_role:** `super_admin`
* **category:** `chatbot_kebijakan`
* **keywords:** `privasi`, `data`, `nik`, `otp`, `alamat rumah`, `error`, `fallback`, `gemini`
* **content:** Chatbot JajanKu Bausasran hanya menjawab berdasarkan *Knowledge Base* resmi yang aktif. Jangan menuliskan data pribadi sensitif (seperti NIK, OTP, kata sandi, atau alamat pribadi lengkap) di dalam kolom chat. Apabila pertanyaan berada di luar *Knowledge Base* atau layanan AI sedang tidak tersedia, sistem akan menampilkan informasi fallback dan mengarahkan Anda untuk menghubungi UMKM terkait melalui WhatsApp atau pengelola Kelurahan Bausasran.
* **is_active:** `true`

---

## 3. Daftar Entri Knowledge Base Produk UMKM (Data Dummy Awal — 15 Produk)

> **Catatan:** Data di bawah ini adalah **data dummy** untuk keperluan pengujian katalog, *filter* harga, dan uji coba chatbot. Nantinya dapat diperbarui oleh masing-masing Admin UMKM melalui *Dashboard Admin UMKM*.

### A. Kategori Minuman

#### KB-PRD-01 — Wedang Uwuh Rempah Bausasran
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-01`
* **category:** `katalog_produk`
* **keywords:** `wedang uwuh`, `rempah`, `minuman`, `hangat`, `jahe`, `secang`, `warung mbah sari`
* **content:** **Wedang Uwuh Rempah Bausasran** oleh **Warung Mbah Sari** (Kategori: Minuman). Harga: **Rp12.000**. Deskripsi: Minuman tradisional hangat dari jahe, kayu secang, cengkih, dan gula batu asli. Lokasi produsen: Jl. Dr. Sutomo Gg. I, RW 02, Bausasran. No. WA (dummy): `6281200001001`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Wedang Uwuh Rempah Bausasran"*.
* **is_active:** `true`

#### KB-PRD-02 — Es Dawet Ayu Pandan
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-02`
* **category:** `katalog_produk`
* **keywords:** `es dawet`, `dawet ayu`, `pandan`, `cendol`, `minuman`, `dingin`, `segar`, `dawet berkah bu tin`
* **content:** **Es Dawet Ayu Pandan** oleh **Dawet Berkah Bu Tin** (Kategori: Minuman). Harga: **Rp8.000**. Deskripsi: Cendol pandan lembut dengan kuah santan segar dan sirup gula jawa kental. Lokasi produsen: Jl. Bausasran No. 14, RW 03, Bausasran. No. WA (dummy): `6281200001002`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Es Dawet Ayu Pandan"*.
* **is_active:** `true`

#### KB-PRD-03 — Jamu Kunir Asem Segar (250ml)
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-03`
* **category:** `katalog_produk`
* **keywords:** `jamu`, `kunir asem`, `kunyit`, `asam jawa`, `minuman`, `sehat`, `jamu sekar arum`
* **content:** **Jamu Kunir Asem Segar (250ml)** oleh **Jamu Sekar Arum** (Kategori: Minuman). Harga: **Rp10.000**. Deskripsi: Racikan kunyit dan asam jawa alami tanpa bahan pengawet, cocok diminum dingin. Lokasi produsen: Gg. Mawar No. 5, RW 01, Bausasran. No. WA (dummy): `6281200001003`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Jamu Kunir Asem Segar (250ml)"*.
* **is_active:** `true`

#### KB-PRD-04 — Kopi Susu Gula Aren Lokal
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-04`
* **category:** `katalog_produk`
* **keywords:** `kopi`, `kopi susu`, `gula aren`, `robusta`, `minuman`, `kedai kopi sudut`
* **content:** **Kopi Susu Gula Aren Lokal** oleh **Kedai Kopi Sudut** (Kategori: Minuman). Harga: **Rp16.000**. Deskripsi: Perpaduan espresso robusta pilihan, susu segar, dan manis legit gula aren. Lokasi produsen: Jl. Mataram Timur No. 8, RW 04, Bausasran. No. WA (dummy): `6281200001004`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Kopi Susu Gula Aren Lokal"*.
* **is_active:** `true`

#### KB-PRD-05 — Es Teh Tarik Cincau
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-05`
* **category:** `katalog_produk`
* **keywords:** `es teh`, `teh tarik`, `cincau`, `minuman`, `creamy`, `minuman segar mas dimas`
* **content:** **Es Teh Tarik Cincau** oleh **Minuman Segar Mas Dimas** (Kategori: Minuman). Harga: **Rp11.000**. Deskripsi: Teh tarik creamy dengan topping cincau hitam kenyal yang menyegarkan. Lokasi produsen: Jl. Kemuning No. 22, RW 05, Bausasran. No. WA (dummy): `6281200001005`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Es Teh Tarik Cincau"*.
* **is_active:** `true`

### B. Kategori Makanan

#### KB-PRD-06 — Nasi Gudeg Krecek Komplit
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-06`
* **category:** `katalog_produk`
* **keywords:** `nasi gudeg`, `gudeg`, `krecek`, `telur pindang`, `makanan`, `dapur bu ratna`
* **content:** **Nasi Gudeg Krecek Komplit** oleh **Dapur Bu Ratna** (Kategori: Makanan). Harga: **Rp25.000**. Deskripsi: Gudeg nangka manis gurih dengan sambal goreng krecek, telur pindang, dan areh. Lokasi produsen: Jl. Bausasran No. 31, RW 02, Bausasran. No. WA (dummy): `6281200002001`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Nasi Gudeg Krecek Komplit"*.
* **is_active:** `true`

#### KB-PRD-07 — Soto Ayam Kampung Kuah Bening
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-07`
* **category:** `katalog_produk`
* **keywords:** `soto`, `soto ayam`, `ayam kampung`, `kuah bening`, `makanan`, `warung soto pak joko`
* **content:** **Soto Ayam Kampung Kuah Bening** oleh **Warung Soto Pak Joko** (Kategori: Makanan). Harga: **Rp18.000**. Deskripsi: Soto ayam kampung hangat dengan suwiran ayam, soun, tauge, dan koya gurih. Lokasi produsen: Jl. Dr. Sutomo Gg. III, RW 03, Bausasran. No. WA (dummy): `6281200002002`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Soto Ayam Kampung Kuah Bening"*.
* **is_active:** `true`

#### KB-PRD-08 — Nasi Bakar Ayam Kemangi
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-08`
* **category:** `katalog_produk`
* **keywords:** `nasi bakar`, `ayam kemangi`, `pedas`, `makanan`, `pawon mbok darti`
* **content:** **Nasi Bakar Ayam Kemangi** oleh **Pawon Mbok Darti** (Kategori: Makanan). Harga: **Rp20.000**. Deskripsi: Nasi gurih dibungkus daun pisang berisi suwiran ayam pedas wangi daun kemangi. Lokasi produsen: Gg. Melati No. 9, RW 01, Bausasran. No. WA (dummy): `6281200002003`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Nasi Bakar Ayam Kemangi"*.
* **is_active:** `true`

#### KB-PRD-09 — Bakmi Jawa Goreng Tradisional
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-09`
* **category:** `katalog_produk`
* **keywords:** `bakmi`, `bakmi jawa`, `mie goreng`, `telur bebek`, `makanan`, `bakmi mbah mitro`
* **content:** **Bakmi Jawa Goreng Tradisional** oleh **Bakmi Mbah Mitro** (Kategori: Makanan). Harga: **Rp22.000**. Deskripsi: Bakmi kuning goreng khas Jawa dengan ayam kampung, telur bebek, dan acar segar. Lokasi produsen: Jl. Mataram Timur No. 19, RW 04, Bausasran. No. WA (dummy): `6281200002004`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Bakmi Jawa Goreng Tradisional"*.
* **is_active:** `true`

#### KB-PRD-10 — Sega Pecel Madiun Pincuk
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-10`
* **category:** `katalog_produk`
* **keywords:** `pecel`, `sega pecel`, `madiun`, `bumbu kacang`, `rempeyek`, `makanan`, `warung pecel bu wati`
* **content:** **Sega Pecel Madiun Pincuk** oleh **Warung Pecel Bu Wati** (Kategori: Makanan). Harga: **Rp14.000**. Deskripsi: Sayuran rebus segar disiram bumbu kacang pedas manis lengkap dengan rempeyek. Lokasi produsen: Jl. Kemuning No. 7, RW 05, Bausasran. No. WA (dummy): `6281200002005`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Sega Pecel Madiun Pincuk"*.
* **is_active:** `true`

### C. Kategori Jajanan

#### KB-PRD-11 — Klepon Pandan Gula Jawa (Isi 6)
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-11`
* **category:** `katalog_produk`
* **keywords:** `klepon`, `pandan`, `gula jawa`, `jajan pasar`, `jajanan`, `kue tradisional`, `jajan pasar bu yanti`
* **content:** **Klepon Pandan Gula Jawa (Isi 6)** oleh **Jajan Pasar Bu Yanti** (Kategori: Jajanan). Harga: **Rp10.000**. Deskripsi: Kue ketan pandan lembut berisi gula jawa lumer bertabur kelapa parut kukus. Lokasi produsen: Jl. Bausasran No. 4, RW 01, Bausasran. No. WA (dummy): `6281200003001`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Klepon Pandan Gula Jawa (Isi 6)"*.
* **is_active:** `true`

#### KB-PRD-12 — Lumpia Sayur Goreng Renyah (Isi 5)
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-12`
* **category:** `katalog_produk`
* **keywords:** `lumpia`, `lumpia sayur`, `rebung`, `gorengan`, `jajanan`, `lumpia enak bausasran`
* **content:** **Lumpia Sayur Goreng Renyah (Isi 5)** oleh **Lumpia Enak Bausasran** (Kategori: Jajanan). Harga: **Rp15.000**. Deskripsi: Lumpia goreng kulit renyah isi rebung manis, wortel, dan ayam cincang. Lokasi produsen: Jl. Dr. Sutomo Gg. II, RW 02, Bausasran. No. WA (dummy): `6281200003002`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Lumpia Sayur Goreng Renyah (Isi 5)"*.
* **is_active:** `true`

#### KB-PRD-13 — Risoles Mayo Smoked Beef (Isi 4)
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-13`
* **category:** `katalog_produk`
* **keywords:** `risoles`, `risol`, `mayo`, `smoked beef`, `keju`, `jajanan`, `snack rumah mbak rina`
* **content:** **Risoles Mayo Smoked Beef (Isi 4)** oleh **Snack Rumah Mbak Rina** (Kategori: Jajanan). Harga: **Rp18.000**. Deskripsi: Risoles crispy isi smoked beef, telur rebus, keju, dan saus mayones gurih. Lokasi produsen: Gg. Kenanga No. 11, RW 03, Bausasran. No. WA (dummy): `6281200003003`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Risoles Mayo Smoked Beef (Isi 4)"*.
* **is_active:** `true`

#### KB-PRD-14 — Arems-Arems Ayam Spesial (Isi 3)
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-14`
* **category:** `katalog_produk`
* **keywords:** `arem-arem`, `arems-arems`, `lontong`, `ayam`, `jajanan`, `dapur kue bu lestari`
* **content:** **Arems-Arems Ayam Spesial (Isi 3)** oleh **Dapur Kue Bu Lestari** (Kategori: Jajanan). Harga: **Rp12.000**. Deskripsi: Lontong isi tumisan ayam dan wortel gurih, dibungkus daun pisang higienis. Lokasi produsen: Jl. Mataram Timur No. 27, RW 04, Bausasran. No. WA (dummy): `6281200003004`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Arems-Arems Ayam Spesial (Isi 3)"*.
* **is_active:** `true`

#### KB-PRD-15 — Kue Nagasari Pisang Raja (Isi 4)
* **owner_role:** `umkm_admin`
* **umkm_id:** `UMKM-15`
* **category:** `katalog_produk`
* **keywords:** `nagasari`, `kue basah`, `pisang raja`, `jajanan`, `jajan tradisional pak hadi`
* **content:** **Kue Nagasari Pisang Raja (Isi 4)** oleh **Jajan Tradisional Pak Hadi** (Kategori: Jajanan). Harga: **Rp9.000**. Deskripsi: Kue basah berbahan tepung beras dan santan dengan isian pisang raja manis. Lokasi produsen: Jl. Kemuning No. 15, RW 05, Bausasran. No. WA (dummy): `6281200003005`. Pemesanan melalui tombol **Pesan lewat WA** dengan pesan otomatis: *"Halo, saya mau pesan Kue Nagasari Pisang Raja (Isi 4)"*.
* **is_active:** `true`

---

## 4. Aturan *System Prompt* (Saat `GEMINI_API_KEY` Diaktifkan di Railway)

1. Jawab pertanyaan pengguna dengan bahasa Indonesia yang ramah, ringkas, dan mudah dipahami lintas usia.
2. Gunakan **hanya** fakta dari entri `knowledge_entries` yang berstatus `is_active = true`. **Dilarang mengarang** harga, stok, nomor WhatsApp, atau alamat yang tidak ada di data.
3. Jika pertanyaan menyangkut pemesanan/pembelian, arahkan pengguna ke tombol **"Pesan lewat WA"** pada halaman produk terkait.
4. Jika pengguna menanyakan hal di luar *Knowledge Base*, sampaikan dengan sopan bahwa informasi tersebut belum tersedia dan arahkan ke kontak resmi UMKM atau Kelurahan Bausasran.
5. Jangan pernah meminta atau mengulangi data sensitif pengguna (seperti NIK, OTP, atau password).