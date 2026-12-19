<?php
/**
 * Helper Umum & Ikon SVG Lokal — JajanKu Bausasran
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) (app_config()['app_url'] ?? '/JajanKuBausasran'), '/');
    if ($path === '') {
        return $base;
    }
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
        $path = base_url($path);
        if ($path === '') {
            $path = '/';
        }
    }
    header('Location: ' . $path);
    exit;
}

function set_flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

function format_rp(int|float|string $amount): string
{
    return 'Rp' . number_format((float) $amount, 0, ',', '.');
}

function is_valid_wa(string $number): bool
{
    return (bool) preg_match('/^628[0-9]{7,12}$/', $number);
}

function normalize_wa(string $number): string
{
    $digits = preg_replace('/\D+/', '', $number) ?? '';
    if (str_starts_with($digits, '08')) {
        $digits = '62' . substr($digits, 1);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '62' . $digits;
    }
    return $digits;
}

function wa_message_text(string $productName): string
{
    return 'Halo, saya mau pesan ' . $productName;
}

function wa_direct_url(string $waNumber, string $productName): ?string
{
    $clean = normalize_wa($waNumber);
    if (!is_valid_wa($clean)) {
        return null;
    }
    return 'https://wa.me/' . $clean . '?text=' . rawurlencode(wa_message_text($productName));
}

function category_labels(): array
{
    return [
        'minuman' => 'Minuman',
        'makanan' => 'Makanan',
        'jajanan' => 'Jajanan',
    ];
}

function category_label(string $key): string
{
    return category_labels()[$key] ?? ucfirst($key);
}

function kb_category_labels(): array
{
    return [
        'profil_kelurahan' => 'Profil Kelurahan',
        'katalog_produk' => 'Katalog Produk',
        'pemesanan' => 'Pemesanan WA',
        'aksesibilitas' => 'Aksesibilitas',
        'admin_umkm' => 'Admin UMKM',
        'super_admin' => 'Super Admin',
        'chatbot_kebijakan' => 'Kebijakan Chatbot',
    ];
}

function kb_category_label(string $key): string
{
    return kb_category_labels()[$key] ?? $key;
}

function product_image_url(?string $photoUrl): string
{
    $clean = trim((string) $photoUrl);
    if ($clean === '') {
        return base_url('assets/img/placeholder.svg');
    }
    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
        return $clean;
    }
    $localPath = dirname(__DIR__) . '/' . ltrim($clean, '/');
    if (is_file($localPath)) {
        return base_url($clean);
    }
    return base_url('assets/img/placeholder.svg');
}

function umkm_photo_category_labels(): array
{
    return [
        'tempat_usaha' => 'Tempat Usaha',
        'pemilik' => 'Foto Pemilik',
        'galeri' => 'Galeri / Suasana',
    ];
}

function umkm_photo_category_label(string $key): string
{
    return umkm_photo_category_labels()[$key] ?? ucfirst($key);
}

/**
 * Validasi & simpan upload gambar (JPG/PNG/WebP, maks 2 MB) ke subfolder assets/uploads/{$subDir}
 * Mengembalikan array ['ok' => bool, 'path' => ?string, 'error' => ?string]
 */
function handle_image_upload(array $file, string $subDir = 'products', string $prefix = 'prd_'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => null, 'error' => 'Gagal mengunggah foto. Silakan coba lagi.'];
    }

    $maxBytes = (int) (app_config()['upload_max_bytes'] ?? (2 * 1024 * 1024));
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'path' => null, 'error' => 'Ukuran foto maksimal 2 MB.'];
    }

    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'path' => null, 'error' => 'Berkas unggahan tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'path' => null, 'error' => 'Format foto harus JPG, PNG, atau WebP.'];
    }

    $safeDir = trim($subDir, "/\\");
    $uploadDir = dirname(__DIR__) . '/assets/uploads/' . $safeDir;
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'path' => null, 'error' => 'Folder unggahan tidak dapat dibuat di server.'];
    }

    $filename = $prefix . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $dest = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'path' => null, 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'path' => 'assets/uploads/' . $safeDir . '/' . $filename, 'error' => null];
}

function handle_product_upload(array $file): array
{
    return handle_image_upload($file, 'products', 'prd_');
}

function build_query_url(string $basePath, array $params, array $overrides = []): string
{
    $merged = array_merge($params, $overrides);
    $filtered = array_filter($merged, static fn ($v) => $v !== null && $v !== '');
    $qs = http_build_query($filtered);
    return base_url($basePath) . ($qs !== '' ? '?' . $qs : '');
}

function render_pagination(int $page, int $totalPages, string $basePath, array $params, string $pageKey = 'page', string $anchor = ''): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $hash = $anchor !== '' ? '#' . ltrim($anchor, '#') : '';
    $html = '<nav class="pagination" aria-label="Navigasi halaman">';

    $prevUrl = build_query_url($basePath, $params, [$pageKey => max(1, $page - 1)]) . $hash;
    $html .= '<a class="page-link ' . ($page <= 1 ? 'disabled' : '') . '" href="' . e($prevUrl) . '" aria-label="Halaman sebelumnya">' . icon('chevron_left', 'icon-sm') . '</a>';

    for ($i = 1; $i <= $totalPages; $i++) {
        $url = build_query_url($basePath, $params, [$pageKey => $i]) . $hash;
        $cls = $i === $page ? 'page-link active' : 'page-link';
        $aria = $i === $page ? ' aria-current="page"' : '';
        $html .= '<a class="' . $cls . '" href="' . e($url) . '"' . $aria . '>' . $i . '</a>';
    }

    $nextUrl = build_query_url($basePath, $params, [$pageKey => min($totalPages, $page + 1)]) . $hash;
    $html .= '<a class="page-link ' . ($page >= $totalPages ? 'disabled' : '') . '" href="' . e($nextUrl) . '" aria-label="Halaman berikutnya">' . icon('chevron_right', 'icon-sm') . '</a>';

    $html .= '</nav>';
    return $html;
}

/**
 * Helper ikon SVG inline (0 ketergantungan font CDN, tajam di semua mode)
 */
function icon(string $name, string $class = 'icon-md', string $extraAttrs = ''): string
{
    $paths = [
        'storefront' => '<path d="M3 9.5L4.5 4h15L21 9.5M3 9.5a2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 005 0 2.5 2.5 0 003 0M5 12v8h14v-8M10 20v-5h4v5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'smart_toy' => '<rect x="4" y="8" width="16" height="12" rx="3" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 4v4M9 14h.01M15 14h.01M2 13h2M20 13h2M9 17h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'admin' => '<path d="M12 3l8 4v5c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V7l8-4z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/><circle cx="12" cy="10" r="2.2" stroke="currentColor" stroke-width="2" fill="none"/><path d="M8.5 16c.8-1.6 2-2.5 3.5-2.5s2.7.9 3.5 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'sun' => '<circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'search' => '<circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2" fill="none"/><path d="M20 20l-4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'search_off' => '<circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2" fill="none"/><path d="M20 20l-4-4M8.5 8.5l5 5M13.5 8.5l-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'chat' => '<path d="M21 12a8.5 8.5 0 01-8.5 8.5c-1.5 0-3-.4-4.2-1.1L3 21l1.6-4.8A8.5 8.5 0 1121 12z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/><path d="M8.5 11.5h7M8.5 14.5h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'location' => '<path d="M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="2" fill="none"/>',
        'arrow_down' => '<path d="M12 5v14M6 13l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'arrow_back' => '<path d="M19 12H5M11 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'chevron_right' => '<path d="M9 6l6 6-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'chevron_left' => '<path d="M15 6l-6 6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'verified' => '<path d="M12 3l2.4 1.8 3-.2.9 2.9 2.4 1.8-.9 2.9.9 2.9-2.4 1.8-.9 2.9-3-.2L12 21l-2.4-1.8-3 .2-.9-2.9L3.3 15l.9-2.9-.9-2.9 2.4-1.8.9-2.9 3 .2L12 3z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" fill="none"/><path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'cafe' => '<path d="M4 8h12v6a5 5 0 01-5 5H9a5 5 0 01-5-5V8zM16 9h2a2.5 2.5 0 010 5h-2M6 21h9M8 4v2M12 4v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'restaurant' => '<path d="M7 3v7a2 2 0 002 2v9M5 3v4M9 3v4M17 3c-1.5 2-2 4.5-2 7v11M17 3v18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'bakery' => '<path d="M4 15c0-4 3.6-7 8-7s8 3 8 7v2H4v-2zM9 9.5L8 17M15 9.5l1 7.5M12 8v9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'check_circle' => '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" fill="none"/><path d="M8.5 12.2l2.3 2.3 4.8-4.8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'error' => '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 8v4.5M12 16h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'info' => '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 11v5M12 8h.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'shield_lock' => '<path d="M12 3l8 4v5c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V7l8-4z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/><rect x="9.5" y="11" width="5" height="4" rx="1" stroke="currentColor" stroke-width="1.8" fill="none"/><path d="M10.5 11V9.5a1.5 1.5 0 013 0V11" stroke="currentColor" stroke-width="1.8" fill="none"/>',
        'send' => '<path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 016.5 3H20v16H6.5A2.5 2.5 0 004 21.5V5.5zM6.5 15H20" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/>',
        'spark' => '<path d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2L12 3z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/>',
        'eye' => '<path d="M2 12s3.8-6.5 10-6.5S22 12 22 12s-3.8 6.5-10 6.5S2 12 2 12z" stroke="currentColor" stroke-width="2" fill="none"/><circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="2" fill="none"/>',
        'eye_off' => '<path d="M3 3l18 18M10.6 10.6A2.5 2.5 0 0013.4 13.4M9.9 5.7A10 10 0 0112 5.5c6.2 0 10 6.5 10 6.5a17 17 0 01-3.1 3.9M6.2 6.2A17 17 0 002 12s3.8 6.5 10 6.5c1.6 0 3.1-.4 4.4-1" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'logout' => '<path d="M15 4h3a2 2 0 012 2v12a2 2 0 01-2 2h-3M10 17l5-5-5-5M15 12H4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'plus' => '<path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'edit' => '<path d="M4 20h4l10.5-10.5a2 2 0 00-2.8-2.8L5.2 17.2 4 20zM13.5 6.5l4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'bank' => '<path d="M3 10l9-6 9 6M4 10h16M6 10v8M10 10v8M14 10v8M18 10v8M3 20h18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'user_plus' => '<circle cx="9" cy="8" r="3.5" stroke="currentColor" stroke-width="2" fill="none"/><path d="M3 19c0-3 2.7-5 6-5s6 2 6 5M19 8v6M16 11h6" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'clock' => '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
        'key' => '<circle cx="8" cy="12" r="4" stroke="currentColor" stroke-width="2" fill="none"/><path d="M12 12h9M18 12v3M21 12v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/>',
        'folder' => '<path d="M3 7a2 2 0 012-2h5l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" fill="none"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2" fill="none"/><rect x="14" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2" fill="none"/><rect x="3" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2" fill="none"/><rect x="14" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="2" fill="none"/>',
        'toggle_on' => '<rect x="2" y="7" width="20" height="10" rx="5" fill="currentColor" opacity="0.25"/><rect x="2" y="7" width="20" height="10" rx="5" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="17" cy="12" r="3.2" fill="currentColor"/>',
        'toggle_off' => '<rect x="2" y="7" width="20" height="10" rx="5" stroke="currentColor" stroke-width="1.8" fill="none"/><circle cx="7" cy="12" r="3.2" fill="currentColor"/>',
        'history' => '<path d="M3 12a9 9 0 103-6.7L3 8M3 3v5h5M12 7v5l3 2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
    ];

    $inner = $paths[$name] ?? $paths['info'];
    return sprintf(
        '<svg class="icon %s" viewBox="0 0 24 24" aria-hidden="true" %s>%s</svg>',
        e($class),
        $extraAttrs,
        $inner
    );
}
