<?php
/**
 * Template Konfigurasi Lingkungan — JajanKu Bausasran
 * Salin file ini menjadi config/env.php dan sesuaikan jika perlu.
 */
return [
    'app_name' => 'JajanKu Bausasran',
    'app_url' => '/JajanKuBausasran',
    'app_debug' => false,

    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',
        'name' => 'jajanku_bausasran',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    // Opsional: isi API key Gemini untuk mengaktifkan Mode AI Grounded di backend.
    // Biarkan kosong untuk berjalan pada Mode Knowledge Base Lokal (default aman).
    'gemini_api_key' => '',
    'gemini_model' => 'gemini-2.0-flash',

    // Batas upload foto produk (byte) = 2 MB
    'upload_max_bytes' => 2 * 1024 * 1024,
];
