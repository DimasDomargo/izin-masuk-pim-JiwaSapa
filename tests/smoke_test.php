<?php
declare(strict_types=1);

/**
 * Tes cepat konfigurasi dan koneksi JiwaSapa. Tidak mencetak nilai rahasia.
 * Jalankan di XAMPP:   C:\xampp\php\php.exe tests\smoke_test.php
 * Jalankan di Docker:  docker compose exec web php tests/smoke_test.php
 */
require_once __DIR__ . '/../config/env.php';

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

// 2. Konfigurasi wajib
foreach (['APP_URL', 'DB_HOST', 'DB_NAME', 'DB_USER'] as $k) {
    cek("Konfigurasi $k terisi", env($k) !== '');
}

// 3. Koneksi database
try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', env('DB_HOST'), env('DB_PORT', '3306'), env('DB_NAME')),
        env('DB_USER'),
        env('DB_PASS'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    cek('Koneksi database', true, 'host ' . env('DB_HOST') . ':' . env('DB_PORT', '3306'));
    $jumlah = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . env('DB_NAME') . "'")->fetchColumn();
    cek('Tabel database tersedia', $jumlah >= 9, "$jumlah tabel");
} catch (Throwable $e) {
    cek('Koneksi database', false, 'periksa DB_HOST, DB_PORT, DB_USER, DB_PASS');
}

// 4. SMTP dan Google (hanya cek kelengkapan, tidak mengirim apa pun)
cek('SMTP terisi', env('SMTP_USERNAME') !== '' && env('SMTP_PASSWORD') !== '', 'kredensial SMTP ada');
cek('Google OAuth terisi', env('GOOGLE_CLIENT_ID') !== '' && env('GOOGLE_CLIENT_SECRET') !== '');

// 5. Helper HTTP keluar (cURL atau stream)
require_once __DIR__ . '/../config/http.php';
$res = httpRequest('GET', 'https://accounts.google.com/.well-known/openid-configuration');
cek('Permintaan HTTP keluar', $res['status'] === 200, 'status ' . $res['status']);

echo PHP_EOL . ($gagal === 0 ? 'Semua tes lulus.' : "$gagal tes gagal.") . PHP_EOL;
exit($gagal === 0 ? 0 : 1);
