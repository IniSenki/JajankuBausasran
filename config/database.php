<?php
/**
 * Koneksi Database PDO Singleton — JajanKu Bausasran
 * Menggunakan konfigurasi dari config/env.php
 */

declare(strict_types=1);

function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $envFile = __DIR__ . '/env.php';
        if (!is_file($envFile)) {
            $envFile = __DIR__ . '/env.example.php';
        }
        $config = require $envFile;
    }
    return $config;
}

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $db = app_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset']
    );

    try {
        $pdo = new PDO($dsn, $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        if (!empty(app_config()['app_debug'])) {
            die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        die('Maaf, koneksi ke database sedang bermasalah. Pastikan MySQL XAMPP aktif dan database sudah diimpor.');
    }

    return $pdo;
}
