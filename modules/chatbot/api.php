<?php
/**
 * API Endpoint Chatbot Knowledge Base (Dual-Mode: Lokal & Gemini Grounded)
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf = $payload['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!verify_csrf($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.']);
    exit;
}

$question = trim((string) ($payload['question'] ?? ''));
if ($question === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Silakan tulis pertanyaan Anda terlebih dahulu.']);
    exit;
}

if (mb_strlen($question) > 400) {
    $question = mb_substr($question, 0, 400);
}

$pdo = get_db();

// Guard privasi: blokir NIK 16 digit, OTP, PIN, password, sandi, alamat rumah pribadi
$isSensitive = (bool) preg_match('/\b\d{16}\b/', $question)
    || (bool) preg_match('/\b(nik|otp|pin|password|sandi|ktp|no\s*rek|rekening)\b/i', $question)
    || str_contains(mb_strtolower($question), 'alamat rumah pribadi');

if ($isSensitive) {
    // Jangan simpan teks pertanyaan sensitif ke database
    $stmtLog = $pdo->prepare('INSERT INTO chatbot_logs (question, matched_kb_code, mode) VALUES (:q, NULL, :m)');
    $stmtLog->execute([':q' => '[Diblokir oleh Guard Privasi]', ':m' => 'privacy_blocked']);

    echo json_encode([
        'ok' => true,
        'blocked' => true,
        'mode' => 'privacy_blocked',
        'source' => 'Guard Privasi',
        'reply' => 'Demi keamanan data pribadi, mohon jangan kirimkan NIK, nomor PIN, kode OTP, kata sandi, nomor rekening, atau alamat rumah pribadi di kolom chat ini.',
        'links' => [],
    ]);
    exit;
}

// Ambil seluruh KB aktif & disetujui (kecualikan KB milik UMKM yang akunnya nonaktif)
$kbRows = $pdo->query("
    SELECT k.code, k.title, k.category, k.keywords, k.content, k.umkm_id,
           m.umkm_name, m.whatsapp_number
    FROM knowledge_entries k
    LEFT JOIN umkm_profiles m ON m.id = k.umkm_id
    LEFT JOIN users u ON u.id = m.user_id
    WHERE k.is_active = 1
      AND k.verification_status = 'approved'
      AND (k.umkm_id IS NULL OR u.is_active = 1)
    ORDER BY k.id ASC
")->fetchAll();

// Ambil produk aktif untuk tautan langsung WA & Detail Produk
$products = $pdo->query("
    SELECT p.id, p.name, p.category, p.price, p.description, m.id AS umkm_id, m.umkm_name, m.whatsapp_number, m.producer_location
    FROM products p
    INNER JOIN umkm_profiles m ON m.id = p.umkm_id
    INNER JOIN users u ON u.id = m.user_id
    WHERE u.is_active = 1 AND p.is_available = 1
")->fetchAll();

// Tokenisasi kata kunci pertanyaan
$qLower = mb_strtolower($question);
$tokens = array_values(array_filter(
    preg_split('/[^a-z0-9]+/iu', $qLower) ?: [],
    static fn (string $t): bool => mb_strlen($t) >= 2 && !in_array($t, ['yang', 'dan', 'atau', 'apa', 'saya', 'mau', 'bisa', 'ada', 'dari', 'untuk', 'ini', 'itu', 'di', 'ke', 'ya', 'dong'], true)
));

// Scoring entri KB
$scored = [];
foreach ($kbRows as $entry) {
    $score = 0;
    $kwList = array_filter(array_map('trim', explode(',', mb_strtolower($entry['keywords']))));
    $titleLower = mb_strtolower($entry['title']);
    $contentLower = mb_strtolower($entry['content']);

    foreach ($kwList as $kw) {
        if ($kw !== '' && preg_match('/\b' . preg_quote($kw, '/') . '\b/iu', $qLower)) {
            $score += 6;
        }
    }
    foreach ($tokens as $tok) {
        if (str_contains($titleLower, $tok)) {
            $score += 4;
        }
        foreach ($kwList as $kw) {
            if ($kw !== '' && str_contains($kw, $tok)) {
                $score += 2;
            }
        }
        if (str_contains($contentLower, $tok)) {
            $score += 1;
        }
    }

    if ($score > 0) {
        $scored[] = ['score' => $score, 'entry' => $entry];
    }
}

usort($scored, static fn ($a, $b) => $b['score'] <=> $a['score']);

// Cari kecocokan produk untuk CTA langsung
$matchedProducts = [];
foreach ($products as $prod) {
    $pScore = 0;
    $pName = mb_strtolower($prod['name']);
    $pCat = mb_strtolower($prod['category']);
    $pUmkm = mb_strtolower($prod['umkm_name']);
    if (str_contains($qLower, $pCat)) {
        $pScore += 2;
    }
    foreach ($tokens as $tok) {
        if (str_contains($pName, $tok)) {
            $pScore += 5;
        } elseif (str_contains($pUmkm, $tok)) {
            $pScore += 3;
        } elseif (str_contains(mb_strtolower($prod['description']), $tok)) {
            $pScore += 1;
        }
    }
    if ($pScore >= 2) {
        $matchedProducts[] = ['score' => $pScore, 'product' => $prod];
    }
}
usort($matchedProducts, static fn ($a, $b) => $b['score'] <=> $a['score']);

$links = [];
foreach (array_slice($matchedProducts, 0, 2) as $mp) {
    $prod = $mp['product'];
    if (is_valid_wa(normalize_wa((string) $prod['whatsapp_number']))) {
        $links[] = [
            'type' => 'wa',
            'label' => 'Pesan ' . $prod['name'] . ' via WA',
            'href' => base_url('wa_track.php?id=' . (int) $prod['id']),
        ];
    }
    $links[] = [
        'type' => 'detail',
        'label' => 'Lihat Detail',
        'href' => base_url('product.php?id=' . (int) $prod['id']),
    ];
    break; // tampilkan 1 pasang CTA paling relevan agar rapi
}

$reply = '';
$source = 'Fallback Umum';
$matchedCode = null;
$mode = 'fallback';

// Jika ada GEMINI_API_KEY, coba Mode AI Grounded (dengan fallback otomatis ke mode lokal)
$geminiKey = trim((string) (app_config()['gemini_api_key'] ?? ''));
if ($geminiKey !== '' && function_exists('curl_init') && !empty($scored)) {
    $contextLines = [];
    foreach (array_slice($scored, 0, 6) as $s) {
        $e = $s['entry'];
        $contextLines[] = "[{$e['code']}] {$e['title']}: {$e['content']}";
    }
    $systemPrompt = "Anda adalah Asisten Informasi resmi JajanKu Bausasran. Jawablah pertanyaan pengguna dengan bahasa Indonesia yang ramah, ringkas, dan mudah dipahami lintas usia. Gunakan HANYA fakta dari Knowledge Base berikut dan jangan mengarang harga, alamat, atau nomor WA. Jika tidak ada jawabannya, arahkan pengguna ke katalog atau WhatsApp penjual.\n\nKNOWLEDGE BASE:\n" . implode("\n", $contextLines);

    $model = app_config()['gemini_model'] ?? 'gemini-2.0-flash';
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($geminiKey);
    $body = json_encode([
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => [['role' => 'user', 'parts' => [['text' => $question]]]],
        'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 300],
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => 8,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp && $httpCode === 200) {
        $json = json_decode($resp, true);
        $aiText = trim((string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? ''));
        if ($aiText !== '') {
            $reply = $aiText;
            $matchedCode = $scored[0]['entry']['code'];
            $source = 'Gemini Grounded • ' . $matchedCode;
            $mode = 'gemini_grounded';
        }
    }
}

// Mode Fallback Lokal (Default tanpa API key)
if ($reply === '') {
    if (!empty($scored) && $scored[0]['score'] >= 4) {
        $best = $scored[0]['entry'];
        $matchedCode = $best['code'];
        $source = 'Sumber: ' . $best['code'] . ' — ' . $best['title'];
        $reply = $best['content'];
        $mode = 'local_kb';

        // Tambahkan ringkasan singkat jika ada 1 entri lain yang juga sangat relevan
        if (isset($scored[1]) && $scored[1]['score'] >= 6 && $scored[1]['entry']['category'] === 'katalog_produk') {
            $reply .= "\n\nTerkait lainnya: " . $scored[1]['entry']['title'] . '.';
        }

        if (empty($links) && $best['umkm_id']) {
            foreach ($products as $prod) {
                if ((int) $prod['umkm_id'] === (int) $best['umkm_id']) {
                    if (is_valid_wa(normalize_wa((string) $prod['whatsapp_number']))) {
                        $links[] = [
                            'type' => 'wa',
                            'label' => 'Pesan ' . $prod['name'] . ' via WA',
                            'href' => base_url('wa_track.php?id=' . (int) $prod['id']),
                        ];
                    }
                    $links[] = [
                        'type' => 'detail',
                        'label' => 'Lihat Detail Produk',
                        'href' => base_url('product.php?id=' . (int) $prod['id']),
                    ];
                    break;
                }
            }
        }
    } elseif (!empty($matchedProducts)) {
        $prod = $matchedProducts[0]['product'];
        $source = 'Katalog Produk Aktif';
        $reply = sprintf(
            '%s oleh %s (Kategori: %s). Harga: %s. %s Lokasi: %s. Anda dapat memesan langsung melalui tombol "Pesan lewat WA".',
            $prod['name'],
            $prod['umkm_name'],
            category_label($prod['category']),
            format_rp($prod['price']),
            $prod['description'],
            $prod['producer_location']
        );
        $mode = 'local_kb';
    } else {
        $reply = 'Maaf, informasi untuk pertanyaan tersebut belum tersedia di Knowledge Base resmi kami. Silakan jelajahi katalog produk UMKM Bausasran atau hubungi penjual langsung lewat tombol Pesan lewat WA.';
        $source = 'Fallback Umum';
        $mode = 'fallback';
        $links[] = [
            'type' => 'detail',
            'label' => 'Jelajahi Katalog Produk',
            'href' => base_url('catalog.php'),
        ];
    }
}

// Catat log interaksi aman
$stmtLog = $pdo->prepare('INSERT INTO chatbot_logs (question, matched_kb_code, mode) VALUES (:q, :c, :m)');
$stmtLog->execute([
    ':q' => mb_substr($question, 0, 500),
    ':c' => $matchedCode,
    ':m' => $mode,
]);

echo json_encode([
    'ok' => true,
    'blocked' => false,
    'mode' => $mode,
    'source' => $source,
    'reply' => $reply,
    'links' => $links,
]);
