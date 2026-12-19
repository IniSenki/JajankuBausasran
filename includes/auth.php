<?php
/**
 * Autentikasi, Otorisasi Peran & Proteksi CSRF — JajanKu Bausasran
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);

    session_name('JAJANKU_SESSID');
    session_start();
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    start_secure_session();
    $saved = $_SESSION['_csrf_token'] ?? '';
    return is_string($token) && $saved !== '' && hash_equals($saved, $token);
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Metode permintaan tidak diizinkan.');
    }
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!verify_csrf($token)) {
        http_response_code(403);
        set_flash('danger', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan ulangi kembali.');
        $ref = $_SERVER['HTTP_REFERER'] ?? base_url('index.php');
        header('Location: ' . $ref);
        exit;
    }
}

/**
 * Ambil data user login terkini dari DB (memastikan status is_active selalu up-to-date).
 */
function current_user(): ?array
{
    start_secure_session();
    $uid = $_SESSION['user_id'] ?? null;
    if (!$uid) {
        return null;
    }

    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('
        SELECT u.id, u.name, u.email, u.role, u.is_active,
               p.id AS umkm_id, p.umkm_code, p.umkm_name, p.whatsapp_number,
               p.producer_location, p.rw_area, p.operating_hours
        FROM users u
        LEFT JOIN umkm_profiles p ON p.user_id = u.id
        WHERE u.id = :id
        LIMIT 1
    ');
    $stmt->execute([':id' => (int) $uid]);
    $user = $stmt->fetch() ?: null;

    // Jika akun dihapus atau dinonaktifkan Super Admin, paksa keluar
    if (!$user || (int) $user['is_active'] !== 1) {
        $_SESSION = [];
        session_regenerate_id(true);
        $cached = null;
        return null;
    }

    $cached = $user;
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php');
    }
    return $user;
}

function render_forbidden(string $message = 'Anda tidak memiliki hak akses untuk membuka halaman ini.'): never
{
    http_response_code(403);
    $pageTitle = '403 — Akses Ditolak';
    $activeNav = '';
    require __DIR__ . '/header.php';
    echo '<main class="main-content container section"><div class="empty-state" style="max-width:560px;margin:2rem auto;">';
    echo icon('shield_lock', 'icon-xl t-error');
    echo '<h1 class="t-headline-md">Akses Ditolak (403)</h1>';
    echo '<p class="t-body-md t-muted">' . e($message) . '</p>';
    echo '<div class="flex flex-wrap gap-sm justify-center mt-sm">';
    echo '<a href="' . e(base_url('index.php')) . '" class="btn btn-primary">Kembali ke Katalog</a>';
    echo '<a href="' . e(base_url('login.php')) . '" class="btn btn-outline">Halaman Login</a>';
    echo '</div></div></main>';
    require __DIR__ . '/footer.php';
    exit;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        render_forbidden('Peran akun Anda tidak diizinkan mengakses halaman atau tindakan ini.');
    }
    return $user;
}

function dashboard_url_for_role(string $role): string
{
    return $role === 'super_admin'
        ? base_url('modules/admin/dashboard.php')
        : base_url('modules/umkm/dashboard.php');
}

/**
 * Proses login aman dengan password_verify dan session_regenerate_id
 * Mengembalikan ['ok' => bool, 'user' => ?array, 'error' => ?string]
 */
function attempt_login(string $email, string $password): array
{
    start_secure_session();
    $email = trim(strtolower($email));

    if ($email === '' || $password === '') {
        return ['ok' => false, 'user' => null, 'error' => 'Mohon lengkapi email dan kata sandi Anda.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'user' => null, 'error' => 'Format alamat email tidak valid.'];
    }

    $pdo = get_db();
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, is_active FROM users WHERE LOWER(email) = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        return ['ok' => false, 'user' => null, 'error' => 'Email atau kata sandi tidak sesuai. Silakan periksa kembali.'];
    }

    if ((int) $row['is_active'] !== 1) {
        return [
            'ok' => false,
            'user' => null,
            'error' => 'Akun UMKM Anda sedang dinonaktifkan. Silakan hubungi pengelola Kelurahan Bausasran.',
        ];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['user_role'] = $row['role'];
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));

    return ['ok' => true, 'user' => $row, 'error' => null];
}

function logout_user(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
