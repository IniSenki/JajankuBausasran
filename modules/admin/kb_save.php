<?php
/**
 * Tambah / Edit Entri Knowledge Base oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$id = (int) ($_POST['id'] ?? 0);
$title = trim((string) ($_POST['title'] ?? ''));
$category = trim((string) ($_POST['category'] ?? 'profil_kelurahan'));
$keywords = trim((string) ($_POST['keywords'] ?? ''));
$content = trim((string) ($_POST['content'] ?? ''));
$isActive = isset($_POST['is_active']) ? 1 : 0;

if (!array_key_exists($category, kb_category_labels())) {
    set_flash('danger', 'Kategori Knowledge Base tidak valid.');
    redirect('modules/admin/dashboard.php?tab=kb');
}
if ($title === '' || $keywords === '' || $content === '') {
    set_flash('danger', 'Judul, kata kunci, dan isi Knowledge Base wajib diisi.');
    redirect('modules/admin/dashboard.php?tab=kb');
}

$pdo = get_db();

if ($id > 0) {
    $stmt = $pdo->prepare("
        UPDATE knowledge_entries
        SET title = :title, category = :category, keywords = :keywords, content = :content,
            is_active = :active, verification_status = 'approved'
        WHERE id = :id
    ");
    $stmt->execute([
        ':title' => $title,
        ':category' => $category,
        ':keywords' => $keywords,
        ':content' => $content,
        ':active' => $isActive,
        ':id' => $id,
    ]);
    set_flash('success', 'Entri Knowledge Base "' . $title . '" berhasil diperbarui.');
} else {
    $code = 'KB-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $stmt = $pdo->prepare("
        INSERT INTO knowledge_entries (code, owner_role, umkm_id, title, category, keywords, content, verification_status, is_active)
        VALUES (:code, 'super_admin', NULL, :title, :category, :keywords, :content, 'approved', :active)
    ");
    $stmt->execute([
        ':code' => $code,
        ':title' => $title,
        ':category' => $category,
        ':keywords' => $keywords,
        ':content' => $content,
        ':active' => $isActive,
    ]);
    set_flash('success', 'Entri Knowledge Base "' . $title . '" berhasil ditambahkan.');
}

redirect('modules/admin/dashboard.php?tab=kb');
