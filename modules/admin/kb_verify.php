<?php
/**
 * Verifikasi (Setujui / Tolak) Pengajuan Knowledge Base UMKM oleh Super Admin
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_role('super_admin');
require_post_csrf();

$id = (int) ($_POST['id'] ?? 0);
$action = trim((string) ($_POST['action'] ?? ''));

if (!in_array($action, ['approve', 'reject'], true)) {
    set_flash('danger', 'Tindakan verifikasi tidak valid.');
    redirect('modules/admin/dashboard.php?tab=kb');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, title FROM knowledge_entries WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Entri Knowledge Base tidak ditemukan.');
    redirect('modules/admin/dashboard.php?tab=kb');
}

if ($action === 'approve') {
    $upd = $pdo->prepare("UPDATE knowledge_entries SET verification_status = 'approved', is_active = 1 WHERE id = :id");
    $upd->execute([':id' => $id]);
    set_flash('success', 'Pengajuan KB "' . $row['title'] . '" disetujui dan langsung aktif di Chatbot.');
} else {
    $upd = $pdo->prepare("UPDATE knowledge_entries SET verification_status = 'rejected', is_active = 0 WHERE id = :id");
    $upd->execute([':id' => $id]);
    set_flash('warning', 'Pengajuan KB "' . $row['title'] . '" ditolak.');
}

redirect('modules/admin/dashboard.php?tab=kb');
