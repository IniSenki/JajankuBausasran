<?php
/**
 * Pelacak Klik Tombol WA & Redirect Aman ke https://wa.me/
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$pdo = get_db();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('
    SELECT p.id, p.name, p.is_available, m.whatsapp_number
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE p.id = :id AND u.is_active = 1
    LIMIT 1
');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('warning', 'Produk yang ingin dipesan tidak ditemukan atau sedang tidak aktif.');
    redirect('catalog.php');
}

$waUrl = wa_direct_url((string) $row['whatsapp_number'], (string) $row['name']);
if (!$waUrl) {
    set_flash('warning', 'Kontak WhatsApp penjual sedang diperbarui. Silakan hubungi pengelola Kelurahan Bausasran.');
    redirect('product.php?id=' . $id);
}

// Tambah counter klik WA secara atomik
$upd = $pdo->prepare('UPDATE products SET wa_clicks = wa_clicks + 1 WHERE id = :id');
$upd->execute([':id' => $id]);

header('Location: ' . $waUrl);
exit;
