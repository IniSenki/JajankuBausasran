<?php
/**
 * Simpan (Tambah / Ubah) Produk Milik Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$id = (int) ($_POST['id'] ?? 0);
$name = trim((string) ($_POST['name'] ?? ''));
$category = trim((string) ($_POST['category'] ?? ''));
$price = (int) ($_POST['price'] ?? 0);
$description = trim((string) ($_POST['description'] ?? ''));
$locationOverride = trim((string) ($_POST['location_override'] ?? ''));
$isAvailable = isset($_POST['is_available']) ? 1 : 0;

if (mb_strlen($name) < 3 || mb_strlen($name) > 140) {
    set_flash('danger', 'Nama produk wajib diisi antara 3 hingga 140 karakter.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}
if (!in_array($category, ['minuman', 'makanan', 'jajanan'], true)) {
    set_flash('danger', 'Kategori produk tidak valid.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}
if ($price < 500 || $price > 50000000) {
    set_flash('danger', 'Harga produk harus antara Rp500 dan Rp50.000.000.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}
if (mb_strlen($description) < 10) {
    set_flash('danger', 'Deskripsi produk minimal 10 karakter agar informatif bagi pembeli.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}

// Upload foto (opsional)
$upload = handle_product_upload($_FILES['photo'] ?? []);
if (!$upload['ok']) {
    set_flash('danger', $upload['error'] ?? 'Gagal mengunggah foto.');
    redirect('modules/umkm/dashboard.php?tab=produk');
}

$pdo = get_db();

if ($id > 0) {
    // Pastikan produk benar-benar milik UMKM login
    $stmtChk = $pdo->prepare('SELECT id, umkm_id, photo_url FROM products WHERE id = :id LIMIT 1');
    $stmtChk->execute([':id' => $id]);
    $existing = $stmtChk->fetch();
    if (!$existing) {
        set_flash('danger', 'Produk tidak ditemukan.');
        redirect('modules/umkm/dashboard.php?tab=produk');
    }
    if ((int) $existing['umkm_id'] !== $umkmId) {
        render_forbidden('Anda tidak diperbolehkan mengubah produk milik UMKM lain.');
    }

    $photoUrl = $upload['path'] ?: $existing['photo_url'];
    $stmtUpd = $pdo->prepare('
        UPDATE products
        SET name = :name, category = :category, price = :price, photo_url = :photo_url,
            description = :description, location_override = :loc, is_available = :avail
        WHERE id = :id AND umkm_id = :umkm_id
    ');
    $stmtUpd->execute([
        ':name' => $name,
        ':category' => $category,
        ':price' => $price,
        ':photo_url' => $photoUrl,
        ':description' => $description,
        ':loc' => $locationOverride !== '' ? $locationOverride : null,
        ':avail' => $isAvailable,
        ':id' => $id,
        ':umkm_id' => $umkmId,
    ]);
    set_flash('success', 'Perubahan produk "' . $name . '" berhasil disimpan.');
} else {
    $photoUrl = $upload['path'] ?: 'assets/img/placeholder.svg';
    $stmtIns = $pdo->prepare('
        INSERT INTO products (umkm_id, name, category, price, photo_url, description, location_override, is_available)
        VALUES (:umkm_id, :name, :category, :price, :photo_url, :description, :loc, :avail)
    ');
    $stmtIns->execute([
        ':umkm_id' => $umkmId,
        ':name' => $name,
        ':category' => $category,
        ':price' => $price,
        ':photo_url' => $photoUrl,
        ':description' => $description,
        ':loc' => $locationOverride !== '' ? $locationOverride : null,
        ':avail' => $isAvailable,
    ]);
    set_flash('success', 'Produk baru "' . $name . '" berhasil ditambahkan ke katalog.');
}

redirect('modules/umkm/dashboard.php?tab=produk');
