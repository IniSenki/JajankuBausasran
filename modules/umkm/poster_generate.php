<?php
/**
 * API Endpoint: Generator Konsep Poster Promosi (Opsi A — Hybrid AI Teks + Canvas)
 *
 * Jika GEMINI_API_KEY aktif di config/env.php, memanggil Gemini untuk menyusun
 * headline, subheadline, badge, CTA, layout, dan palet warna yang cocok dengan prompt.
 * Jika API key kosong atau gagal, otomatis menggunakan generator lokal cerdas
 * berbasis kata kunci prompt sehingga fitur tetap langsung berfungsi.
 *
 * Harga, nama produk, nama toko, alamat, dan nomor WA selalu diambil langsung
 * dari database agar 100% akurat tanpa halusinasi.
 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Metode permintaan tidak diizinkan.']);
    exit;
}

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Silakan masuk terlebih dahulu.']);
    exit;
}
if (!in_array($user['role'], ['umkm_admin', 'super_admin'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Akses ditolak.']);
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

$posterType = trim((string) ($payload['poster_type'] ?? ''));
$productId = (int) ($payload['product_id'] ?? 0);
if ($posterType === '') {
    $posterType = $productId > 0 ? 'product' : 'profile';
}
if (!in_array($posterType, ['product', 'profile'], true)) {
    $posterType = $productId > 0 ? 'product' : 'profile';
}
if ($productId <= 0) {
    $posterType = 'profile';
}

$prompt = trim((string) ($payload['prompt'] ?? ''));
$aspect = trim((string) ($payload['aspect'] ?? '1:1'));
if (!in_array($aspect, ['1:1', '4:5', '9:16'], true)) {
    $aspect = '1:1';
}
if (mb_strlen($prompt) > 350) {
    $prompt = mb_substr($prompt, 0, 350);
}

$pdo = get_db();
$product = null;
$profile = null;
$featuredProducts = [];
$galleryPhotos = [];

if ($posterType === 'product') {
    $stmt = $pdo->prepare('
        SELECT p.id, p.umkm_id, p.name, p.category, p.price, p.photo_url, p.description, p.location_override,
               m.umkm_name, m.whatsapp_number, m.producer_location, m.rw_area, m.operating_hours
        FROM products p
        INNER JOIN umkm_profiles m ON m.id = p.umkm_id
        WHERE p.id = :id
        LIMIT 1
    ');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Produk tidak ditemukan.']);
        exit;
    }

    // Pastikan Admin UMKM hanya dapat membuat poster untuk produk miliknya sendiri
    if ($user['role'] === 'umkm_admin' && (int) $product['umkm_id'] !== (int) ($user['umkm_id'] ?? 0)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Anda hanya dapat membuat poster untuk produk milik usaha Anda sendiri.']);
        exit;
    }
} else {
    $targetUmkmId = (int) ($user['umkm_id'] ?? 0);
    if ($user['role'] === 'super_admin' && !empty($payload['umkm_id'])) {
        $targetUmkmId = (int) $payload['umkm_id'];
    }
    if ($targetUmkmId <= 0 && $user['role'] === 'super_admin') {
        $targetUmkmId = (int) $pdo->query('SELECT id FROM umkm_profiles ORDER BY id ASC LIMIT 1')->fetchColumn();
    }

    $stmtProf = $pdo->prepare('SELECT * FROM umkm_profiles WHERE id = :id LIMIT 1');
    $stmtProf->execute([':id' => $targetUmkmId]);
    $profile = $stmtProf->fetch();

    if (!$profile) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Profil usaha tidak ditemukan.']);
        exit;
    }
    if ($user['role'] === 'umkm_admin' && (int) $profile['id'] !== (int) ($user['umkm_id'] ?? 0)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Anda hanya dapat membuat poster untuk profil usaha Anda sendiri.']);
        exit;
    }

    $stmtFeat = $pdo->prepare('
        SELECT id, name, category, price, photo_url
        FROM products
        WHERE umkm_id = :uid AND is_available = 1
        ORDER BY wa_clicks DESC, id DESC
        LIMIT 3
    ');
    $stmtFeat->execute([':uid' => (int) $profile['id']]);
    foreach ($stmtFeat->fetchAll() as $fp) {
        $featuredProducts[] = [
            'id' => (int) $fp['id'],
            'name' => $fp['name'],
            'category' => category_label($fp['category']),
            'price_formatted' => format_rp($fp['price']),
            'photo_url' => product_image_url($fp['photo_url']),
        ];
    }

    // Ambil foto galeri usaha (tempat usaha / pemilik / galeri) milik UMKM ini
    $stmtGal = $pdo->prepare('
        SELECT id, label, category, photo_url
        FROM umkm_photos
        WHERE umkm_id = :uid
        ORDER BY id DESC
    ');
    $stmtGal->execute([':uid' => (int) $profile['id']]);
    $allGal = [];
    foreach ($stmtGal->fetchAll() as $gp) {
        $allGal[(int) $gp['id']] = [
            'id' => (int) $gp['id'],
            'label' => $gp['label'] ?: umkm_photo_category_label($gp['category']),
            'category' => $gp['category'],
            'category_label' => umkm_photo_category_label($gp['category']),
            'photo_url' => product_image_url($gp['photo_url']),
        ];
    }

    $requestedPhotoIds = is_array($payload['photo_ids'] ?? null) ? $payload['photo_ids'] : [];
    if (!empty($requestedPhotoIds)) {
        foreach (array_slice($requestedPhotoIds, 0, 3) as $pidRaw) {
            $pid = (int) $pidRaw;
            if (isset($allGal[$pid])) {
                $galleryPhotos[] = $allGal[$pid];
            }
        }
    }
    if (empty($galleryPhotos) && !empty($allGal)) {
        $galleryPhotos = array_slice(array_values($allGal), 0, 3);
    }
}

function sanitize_hex(?string $color, string $fallback): string
{
    $c = trim((string) $color);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtoupper($c) : $fallback;
}

function clamp_text(?string $val, int $maxLen, string $fallback): string
{
    $t = trim(preg_replace('/\s+/u', ' ', (string) $val) ?? '');
    if ($t === '') {
        return $fallback;
    }
    return mb_strlen($t) > $maxLen ? mb_substr($t, 0, $maxLen - 1) . '…' : $t;
}

function build_local_poster_concept(array $product, string $prompt): array
{
    $pLower = mb_strtolower($prompt);
    $cat = $product['category'];
    $name = $product['name'];

    // Palet default khas JajanKu Bausasran
    $palette = [
        'bg' => '#FFF3EE',
        'surface' => '#FFFFFF',
        'primary' => '#973311',
        'accent' => '#1B6B45',
        'text' => '#241916',
        'muted' => '#5C463F',
    ];
    $layout = 'editorial';
    $badge = match ($cat) {
        'minuman' => 'SEGAR & TRADISIONAL',
        'makanan' => 'MASAKAN RUMAHAN',
        default => 'JAJANAN PASAR ASLI',
    };
    $headline = match ($cat) {
        'minuman' => 'Segarnya Bikin Rindu!',
        'makanan' => 'Hangat, Gurih & Autentik',
        default => 'Teman Santai & Arisan',
    };
    $subheadline = clamp_text($product['description'], 86, 'Dibuat segar oleh warga Kelurahan Bausasran.');
    $cta = 'Pesan lewat WhatsApp';

    // Sesuaikan gaya berdasarkan kata kunci prompt
    if (preg_match('/\b(jam|lokasi|alamat|pindah|kontak|wa|whatsapp|operasional)\b/i', $pLower)) {
        $badge = 'INFO LOKASI & JAM BUKA';
        $headline = 'Catat Alamat & Jam Buka!';
        $subheadline = 'Simpan nomor WhatsApp kami agar lebih mudah saat ingin memesan.';
        $layout = 'warm_card';
    } elseif (preg_match('/\b(ramad\w*|lebaran|takjil|puasa|berbuka|hijau|segar|pandan|jamu|alami|alam)\b/i', $pLower)) {
        $palette = [
            'bg' => '#EDF7F1',
            'surface' => '#FFFFFF',
            'primary' => '#1B6B45',
            'accent' => '#B86A14',
            'text' => '#172920',
            'muted' => '#445E51',
        ];
        if (str_contains($pLower, 'takjil') || str_contains($pLower, 'ramad') || str_contains($pLower, 'puasa')) {
            $badge = 'SPESIAL TAKJIL & BUKA';
            $headline = 'Manis Segar untuk Berbuka';
            $subheadline = 'Siap temani momen berbuka bersama keluarga di rumah.';
        } else {
            $badge = 'SEGAR ALAMI HARI INI';
            $headline = 'Segar Alami Setiap Saat';
        }
        $layout = 'warm_card';
    } elseif (preg_match('/\b(gelap|elegan|mewah|premium|malam|kopi|dark|hitam)\b/i', $pLower)) {
        $palette = [
            'bg' => '#1E1411',
            'surface' => '#2D201C',
            'primary' => '#F4A27E',
            'accent' => '#8AD7A8',
            'text' => '#FFF3EE',
            'muted' => '#D8C2B9',
        ];
        $badge = 'EDISI SPESIAL PILIHAN';
        $headline = 'Cita Rasa Istimewa';
        $layout = 'bold';
    } elseif (preg_match('/\b(promo|diskon|hemat|flash|murah|meriah|viral|kuning|ceria|weekend)\b/i', $pLower)) {
        $palette = [
            'bg' => '#FFF6E0',
            'surface' => '#FFFFFF',
            'primary' => '#B83A12',
            'accent' => '#0E6A43',
            'text' => '#281C12',
            'muted' => '#665242',
        ];
        $badge = 'PROMO SPESIAL HARI INI';
        $headline = 'Yuk Cobain Sekarang!';
        $cta = 'Order Sebelum Kehabisan!';
        $layout = 'bold';
    } elseif (preg_match('/\b(arisan|acara|pengajian|snack|box|keluarga|syukuran|pesanan)\b/i', $pLower)) {
        $palette = [
            'bg' => '#FDF2EC',
            'surface' => '#FFFFFF',
            'primary' => '#7C2D12',
            'accent' => '#1B6B45',
            'text' => '#261812',
            'muted' => '#5C463E',
        ];
        $badge = 'TERIMA PESANAN ACARA';
        $headline = 'Pas untuk Acara & Arisan';
        $subheadline = 'Cocok untuk suguhan keluarga, rapat RT, hingga syukuran kampung.';
        $cta = 'Konfirmasi Pesanan via WA';
        $layout = 'editorial';
    } elseif (preg_match('/\b(biru|dingin|es|sejuk|minimalis|bersih)\b/i', $pLower)) {
        $palette = [
            'bg' => '#EEF7FB',
            'surface' => '#FFFFFF',
            'primary' => '#005C7A',
            'accent' => '#1B6B45',
            'text' => '#13262E',
            'muted' => '#44606C',
        ];
        $badge = 'DINGIN & MENYEGARKAN';
        $headline = 'Pelepas Dahaga Hari Ini';
        $layout = 'warm_card';
    }

    if (str_contains($pLower, 'hangat') || str_contains($pLower, 'jahe') || str_contains($pLower, 'sore') || str_contains($pLower, 'hujan')) {
        $headline = 'Hangatkan Soremu!';
        $badge = 'RACIKAN HANGAT ASLI';
    }

    if (str_contains($pLower, 'minimalis')) {
        $layout = 'editorial';
    } elseif (str_contains($pLower, 'tegas') || str_contains($pLower, 'bold')) {
        $layout = 'bold';
    } elseif (str_contains($pLower, 'kartu') || str_contains($pLower, 'lucu')) {
        $layout = 'warm_card';
    }

    $caption = sprintf(
        "%s — %s\n\n%s\n\nHarga: %s\nLokasi: %s\nPesan langsung lewat WhatsApp dengan pesan:\n\"Halo, saya mau pesan %s\"\n\n#JajanKuBausasran #UMKMBausasran #KulinerJogja",
        $headline,
        $name,
        $subheadline,
        format_rp($product['price']),
        trim((string) ($product['location_override'] ?: $product['producer_location'])),
        $name
    );

    return [
        'mode' => 'local_smart',
        'badge' => $badge,
        'headline' => $headline,
        'subheadline' => $subheadline,
        'cta_text' => $cta,
        'layout' => $layout,
        'palette' => $palette,
        'caption' => $caption,
    ];
}

function build_local_profile_concept(array $profile, array $featuredProducts, string $prompt): array
{
    $pLower = mb_strtolower($prompt);
    $umkmName = $profile['umkm_name'];
    $wa = normalize_wa((string) $profile['whatsapp_number']);
    $loc = trim((string) $profile['producer_location']);
    $hours = $profile['operating_hours'] ?: '07.00 – 20.00 WIB';

    $palette = [
        'bg' => '#FFF3EE',
        'surface' => '#FFFFFF',
        'primary' => '#973311',
        'accent' => '#1B6B45',
        'text' => '#241916',
        'muted' => '#5C463F',
    ];
    $layout = 'editorial';
    $badge = 'UMKM KELURAHAN BAUSASRAN';
    $headline = 'Siap Melayani Anda!';
    $subheadline = 'Kuliner & produk lokal buatan warga Bausasran. Yuk mampir atau pesan langsung lewat WhatsApp.';
    $cta = 'Chat & Pesan via WA';

    if (preg_match('/\b(jam|lokasi|alamat|pindah|kontak|wa|whatsapp|operasional)\b/i', $pLower)) {
        $badge = 'INFO LOKASI & JAM BUKA';
        $headline = 'Catat Alamat & Jam Buka!';
        $subheadline = 'Simpan nomor WhatsApp kami agar lebih mudah saat ingin memesan.';
        $layout = 'warm_card';
    } elseif (preg_match('/\b(ramad\w*|lebaran|takjil|puasa|berbuka|hijau|segar|pandan|jamu|alami|alam)\b/i', $pLower)) {
        $palette = [
            'bg' => '#EDF7F1',
            'surface' => '#FFFFFF',
            'primary' => '#1B6B45',
            'accent' => '#B86A14',
            'text' => '#172920',
            'muted' => '#445E51',
        ];
        $badge = 'BUKA & SIAP MELAYANI';
        $headline = 'Segar & Ramah Keluarga';
        $layout = 'warm_card';
    } elseif (preg_match('/\b(gelap|elegan|mewah|premium|malam|kopi|dark|hitam)\b/i', $pLower)) {
        $palette = [
            'bg' => '#1E1411',
            'surface' => '#2D201C',
            'primary' => '#F4A27E',
            'accent' => '#8AD7A8',
            'text' => '#FFF3EE',
            'muted' => '#D8C2B9',
        ];
        $badge = 'USAHA LOKAL PILIHAN';
        $headline = 'Kualitas & Rasa Terjaga';
        $layout = 'bold';
    } elseif (preg_match('/\b(promo|diskon|hemat|flash|murah|meriah|viral|kuning|ceria|weekend|grand|opening|baru)\b/i', $pLower)) {
        $palette = [
            'bg' => '#FFF6E0',
            'surface' => '#FFFFFF',
            'primary' => '#B83A12',
            'accent' => '#0E6A43',
            'text' => '#281C12',
            'muted' => '#665242',
        ];
        $badge = 'INFO & LAYANAN TOKO';
        $headline = 'Mampir & Pesan Yuk!';
        $cta = 'Hubungi Kami di WA';
        $layout = 'bold';
    } elseif (preg_match('/\b(arisan|acara|pengajian|snack|box|keluarga|syukuran|pesanan|katering|catering)\b/i', $pLower)) {
        $palette = [
            'bg' => '#FDF2EC',
            'surface' => '#FFFFFF',
            'primary' => '#7C2D12',
            'accent' => '#1B6B45',
            'text' => '#261812',
            'muted' => '#5C463E',
        ];
        $badge = 'TERIMA PESANAN ACARA';
        $headline = 'Sahabat Acara Keluarga';
        $subheadline = 'Siap membantu kebutuhan arisan, rapat RT, pengajian, dan syukuran warga.';
        $cta = 'Konsultasi Pesanan WA';
        $layout = 'editorial';
    } elseif (preg_match('/\b(info)\b/i', $pLower)) {
        $badge = 'INFO LOKASI & JAM BUKA';
        $headline = 'Catat Alamat & Jam Buka!';
        $subheadline = 'Simpan nomor WhatsApp kami agar lebih mudah saat ingin memesan.';
        $layout = 'warm_card';
    }

    if (str_contains($pLower, 'minimalis')) {
        $layout = 'editorial';
    } elseif (str_contains($pLower, 'tegas') || str_contains($pLower, 'bold')) {
        $layout = 'bold';
    } elseif (str_contains($pLower, 'kartu') || str_contains($pLower, 'lucu')) {
        $layout = 'warm_card';
    }

    $menuLine = '';
    if (!empty($featuredProducts)) {
        $names = array_map(static fn ($f) => $f['name'] . ' (' . $f['price_formatted'] . ')', $featuredProducts);
        $menuLine = "\nMenu andalan: " . implode(', ', $names);
    }

    $caption = sprintf(
        "%s — %s\n\n%s%s\n\n📍 Lokasi: %s\n🕒 Jam Layanan: %s\n💬 WhatsApp: %s\n\n#JajanKuBausasran #UMKMBausasran #KulinerJogja",
        $headline,
        $umkmName,
        $subheadline,
        $menuLine,
        $loc,
        $hours,
        $wa
    );

    return [
        'mode' => 'local_smart',
        'badge' => $badge,
        'headline' => $headline,
        'subheadline' => $subheadline,
        'cta_text' => $cta,
        'layout' => $layout,
        'palette' => $palette,
        'caption' => $caption,
    ];
}

$concept = null;
$geminiError = null;
$geminiKey = trim((string) (app_config()['gemini_api_key'] ?? ''));

if ($geminiKey !== '' && function_exists('curl_init')) {
    $promptText = $prompt !== ''
        ? $prompt
        : ($posterType === 'profile'
            ? 'Poster perkenalan profil usaha UMKM ramah keluarga yang menonjolkan nama toko, lokasi, jam buka, dan nomor WhatsApp.'
            : 'Promosi kuliner tradisional hangat, rapi, ramah keluarga, cocok untuk status WhatsApp dan Instagram.');

    $sysInstruction = "Anda adalah desainer copywriting promosi UMKM Indonesia untuk platform JajanKu Bausasran. "
        . "Buatkan konsep poster promosi dalam format JSON murni tanpa markdown berdasarkan data dan permintaan gaya pengguna. "
        . "JANGAN pernah mengubah atau mengarang harga/nomor WA/alamat/jam buka — hanya buat teks promosi kreatif & skema warna yang kontras tinggi (mudah dibaca lintas usia). "
        . "Skema JSON wajib:\n"
        . '{"badge":"maks 24 karakter HURUF KAPITAL","headline":"maks 32 karakter menarik","subheadline":"maks 90 karakter ramah","cta_text":"maks 26 karakter","layout":"editorial|bold|warm_card","palette":{"bg":"#RRGGBB","surface":"#RRGGBB","primary":"#RRGGBB","accent":"#RRGGBB","text":"#RRGGBB","muted":"#RRGGBB"},"caption":"caption pendek promosi IG/WA bahasa Indonesia dengan hashtag #JajanKuBausasran"}';

    if ($posterType === 'profile') {
        $featNames = implode(', ', array_map(static fn ($f) => $f['name'], $featuredProducts));
        $userMessage = sprintf(
            "Jenis Poster: PROFIL USAHA UMKM\nNama UMKM: %s\nLokasi: %s\nJam Layanan: %s\nNo. WA: %s\nProduk andalan: %s\nPermintaan gaya/prompt: %s\nRasio poster: %s",
            $profile['umkm_name'],
            $profile['producer_location'],
            $profile['operating_hours'] ?: '07.00 – 20.00 WIB',
            normalize_wa((string) $profile['whatsapp_number']),
            $featNames !== '' ? $featNames : 'Belum ada produk terdaftar',
            $promptText,
            $aspect
        );
    } else {
        $userMessage = sprintf(
            "Jenis Poster: PRODUK\nProduk: %s\nKategori: %s\nHarga resmi: %s\nDeskripsi: %s\nNama UMKM: %s\nPermintaan gaya/prompt: %s\nRasio poster: %s",
            $product['name'],
            category_label($product['category']),
            format_rp($product['price']),
            $product['description'],
            $product['umkm_name'],
            $promptText,
            $aspect
        );
    }

    $model = app_config()['gemini_model'] ?? 'gemini-2.0-flash';
    $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($geminiKey);
    $body = json_encode([
        'systemInstruction' => ['parts' => [['text' => $sysInstruction]]],
        'contents' => [['role' => 'user', 'parts' => [['text' => $userMessage]]]],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 500,
            'responseMimeType' => 'application/json',
        ],
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => 12,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp && $httpCode === 200) {
        $json = json_decode($resp, true);
        $rawText = trim((string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? ''));
        $rawText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $rawText) ?? $rawText;
        $ai = json_decode($rawText, true);

        if (is_array($ai)) {
            $fallback = $posterType === 'profile'
                ? build_local_profile_concept($profile, $featuredProducts, $prompt)
                : build_local_poster_concept($product, $prompt);
            $layoutAi = (string) ($ai['layout'] ?? 'editorial');
            if (!in_array($layoutAi, ['editorial', 'bold', 'warm_card'], true)) {
                $layoutAi = $fallback['layout'];
            }
            $pal = is_array($ai['palette'] ?? null) ? $ai['palette'] : [];
            $concept = [
                'mode' => 'gemini_ai',
                'badge' => mb_strtoupper(clamp_text($ai['badge'] ?? null, 26, $fallback['badge'])),
                'headline' => clamp_text($ai['headline'] ?? null, 40, $fallback['headline']),
                'subheadline' => clamp_text($ai['subheadline'] ?? null, 110, $fallback['subheadline']),
                'cta_text' => clamp_text($ai['cta_text'] ?? null, 30, $fallback['cta_text']),
                'layout' => $layoutAi,
                'palette' => [
                    'bg' => sanitize_hex($pal['bg'] ?? null, $fallback['palette']['bg']),
                    'surface' => sanitize_hex($pal['surface'] ?? null, $fallback['palette']['surface']),
                    'primary' => sanitize_hex($pal['primary'] ?? null, $fallback['palette']['primary']),
                    'accent' => sanitize_hex($pal['accent'] ?? null, $fallback['palette']['accent']),
                    'text' => sanitize_hex($pal['text'] ?? null, $fallback['palette']['text']),
                    'muted' => sanitize_hex($pal['muted'] ?? null, $fallback['palette']['muted']),
                ],
                'caption' => clamp_text($ai['caption'] ?? null, 600, $fallback['caption']),
            ];
        } else {
            $geminiError = 'Format respons AI tidak terbaca, otomatis beralih ke mode lokal.';
        }
    } else {
        $geminiError = 'Layanan Gemini belum merespons (HTTP ' . $httpCode . '), otomatis beralih ke mode lokal.';
    }
}

if ($concept === null) {
    $concept = $posterType === 'profile'
        ? build_local_profile_concept($profile, $featuredProducts, $prompt)
        : build_local_poster_concept($product, $prompt);
}

if ($posterType === 'profile') {
    echo json_encode([
        'ok' => true,
        'poster_type' => 'profile',
        'concept' => $concept,
        'notice' => $geminiError,
        'profile' => [
            'umkm_name' => $profile['umkm_name'],
            'umkm_code' => $profile['umkm_code'],
            'rw_area' => $profile['rw_area'] ?: '',
            'location' => trim((string) $profile['producer_location']),
            'operating_hours' => $profile['operating_hours'] ?: '07.00 – 20.00 WIB',
            'whatsapp_number' => normalize_wa((string) $profile['whatsapp_number']),
            'featured_products' => $featuredProducts,
            'gallery_photos' => $galleryPhotos,
            'cover_photo_url' => !empty($galleryPhotos)
                ? $galleryPhotos[0]['photo_url']
                : (!empty($featuredProducts) ? $featuredProducts[0]['photo_url'] : base_url('assets/img/placeholder.svg')),
        ],
    ]);
    exit;
}

$loc = trim((string) ($product['location_override'] ?: $product['producer_location']));

echo json_encode([
    'ok' => true,
    'poster_type' => 'product',
    'concept' => $concept,
    'notice' => $geminiError,
    'product' => [
        'id' => (int) $product['id'],
        'name' => $product['name'],
        'category' => category_label($product['category']),
        'price_formatted' => format_rp($product['price']),
        'umkm_name' => $product['umkm_name'],
        'whatsapp_number' => normalize_wa((string) $product['whatsapp_number']),
        'location' => $loc,
        'operating_hours' => $product['operating_hours'] ?: '07.00 – 20.00 WIB',
        'photo_url' => product_image_url($product['photo_url']),
    ],
]);
