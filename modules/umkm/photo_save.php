<?php
/**
 * Upload Foto Tempat Usaha / Pemilik / Galeri oleh Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$returnTab = trim((string) ($_POST['return_tab'] ?? 'profil'));
if (!in_array($returnTab, ['profil', 'poster'], true)) {
    $returnTab = 'profil';
}
$redirectUrl = 'modules/umkm/dashboard.php?tab=' . $returnTab;

if ($umkmId <= 0) {
    set_flash('danger', 'Profil UMKM tidak ditemukan.');
    redirect($redirectUrl);
}

$label = trim((string) ($_POST['label'] ?? ''));
if (mb_strlen($label) > 100) {
    $label = mb_substr($label, 0, 100);
}

$category = trim((string) ($_POST['category'] ?? 'tempat_usaha'));
if (!array_key_exists($category, umkm_photo_category_labels())) {
    set_flash('danger', 'Kategori foto tidak valid.');
    redirect($redirectUrl);
}

$file = $_FILES['photo'] ?? [];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    set_flash('danger', 'Silakan pilih file foto terlebih dahulu (JPG, PNG, atau WebP, maks. 2 MB).');
    redirect($redirectUrl);
}

$upload = handle_image_upload($file, 'umkm', 'gal_');
if (!$upload['ok'] || empty($upload['path'])) {
    set_flash('danger', $upload['error'] ?? 'Gagal mengunggah foto galeri.');
    redirect($redirectUrl);
}

$pdo = get_db();
$stmt = $pdo->prepare('
    INSERT INTO umkm_photos (umkm_id, label, category, photo_url)
    VALUES (:umkm_id, :label, :category, :photo_url)
');
$stmt->execute([
    ':umkm_id' => $umkmId,
    ':label' => $label !== '' ? $label : null,
    ':category' => $category,
    ':photo_url' => $upload['path'],
]);

set_flash('success', 'Foto ' . umkm_photo_category_label($category) . ' berhasil ditambahkan ke galeri usaha.');
redirect($redirectUrl);
