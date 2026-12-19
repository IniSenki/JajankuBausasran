<?php
/**
 * Simpan Perubahan Profil Usaha oleh Admin UMKM
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('umkm_admin');
require_post_csrf();

$umkmId = (int) ($user['umkm_id'] ?? 0);
$umkmName = trim((string) ($_POST['umkm_name'] ?? ''));
$ownerName = trim((string) ($_POST['owner_name'] ?? ''));
$waRaw = trim((string) ($_POST['whatsapp_number'] ?? ''));
$waClean = normalize_wa($waRaw);
$rwArea = trim((string) ($_POST['rw_area'] ?? ''));
$hours = trim((string) ($_POST['operating_hours'] ?? ''));
$location = trim((string) ($_POST['producer_location'] ?? ''));

if ($umkmName === '' || $ownerName === '' || $location === '' || $hours === '') {
    set_flash('danger', 'Nama usaha, nama pengelola, jam operasional, dan alamat wajib diisi.');
    redirect('modules/umkm/dashboard.php?tab=profil');
}
if (!is_valid_wa($waClean)) {
    set_flash('danger', 'Nomor WhatsApp tidak valid. Gunakan format angka Indonesia (contoh: 6281200001001).');
    redirect('modules/umkm/dashboard.php?tab=profil');
}

$pdo = get_db();
$pdo->beginTransaction();
try {
    $stmtU = $pdo->prepare('UPDATE users SET name = :name WHERE id = :id');
    $stmtU->execute([':name' => $ownerName, ':id' => (int) $user['id']]);

    $stmtP = $pdo->prepare('
        UPDATE umkm_profiles
        SET umkm_name = :umkm_name, whatsapp_number = :wa, producer_location = :loc,
            rw_area = :rw, operating_hours = :hours
        WHERE id = :umkm_id AND user_id = :uid
    ');
    $stmtP->execute([
        ':umkm_name' => $umkmName,
        ':wa' => $waClean,
        ':loc' => $location,
        ':rw' => $rwArea !== '' ? $rwArea : null,
        ':hours' => $hours,
        ':umkm_id' => $umkmId,
        ':uid' => (int) $user['id'],
    ]);
    $pdo->commit();
    set_flash('success', 'Profil usaha berhasil diperbarui.');
} catch (Throwable) {
    $pdo->rollBack();
    set_flash('danger', 'Terjadi kesalahan saat menyimpan profil usaha.');
}

redirect('modules/umkm/dashboard.php?tab=profil');
