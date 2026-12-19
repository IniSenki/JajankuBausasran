<?php
/**
 * Konfigurasi Lingkungan — JajanKu Bausasran
 *
 * - Untuk XAMPP lokal: salin file ini menjadi config/env.php dan sesuaikan jika perlu.
 * - Untuk Railway (Docker): config/env.php diabaikan oleh .gitignore, sehingga aplikasi
 *   otomatis memakai file ini dan membaca Environment Variables dari dashboard Railway.
 */

$envOr = static function (array $keys, string $default = ''): string {
    foreach ($keys as $key) {
        $val = getenv($key);
        if ($val !== false) {
            return (string) $val;
        }
    }
    return $default;
};

// Deteksi apakah sedang berjalan di lingkungan cloud / Railway
$isRailway = getenv('RAILWAY_ENVIRONMENT') !== false
    || getenv('RAILWAY_PROJECT_ID') !== false
    || getenv('MYSQLHOST') !== false
    || getenv('MYSQL_URL') !== false
    || getenv('DATABASE_URL') !== false;

// Fallback parsing dari MYSQL_URL / DATABASE_URL bila variabel terpisah belum di-set
$dbUrlParts = [];
$rawDbUrl = $envOr(['MYSQL_URL', 'DATABASE_URL'], '');
if ($rawDbUrl !== '') {
    $parsed = parse_url($rawDbUrl);
    if (is_array($parsed)) {
        $dbUrlParts = [
            'host' => (string) ($parsed['host'] ?? ''),
            'port' => isset($parsed['port']) ? (string) $parsed['port'] : '',
            'name' => isset($parsed['path']) ? ltrim((string) $parsed['path'], '/') : '',
            'user' => isset($parsed['user']) ? rawurldecode((string) $parsed['user']) : '',
            'pass' => isset($parsed['pass']) ? rawurldecode((string) $parsed['pass']) : '',
        ];
    }
}

$defaultAppUrl = $isRailway ? '' : '/JajanKuBausasran';
$appDebugRaw = strtolower($envOr(['APP_DEBUG'], 'false'));

return [
    'app_name' => $envOr(['APP_NAME'], 'JajanKu Bausasran'),
    'app_url' => $envOr(['APP_URL'], $defaultAppUrl),
    'app_debug' => in_array($appDebugRaw, ['1', 'true', 'yes', 'on'], true),

    'db' => [
        'host' => $envOr(['MYSQLHOST', 'MYSQL_HOST', 'DB_HOST'], $dbUrlParts['host'] ?? '127.0.0.1'),
        'port' => $envOr(['MYSQLPORT', 'MYSQL_PORT', 'DB_PORT'], $dbUrlParts['port'] ?? '3306'),
        'name' => $envOr(['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_NAME'], $dbUrlParts['name'] ?? 'jajanku_bausasran'),
        'user' => $envOr(['MYSQLUSER', 'MYSQL_USER', 'DB_USER'], $dbUrlParts['user'] ?? 'root'),
        'pass' => $envOr(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'DB_PASS'], $dbUrlParts['pass'] ?? ''),
        'charset' => 'utf8mb4',
    ],

    // Isi GEMINI_API_KEY di Variables Railway (atau config/env.php lokal)
    // untuk mengaktifkan Mode AI Grounded di Chatbot & Studio Poster.
    'gemini_api_key' => $envOr(['GEMINI_API_KEY'], ''),
    'gemini_model' => $envOr(['GEMINI_MODEL'], 'gemini-2.5-flash'),

    // Batas upload foto produk & galeri usaha (byte) = 2 MB
    'upload_max_bytes' => 2 * 1024 * 1024,
];
