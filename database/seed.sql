-- ============================================================================
-- Seed Data Awal JajanKu Bausasran
-- Sumber data: knowledge_base_jajanku_bausasran.md (15 UMKM & 15 Produk Aktif)
-- Password demo:
--   Super Admin : AdminBausasran2026!
--   Admin UMKM  : UmkmBausasran2026!
-- ============================================================================

USE `jajanku_bausasran`;

-- Profil Singkat Kelurahan Bausasran
INSERT INTO `village_profile` (`id`, `title`, `subtitle`, `content`, `address`) VALUES
(1,
 'Cita Rasa Asli UMKM Kelurahan Bausasran',
 'Etalase Resmi Warga & Pelaku Usaha Lokal',
 'Kelurahan Bausasran di Kecamatan Danurejan, Yogyakarta, menjadi rumah bagi puluhan perajin kuliner rumahan — mulai dari wedang rempah tradisional, masakan Jawa hangat, hingga jajanan pasar buatan tetangga sendiri. Pilih produknya dan pesan langsung lewat WhatsApp tanpa perantara.',
 'Jl. Bausasran No. 32, Kec. Danurejan, Kota Yogyakarta • Layanan UMKM Warga');

-- Akun Pengguna (1 Super Admin + 15 Admin UMKM Aktif + 1 Akun Demo Nonaktif)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`) VALUES
(1,  'Staf Kelurahan Bausasran', 'admin@kelurahanbausasran.id', '$2y$12$p0K5VHa8WgguQVCxU99k0uQMjUr1gt4g.9v1o740OfMLHsmkOKQL2', 'super_admin', 1),
-- Minuman (UMKM-01 s.d. UMKM-05)
(2,  'Mbah Sari',                'mbahsari@umkmbausasran.id',   '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(3,  'Bu Tin',                   'butin@umkmbausasran.id',      '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(4,  'Sekar Arum',               'sekar@umkmbausasran.id',      '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(5,  'Raka Pratama',             'kopisudut@umkmbausasran.id',  '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(6,  'Dimas Prasetyo',           'dimas@umkmbausasran.id',      '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
-- Makanan (UMKM-06 s.d. UMKM-10)
(7,  'Bu Ratna',                 'buratna@umkmbausasran.id',    '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(8,  'Pak Joko',                 'pakjoko@umkmbausasran.id',    '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(9,  'Mbok Darti',               'mbokdarti@umkmbausasran.id',  '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(10, 'Mbah Mitro',               'mbahmitro@umkmbausasran.id',  '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(11, 'Bu Wati',                  'buwati@umkmbausasran.id',     '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
-- Jajanan (UMKM-11 s.d. UMKM-15)
(12, 'Bu Yanti',                 'buyanti@umkmbausasran.id',    '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(13, 'Siti Aminah',              'lumpia@umkmbausasran.id',     '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(14, 'Mbak Rina',                'mbakrina@umkmbausasran.id',   '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(15, 'Bu Lestari',               'bulestari@umkmbausasran.id',  '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
(16, 'Pak Hadi',                 'pakhadi@umkmbausasran.id',    '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  1),
-- Akun demo nonaktif untuk pengujian kendali akses Super Admin (produk otomatis disembunyikan)
(17, 'Endang Lestari',           'nonaktif@umkmbausasran.id',   '$2y$12$MbVWhYnay8RQ8uCEVoS/tOGd7PUQ1P4tkt6/QKclwOEWreEfe.LS2', 'umkm_admin',  0);

-- Profil UMKM
INSERT INTO `umkm_profiles` (`id`, `user_id`, `umkm_code`, `umkm_name`, `whatsapp_number`, `producer_location`, `rw_area`, `operating_hours`) VALUES
(1,  2,  'UMKM-01', 'Warung Mbah Sari',         '6281200001001', 'Jl. Dr. Sutomo Gg. I, RW 02, Bausasran',      'RW 02', '08.00 – 20.00 WIB'),
(2,  3,  'UMKM-02', 'Dawet Berkah Bu Tin',      '6281200001002', 'Jl. Bausasran No. 14, RW 03, Bausasran',      'RW 03', '09.00 – 17.00 WIB'),
(3,  4,  'UMKM-03', 'Jamu Sekar Arum',          '6281200001003', 'Gg. Mawar No. 5, RW 01, Bausasran',           'RW 01', '07.00 – 15.00 WIB'),
(4,  5,  'UMKM-04', 'Kedai Kopi Sudut',         '6281200001004', 'Jl. Mataram Timur No. 8, RW 04, Bausasran',   'RW 04', '10.00 – 22.00 WIB'),
(5,  6,  'UMKM-05', 'Minuman Segar Mas Dimas',  '6281200001005', 'Jl. Kemuning No. 22, RW 05, Bausasran',       'RW 05', '09.00 – 21.00 WIB'),
(6,  7,  'UMKM-06', 'Dapur Bu Ratna',           '6281200002001', 'Jl. Bausasran No. 31, RW 02, Bausasran',      'RW 02', '06.30 – 19.00 WIB'),
(7,  8,  'UMKM-07', 'Warung Soto Pak Joko',     '6281200002002', 'Jl. Dr. Sutomo Gg. III, RW 03, Bausasran',    'RW 03', '07.00 – 15.00 WIB'),
(8,  9,  'UMKM-08', 'Pawon Mbok Darti',         '6281200002003', 'Gg. Melati No. 9, RW 01, Bausasran',          'RW 01', '08.00 – 18.00 WIB'),
(9,  10, 'UMKM-09', 'Bakmi Mbah Mitro',         '6281200002004', 'Jl. Mataram Timur No. 19, RW 04, Bausasran',  'RW 04', '17.00 – 23.00 WIB'),
(10, 11, 'UMKM-10', 'Warung Pecel Bu Wati',     '6281200002005', 'Jl. Kemuning No. 7, RW 05, Bausasran',        'RW 05', '06.00 – 13.00 WIB'),
(11, 12, 'UMKM-11', 'Jajan Pasar Bu Yanti',     '6281200003001', 'Jl. Bausasran No. 4, RW 01, Bausasran',       'RW 01', '06.00 – 12.00 WIB'),
(12, 13, 'UMKM-12', 'Lumpia Enak Bausasran',    '6281200003002', 'Jl. Dr. Sutomo Gg. II, RW 02, Bausasran',     'RW 02', '08.00 – 19.00 WIB'),
(13, 14, 'UMKM-13', 'Snack Rumah Mbak Rina',    '6281200003003', 'Gg. Kenanga No. 11, RW 03, Bausasran',        'RW 03', '08.00 – 18.00 WIB'),
(14, 15, 'UMKM-14', 'Dapur Kue Bu Lestari',     '6281200003004', 'Jl. Mataram Timur No. 27, RW 04, Bausasran',  'RW 04', '06.00 – 14.00 WIB'),
(15, 16, 'UMKM-15', 'Jajan Tradisional Pak Hadi','6281200003005','Jl. Kemuning No. 15, RW 05, Bausasran',       'RW 05', '06.30 – 13.00 WIB'),
(16, 17, 'UMKM-16', 'Kue Basah Bu Endang',      '6281200003099', 'Jl. Bausasran No. 9, RW 03, Bausasran',       'RW 03', '07.00 – 12.00 WIB');

-- Produk UMKM (15 Produk Aktif dari 15 UMKM Aktif + 1 Produk dari Akun Nonaktif untuk uji sembunyi otomatis)
INSERT INTO `products` (`id`, `umkm_id`, `name`, `category`, `price`, `photo_url`, `description`, `is_available`, `wa_clicks`) VALUES
-- A. Minuman (5)
(1,  1,  'Wedang Uwuh Rempah Bausasran',         'minuman', 12000, 'assets/img/products/wedang-uwuh.png',   'Minuman tradisional hangat dari jahe, kayu secang, cengkih, dan gula batu asli.', 1, 14),
(2,  2,  'Es Dawet Ayu Pandan',                  'minuman', 8000,  'assets/img/products/es-dawet.png',      'Cendol pandan lembut dengan kuah santan segar dan sirup gula jawa kental.', 1, 19),
(3,  3,  'Jamu Kunir Asem Segar (250ml)',        'minuman', 10000, 'assets/img/products/wedang-uwuh.png',   'Racikan kunyit dan asam jawa alami tanpa bahan pengawet, cocok diminum dingin.', 1, 9),
(4,  4,  'Kopi Susu Gula Aren Lokal',            'minuman', 16000, 'assets/img/products/es-dawet.png',      'Perpaduan espresso robusta pilihan, susu segar, dan manis legit gula aren.', 1, 22),
(5,  5,  'Es Teh Tarik Cincau',                  'minuman', 11000, 'assets/img/products/es-dawet.png',      'Teh tarik creamy dengan topping cincau hitam kenyal yang menyegarkan.', 1, 11),
-- B. Makanan (5)
(6,  6,  'Nasi Gudeg Krecek Komplit',            'makanan', 25000, 'assets/img/products/nasi-gudeg.png',    'Gudeg nangka manis gurih dengan sambal goreng krecek, telur pindang, dan areh.', 1, 31),
(7,  7,  'Soto Ayam Kampung Kuah Bening',        'makanan', 18000, 'assets/img/products/nasi-pecel.png',    'Soto ayam kampung hangat dengan suwiran ayam, soun, tauge, dan koya gurih.', 1, 17),
(8,  8,  'Nasi Bakar Ayam Kemangi',              'makanan', 20000, 'assets/img/products/nasi-gudeg.png',    'Nasi gurih dibungkus daun pisang berisi suwiran ayam pedas wangi daun kemangi.', 1, 12),
(9,  9,  'Bakmi Jawa Goreng Tradisional',        'makanan', 22000, 'assets/img/products/nasi-gudeg.png',    'Bakmi kuning goreng khas Jawa dengan ayam kampung, telur bebek, dan acar segar.', 1, 25),
(10, 10, 'Sega Pecel Madiun Pincuk',             'makanan', 14000, 'assets/img/products/nasi-pecel.png',    'Sayuran rebus segar disiram bumbu kacang pedas manis lengkap dengan rempeyek.', 1, 16),
-- C. Jajanan (5)
(11, 11, 'Klepon Pandan Gula Jawa (Isi 6)',      'jajanan', 10000, 'assets/img/products/klepon-pandan.png', 'Kue ketan pandan lembut berisi gula jawa lumer bertabur kelapa parut kukus.', 1, 27),
(12, 12, 'Lumpia Sayur Goreng Renyah (Isi 5)',   'jajanan', 15000, 'assets/img/products/klepon-pandan.png', 'Lumpia goreng kulit renyah isi rebung manis, wortel, dan ayam cincang.', 1, 18),
(13, 13, 'Risoles Mayo Smoked Beef (Isi 4)',     'jajanan', 18000, 'assets/img/products/klepon-pandan.png', 'Risoles crispy isi smoked beef, telur rebus, keju, dan saus mayones gurih.', 1, 21),
(14, 14, 'Arems-Arems Ayam Spesial (Isi 3)',     'jajanan', 12000, 'assets/img/products/klepon-pandan.png', 'Lontong isi tumisan ayam dan wortel gurih, dibungkus daun pisang higienis.', 1, 10),
(15, 15, 'Kue Nagasari Pisang Raja (Isi 4)',     'jajanan', 9000,  'assets/img/products/klepon-pandan.png', 'Kue basah berbahan tepung beras dan santan dengan isian pisang raja manis.', 1, 8),
-- Produk dari UMKM-16 (akun nonaktif → harus otomatis tersembunyi di katalog publik)
(16, 16, 'Paket Snack Arisan Nonaktif (20 Kue)', 'jajanan', 45000, 'assets/img/products/klepon-pandan.png', 'Contoh produk milik akun yang sedang dinonaktifkan oleh Super Admin.', 1, 0);

-- Knowledge Base Resmi Umum (KB-01 s.d. KB-10)
INSERT INTO `knowledge_entries` (`code`, `owner_role`, `umkm_id`, `title`, `category`, `keywords`, `content`, `verification_status`, `is_active`) VALUES
('KB-01', 'super_admin', NULL, 'Profil Singkat JajanKu Bausasran', 'profil_kelurahan', 'bausasran, jajanku, profil, kelurahan, tentang, apa itu, lokasi, kantor, danurejan, alamat',
 'JajanKu Bausasran adalah web katalog dan pemesanan UMKM resmi di Kelurahan Bausasran (Jl. Bausasran No. 32, Kec. Danurejan, Kota Yogyakarta). Platform ini mempertemukan warga lokal, wisatawan, dan pengguna lintas usia dengan pelaku UMKM lokal dalam satu wadah sederhana untuk melihat produk Minuman, Makanan, dan Jajanan serta memesan langsung melalui WhatsApp.', 'approved', 1),

('KB-02', 'super_admin', NULL, 'Kategori & Jumlah Produk UMKM', 'katalog_produk', 'kategori, menu, minuman, makanan, jajanan, produk, katalog',
 'Katalog UMKM di JajanKu Bausasran terbagi menjadi 3 kategori utama: Minuman, Makanan, dan Jajanan. Masing-masing kategori berisi minimal 5 produk dari UMKM terdaftar di Kelurahan Bausasran (total minimal 15 produk aktif pada versi awal).', 'approved', 1),

('KB-03', 'super_admin', NULL, 'Cara Mencari Produk & Filter Harga', 'katalog_produk', 'cari, pencarian, filter, harga, murah, rentang, tidak ketemu, reset',
 'Pengguna dapat menggunakan kolom Pencarian untuk mengetik nama atau deskripsi produk, serta Filter Harga (Di bawah Rp15.000, Rp15.000–Rp30.000, Di atas Rp30.000) untuk menyaring produk sesuai rentang anggaran. Jika tidak ada produk yang cocok, klik tombol Reset Filter untuk menampilkan kembali seluruh produk.', 'approved', 1),

('KB-04', 'super_admin', NULL, 'Cara Pemesanan Produk lewat WhatsApp', 'pemesanan', 'pesan, beli, order, wa, whatsapp, auto chat, checkout, bayar, keranjang',
 'JajanKu Bausasran tidak menggunakan keranjang belanja (cart) atau pembayaran online di dalam web. Untuk memesan, buka kartu atau halaman Detail Produk, lalu klik tombol "Pesan lewat WA". Anda akan diarahkan langsung ke WhatsApp produsen dengan format pesan otomatis: "Halo, saya mau pesan [Nama Produk]". Pembayaran, jumlah pesanan, dan pengambilan/pengiriman disepakati langsung dengan penjual di WhatsApp.', 'approved', 1),

('KB-05', 'super_admin', NULL, 'Informasi Lokasi Produsen', 'katalog_produk', 'lokasi, alamat, produsen, toko, map, peta, google maps',
 'Setiap halaman Detail Produk menampilkan informasi alamat/lokasi produsen UMKM dalam bentuk teks. Fitur peta interaktif (embed Google Maps) direncanakan hadir pada pembaruan versi berikutnya (v2).', 'approved', 1),

('KB-06', 'super_admin', NULL, 'Fitur Aksesibilitas (Dark/Light Mode & Ukuran Teks)', 'aksesibilitas', 'dark mode, light mode, gelap, terang, tema, huruf, teks, besar, kecil, lansia',
 'Web ini dirancang ramah untuk seluruh kalangan usia, termasuk lansia. Anda dapat mengganti tema Dark/Light Mode melalui tombol tema di navigasi atas, serta mengatur ukuran tulisan dengan tombol Perbesar/Perkecil Teks (A-, A, A+). Pengaturan akan tersimpan otomatis di browser Anda.', 'approved', 1),

('KB-07', 'super_admin', NULL, 'Dukungan Multi-Device & Orientasi Layar', 'aksesibilitas', 'hp, handphone, tablet, ipad, desktop, laptop, portrait, landscape, responsif',
 'JajanKu Bausasran dapat diakses dengan nyaman melalui Handphone, Tablet/iPad, dan Desktop baik pada orientasi portrait maupun landscape. Tata letak katalog dan navigasi menyesuaikan ukuran layar secara otomatis tanpa perlu menggeser layar ke samping.', 'approved', 1),

('KB-08', 'super_admin', NULL, 'Panduan Dashboard Admin UMKM', 'admin_umkm', 'admin umkm, login, dashboard, tambah produk, edit produk, hapus produk, foto, deskripsi, upload',
 'Pelaku UMKM yang sudah memiliki akun dapat masuk melalui halaman Login Admin. Di dalam Dashboard Admin UMKM, Anda dapat menambah, mengubah, dan menghapus produk milik usaha Anda sendiri (nama produk, kategori, harga, foto produk, deskripsi, dan lokasi produsen). Format foto yang didukung: JPG, PNG, atau WebP (maks. 2 MB).', 'approved', 1),

('KB-09', 'super_admin', NULL, 'Peran & Kendali Super Admin Kelurahan', 'super_admin', 'super admin, kelurahan, akun, nonaktif, daftar umkm, pantau, kendali',
 'Super Admin Kelurahan bertugas membuat dan mengelola akun Admin UMKM, memantau daftar UMKM beserta produk yang terdaftar, mengaktifkan/menonaktifkan akses akun Admin UMKM, serta mengelola Knowledge Base umum kelurahan. Menonaktifkan akun otomatis menyembunyikan produk UMKM tersebut dari katalog publik.', 'approved', 1),

('KB-10', 'super_admin', NULL, 'Kebijakan Privasi, Batasan Chatbot & Fallback', 'chatbot_kebijakan', 'privasi, data, nik, otp, alamat rumah, error, fallback, gemini, jam, layanan, buka',
 'Chatbot JajanKu Bausasran hanya menjawab berdasarkan Knowledge Base resmi yang aktif. Sebagian besar UMKM melayani pukul 07.00–20.00 WIB (cek jam masing-masing di Detail Produk). Jangan menuliskan data pribadi sensitif seperti NIK, OTP, kata sandi, atau alamat pribadi lengkap di dalam kolom chat.', 'approved', 1);

-- Knowledge Base Produk (KB-PRD-01 s.d. KB-PRD-15)
INSERT INTO `knowledge_entries` (`code`, `owner_role`, `umkm_id`, `title`, `category`, `keywords`, `content`, `verification_status`, `is_active`) VALUES
('KB-PRD-01', 'umkm_admin', 1,  'Wedang Uwuh Rempah Bausasran',       'katalog_produk', 'wedang uwuh, rempah, minuman, hangat, jahe, secang, warung mbah sari',
 'Wedang Uwuh Rempah Bausasran oleh Warung Mbah Sari (Kategori: Minuman). Harga: Rp12.000. Deskripsi: Minuman tradisional hangat dari jahe, kayu secang, cengkih, dan gula batu asli. Lokasi produsen: Jl. Dr. Sutomo Gg. I, RW 02, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Wedang Uwuh Rempah Bausasran".', 'approved', 1),
('KB-PRD-02', 'umkm_admin', 2,  'Es Dawet Ayu Pandan',                'katalog_produk', 'es dawet, dawet ayu, pandan, cendol, minuman, dingin, segar, dawet berkah bu tin',
 'Es Dawet Ayu Pandan oleh Dawet Berkah Bu Tin (Kategori: Minuman). Harga: Rp8.000. Deskripsi: Cendol pandan lembut dengan kuah santan segar dan sirup gula jawa kental. Lokasi produsen: Jl. Bausasran No. 14, RW 03, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Es Dawet Ayu Pandan".', 'approved', 1),
('KB-PRD-03', 'umkm_admin', 3,  'Jamu Kunir Asem Segar (250ml)',      'katalog_produk', 'jamu, kunir asem, kunyit, asam jawa, minuman, sehat, jamu sekar arum',
 'Jamu Kunir Asem Segar (250ml) oleh Jamu Sekar Arum (Kategori: Minuman). Harga: Rp10.000. Deskripsi: Racikan kunyit dan asam jawa alami tanpa bahan pengawet, cocok diminum dingin. Lokasi produsen: Gg. Mawar No. 5, RW 01, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Jamu Kunir Asem Segar (250ml)".', 'approved', 1),
('KB-PRD-04', 'umkm_admin', 4,  'Kopi Susu Gula Aren Lokal',          'katalog_produk', 'kopi, kopi susu, gula aren, robusta, minuman, kedai kopi sudut',
 'Kopi Susu Gula Aren Lokal oleh Kedai Kopi Sudut (Kategori: Minuman). Harga: Rp16.000. Deskripsi: Perpaduan espresso robusta pilihan, susu segar, dan manis legit gula aren. Lokasi produsen: Jl. Mataram Timur No. 8, RW 04, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Kopi Susu Gula Aren Lokal".', 'approved', 1),
('KB-PRD-05', 'umkm_admin', 5,  'Es Teh Tarik Cincau',                'katalog_produk', 'es teh, teh tarik, cincau, minuman, creamy, minuman segar mas dimas',
 'Es Teh Tarik Cincau oleh Minuman Segar Mas Dimas (Kategori: Minuman). Harga: Rp11.000. Deskripsi: Teh tarik creamy dengan topping cincau hitam kenyal yang menyegarkan. Lokasi produsen: Jl. Kemuning No. 22, RW 05, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Es Teh Tarik Cincau".', 'approved', 1),
('KB-PRD-06', 'umkm_admin', 6,  'Nasi Gudeg Krecek Komplit',          'katalog_produk', 'nasi gudeg, gudeg, krecek, telur pindang, makanan, dapur bu ratna',
 'Nasi Gudeg Krecek Komplit oleh Dapur Bu Ratna (Kategori: Makanan). Harga: Rp25.000. Deskripsi: Gudeg nangka manis gurih dengan sambal goreng krecek, telur pindang, dan areh. Lokasi produsen: Jl. Bausasran No. 31, RW 02, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Nasi Gudeg Krecek Komplit".', 'approved', 1),
('KB-PRD-07', 'umkm_admin', 7,  'Soto Ayam Kampung Kuah Bening',      'katalog_produk', 'soto, soto ayam, ayam kampung, kuah bening, makanan, warung soto pak joko',
 'Soto Ayam Kampung Kuah Bening oleh Warung Soto Pak Joko (Kategori: Makanan). Harga: Rp18.000. Deskripsi: Soto ayam kampung hangat dengan suwiran ayam, soun, tauge, dan koya gurih. Lokasi produsen: Jl. Dr. Sutomo Gg. III, RW 03, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Soto Ayam Kampung Kuah Bening".', 'approved', 1),
('KB-PRD-08', 'umkm_admin', 8,  'Nasi Bakar Ayam Kemangi',            'katalog_produk', 'nasi bakar, ayam kemangi, pedas, makanan, pawon mbok darti',
 'Nasi Bakar Ayam Kemangi oleh Pawon Mbok Darti (Kategori: Makanan). Harga: Rp20.000. Deskripsi: Nasi gurih dibungkus daun pisang berisi suwiran ayam pedas wangi daun kemangi. Lokasi produsen: Gg. Melati No. 9, RW 01, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Nasi Bakar Ayam Kemangi".', 'approved', 1),
('KB-PRD-09', 'umkm_admin', 9,  'Bakmi Jawa Goreng Tradisional',      'katalog_produk', 'bakmi, bakmi jawa, mie goreng, telur bebek, makanan, bakmi mbah mitro',
 'Bakmi Jawa Goreng Tradisional oleh Bakmi Mbah Mitro (Kategori: Makanan). Harga: Rp22.000. Deskripsi: Bakmi kuning goreng khas Jawa dengan ayam kampung, telur bebek, dan acar segar. Lokasi produsen: Jl. Mataram Timur No. 19, RW 04, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Bakmi Jawa Goreng Tradisional".', 'approved', 1),
('KB-PRD-10', 'umkm_admin', 10, 'Sega Pecel Madiun Pincuk',           'katalog_produk', 'pecel, sega pecel, madiun, bumbu kacang, rempeyek, makanan, warung pecel bu wati',
 'Sega Pecel Madiun Pincuk oleh Warung Pecel Bu Wati (Kategori: Makanan). Harga: Rp14.000. Deskripsi: Sayuran rebus segar disiram bumbu kacang pedas manis lengkap dengan rempeyek. Lokasi produsen: Jl. Kemuning No. 7, RW 05, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Sega Pecel Madiun Pincuk".', 'approved', 1),
('KB-PRD-11', 'umkm_admin', 11, 'Klepon Pandan Gula Jawa (Isi 6)',    'katalog_produk', 'klepon, pandan, gula jawa, jajan pasar, jajanan, kue tradisional, jajan pasar bu yanti',
 'Klepon Pandan Gula Jawa (Isi 6) oleh Jajan Pasar Bu Yanti (Kategori: Jajanan). Harga: Rp10.000. Deskripsi: Kue ketan pandan lembut berisi gula jawa lumer bertabur kelapa parut kukus. Lokasi produsen: Jl. Bausasran No. 4, RW 01, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Klepon Pandan Gula Jawa (Isi 6)".', 'approved', 1),
('KB-PRD-12', 'umkm_admin', 12, 'Lumpia Sayur Goreng Renyah (Isi 5)', 'katalog_produk', 'lumpia, lumpia sayur, rebung, gorengan, jajanan, lumpia enak bausasran',
 'Lumpia Sayur Goreng Renyah (Isi 5) oleh Lumpia Enak Bausasran (Kategori: Jajanan). Harga: Rp15.000. Deskripsi: Lumpia goreng kulit renyah isi rebung manis, wortel, dan ayam cincang. Lokasi produsen: Jl. Dr. Sutomo Gg. II, RW 02, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Lumpia Sayur Goreng Renyah (Isi 5)".', 'approved', 1),
('KB-PRD-13', 'umkm_admin', 13, 'Risoles Mayo Smoked Beef (Isi 4)',   'katalog_produk', 'risoles, risol, mayo, smoked beef, keju, jajanan, snack rumah mbak rina',
 'Risoles Mayo Smoked Beef (Isi 4) oleh Snack Rumah Mbak Rina (Kategori: Jajanan). Harga: Rp18.000. Deskripsi: Risoles crispy isi smoked beef, telur rebus, keju, dan saus mayones gurih. Lokasi produsen: Gg. Kenanga No. 11, RW 03, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Risoles Mayo Smoked Beef (Isi 4)".', 'approved', 1),
('KB-PRD-14', 'umkm_admin', 14, 'Arems-Arems Ayam Spesial (Isi 3)',   'katalog_produk', 'arem-arem, arems-arems, lontong, ayam, jajanan, dapur kue bu lestari',
 'Arems-Arems Ayam Spesial (Isi 3) oleh Dapur Kue Bu Lestari (Kategori: Jajanan). Harga: Rp12.000. Deskripsi: Lontong isi tumisan ayam dan wortel gurih, dibungkus daun pisang higienis. Lokasi produsen: Jl. Mataram Timur No. 27, RW 04, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Arems-Arems Ayam Spesial (Isi 3)".', 'approved', 1),
('KB-PRD-15', 'umkm_admin', 15, 'Kue Nagasari Pisang Raja (Isi 4)',   'katalog_produk', 'nagasari, kue basah, pisang raja, jajanan, jajan tradisional pak hadi',
 'Kue Nagasari Pisang Raja (Isi 4) oleh Jajan Tradisional Pak Hadi (Kategori: Jajanan). Harga: Rp9.000. Deskripsi: Kue basah berbahan tepung beras dan santan dengan isian pisang raja manis. Lokasi produsen: Jl. Kemuning No. 15, RW 05, Bausasran. Pemesanan melalui tombol Pesan lewat WA dengan pesan otomatis: "Halo, saya mau pesan Kue Nagasari Pisang Raja (Isi 4)".', 'approved', 1),
-- Contoh 1 pengajuan KB dari Admin UMKM yang menunggu verifikasi Super Admin
('KB-UMKM-01', 'umkm_admin', 5, 'Paket Es Teh Tarik Acara RT/Arisan', 'katalog_produk', 'paket, arisan, acara, es teh tarik, mas dimas, pesan banyak',
 'Minuman Segar Mas Dimas menerima pesanan partai kecil minimal 20 cup Es Teh Tarik Cincau untuk arisan atau pengajian kampung dengan konfirmasi H-1 lewat WhatsApp.', 'pending', 0);

-- Contoh log chatbot awal
INSERT INTO `chatbot_logs` (`question`, `matched_kb_code`, `mode`) VALUES
('Bagaimana cara pesan produk lewat WhatsApp?', 'KB-04', 'local_kb'),
('Rekomendasi minuman tradisional hangat', 'KB-PRD-01', 'local_kb'),
('Di mana lokasi Kantor Kelurahan Bausasran?', 'KB-01', 'local_kb');
