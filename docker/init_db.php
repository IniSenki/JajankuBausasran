<?php
/**
 * Inisialisasi Database Idempoten (CLI-only) untuk Railway
 *
 * Cara pakai:
 *   1. Otomatis saat startup container bila Variables Railway menyertakan AUTO_INIT_DB=true
 *   2. Manual lewat shell: php /var/www/html/docker/init_db.php
 *
 * Aman terhadap redeploy: hanya mengimpor schema.sql & seed.sql jika tabel `users` belum ada,
 * sehingga data UMKM yang sudah masuk tidak akan pernah terhapus saat container restart.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya boleh dijalankan melalui CLI.');
}

require_once __DIR__ . '/../config/database.php';

/**
 * Memecah isi file SQL menjadi statement individual (aman untuk string berkutip & komentar --).
 */
function split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        // Komentar satu baris (-- ...)
        if (!$inSingle && !$inDouble && !$inBacktick && $ch === '-' && $next === '-') {
            while ($i < $len && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }

        // Escape backslash di dalam string
        if (($inSingle || $inDouble) && $ch === '\\') {
            $buffer .= $ch;
            if ($i + 1 < $len) {
                $buffer .= $sql[++$i];
            }
            continue;
        }

        if ($ch === "'" && !$inDouble && !$inBacktick) {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
            $inDouble = !$inDouble;
        } elseif ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
        }

        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }

    return $statements;
}

function run_sql_file(PDO $pdo, string $filePath): int
{
    $raw = file_get_contents($filePath);
    if ($raw === false) {
        throw new RuntimeException('Gagal membaca file SQL: ' . $filePath);
    }

    // Hapus CREATE DATABASE / USE agar impor langsung masuk ke database aktif Railway
    $count = 0;
    foreach (split_sql_statements($raw) as $stmt) {
        if (preg_match('/^(CREATE\s+DATABASE|USE\s+)/i', $stmt)) {
            continue;
        }
        $pdo->exec($stmt);
        $count++;
    }
    return $count;
}

$maxAttempts = 6;
$pdo = null;
for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    try {
        $pdo = get_db();
        break;
    } catch (Throwable $e) {
        echo "Menunggu koneksi MySQL (percobaan {$attempt}/{$maxAttempts})...\n";
        sleep(2);
    }
}

if (!$pdo instanceof PDO) {
    fwrite(STDERR, "GAGAL: Tidak dapat terhubung ke MySQL Railway.\n");
    exit(1);
}

$check = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if ($check) {
    echo "Database sudah terinisialisasi (tabel 'users' sudah ada). Dilewati agar data aman.\n";
    exit(0);
}

$root = dirname(__DIR__);
$schemaFile = $root . '/database/schema.sql';
$seedFile = $root . '/database/seed.sql';

echo "Mengimpor schema.sql...\n";
$nSchema = run_sql_file($pdo, $schemaFile);
echo "Selesai ({$nSchema} statement).\n";

echo "Mengimpor seed.sql...\n";
$nSeed = run_sql_file($pdo, $seedFile);
echo "Selesai ({$nSeed} statement).\n";

echo "Inisialisasi database JajanKu Bausasran di Railway BERHASIL.\n";
exit(0);
