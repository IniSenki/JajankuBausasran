<?php
/**
 * Logout Aman (POST dengan CSRF) — JajanKu Bausasran
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('danger', 'Permintaan keluar tidak valid.');
        redirect('index.php');
    }
    logout_user();
    start_secure_session();
    set_flash('success', 'Anda telah keluar dari portal admin.');
    redirect('login.php');
}

redirect('index.php');
