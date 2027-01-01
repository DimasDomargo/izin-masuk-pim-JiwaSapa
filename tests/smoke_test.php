<?php
declare(strict_types=1);

/**
 * Tes cepat konfigurasi, koneksi, indeks database, dan kriptografi JiwaSapa.
 * Tidak mencetak nilai rahasia.
 * Jalankan di XAMPP:   C:\xampp\php\php.exe tests\smoke_test.php
 * Jalankan di Docker:  docker compose exec web php tests/smoke_test.php
 */
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/crypto.php';
require_once __DIR__ . '/../config/security.php';

$gagal = 0;
function cek(string $nama, bool $lulus, string $detail = ''): void
{
    global $gagal;
    if (!$lulus) {
        $gagal++;
    }
    echo ($lulus ? '[OK]   ' : '[GAGAL] ') . $nama . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

// 1. Prioritas environment: variabel sistem harus menang atas .env
putenv('JIWA_TEST_PRIORITAS=sistem');
cek('env() membaca variabel sistem', env('JIWA_TEST_PRIORITAS', 'default') === 'sistem');
cek('env() memakai default bila tidak ada', env('JIWA_TIDAK_ADA_SAMA_SEKALI', 'default') === 'default');

// 2. Konfigurasi wajib & kunci enkripsi
foreach (['APP_URL', 'DB_HOST', 'DB_NAME', 'DB_USER'] as $k) {
    cek("Konfigurasi $k terisi", env($k) !== '');
}
cek('APP_ENCRYPTION_KEY bukan placeholder lemah', isEncryptionKeyConfigured());

// 3. Koneksi database & indeks sekunder
try {
    $pdo = getDB();
    cek('Koneksi database', true, 'host ' . env('DB_HOST') . ':' . env('DB_PORT', '3306'));
    $stmtTbl = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?');
    $stmtTbl->execute([env('DB_NAME')]);
    $jumlah = (int) $stmtTbl->fetchColumn();
    cek('Tabel database tersedia', $jumlah === 8, "$jumlah tabel");

    $stmtIdx = $pdo->prepare("SELECT COUNT(DISTINCT index_name) FROM information_schema.statistics WHERE table_schema = ? AND index_name LIKE 'idx_%'");
    $stmtIdx->execute([env('DB_NAME')]);
    $jmlIdx = (int) $stmtIdx->fetchColumn();
    cek('Composite index performa tersedia', $jmlIdx >= 10, "$jmlIdx indeks");
} catch (Throwable $e) {
    cek('Koneksi database', false, 'periksa DB_HOST, DB_PORT, DB_USER, DB_PASS');
}

// 4. Kriptografi jurnal (AES-256-CBC + HMAC, anti-tamper, & kompatibilitas format lama) + rahasia aplikasi
$samplePlain = '{"pemicu":["Akademik"],"catatan":"Uji integritas jurnal terenkripsi"}';
$cipherV2    = encryptJournal($samplePlain, 99);
$tamperedV2  = substr($cipherV2, 0, -4) . 'AAAA';
cek('Enkripsi/dekripsi jurnal v2 (AES-256-CBC + HMAC)', str_starts_with($cipherV2, 'v2:') && decryptJournal($cipherV2, 99) === $samplePlain && decryptJournal($cipherV2, 100) === '');
cek('Deteksi manipulasi ciphertext jurnal (anti-tamper)', decryptJournal($tamperedV2, 99) === '');

$legacyIv     = random_bytes(16);
$legacyCipher = base64_encode($legacyIv . openssl_encrypt($samplePlain, 'AES-256-CBC', deriveUserJournalKey(99), OPENSSL_RAW_DATA, $legacyIv));
cek('Kompatibilitas dekripsi jurnal format lama', decryptJournal($legacyCipher, 99) === $samplePlain);

$encSecret = encryptAppSecret('SB-Mid-server-contohUji1234');
cek('Enkripsi kunci rahasia aplikasi di DB', $encSecret !== null && str_starts_with($encSecret, 'enc1:') && decryptAppSecret($encSecret) === 'SB-Mid-server-contohUji1234');

// 5. Rate limiter sliding-window
$rlScope = 'smoke_rl_' . bin2hex(random_bytes(4));
$rl1 = checkRateLimitWindow($rlScope, '127.0.0.1', 2, 60, true);
$rl2 = checkRateLimitWindow($rlScope, '127.0.0.1', 2, 60, true);
$rl3 = checkRateLimitWindow($rlScope, '127.0.0.1', 2, 60, true);
clearRateLimit($rlScope, '127.0.0.1');
cek('Rate limiter memblokir saat kuota habis', $rl1 === 0 && $rl2 === 0 && $rl3 > 0);

// 6. SMTP dan Google (hanya cek kelengkapan, tidak mengirim apa pun)
cek('SMTP terisi', env('SMTP_USERNAME') !== '' && env('SMTP_PASSWORD') !== '', 'kredensial SMTP ada');
cek('Google OAuth terisi', env('GOOGLE_CLIENT_ID') !== '' && env('GOOGLE_CLIENT_SECRET') !== '');

// 7. Helper HTTP keluar (cURL atau stream)
require_once __DIR__ . '/../config/http.php';
$res = httpRequest('GET', 'https://accounts.google.com/.well-known/openid-configuration');
cek('Permintaan HTTP keluar', $res['status'] === 200, 'status ' . $res['status']);

echo PHP_EOL . ($gagal === 0 ? 'Semua tes lulus.' : "$gagal tes gagal.") . PHP_EOL;
exit($gagal === 0 ? 0 : 1);
