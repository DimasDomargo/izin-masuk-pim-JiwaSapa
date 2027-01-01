<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/crypto.php';
require_once __DIR__ . '/../../config/response.php';

$admin = requireRole('admin');
$tz    = getDB()->query('SELECT @@session.time_zone')->fetchColumn();
$isSet = static fn(string $k): bool => env($k) !== '' && !preg_match('/xxxx|ubah_|ganti_|app_password|email_sistem|123456789/', env($k));
$check = static fn(string $nama, bool $ok, string $info): array => compact('nama', 'ok', 'info');

$simMode = strtolower(env('MIDTRANS_SIMULATION_MODE', 'true')) === 'true';
$mtOk    = $simMode || ($isSet('MIDTRANS_SERVER_KEY') && $isSet('MIDTRANS_CLIENT_KEY'));
$mtInfo  = $simMode
    ? 'Mode Simulasi Lokal aktif (MIDTRANS_SIMULATION_MODE=true)'
    : 'Midtrans Sandbox Live aktif (Server Key & Client Key terpasang)';

$checks = [
    $check('Web server & API', true, 'PHP ' . PHP_VERSION),
    $check('Database MySQL (8 Tabel)', $tz === '+07:00', 'Zona waktu sesi ' . $tz . ' (WIB)'),
    $check('Midtrans Payment', $mtOk, $mtInfo),
    $check('Email (SMTP Gmail)', $isSet('SMTP_USERNAME') && $isSet('SMTP_PASSWORD'), 'Kredensial SMTP di .env aktif'),
    $check('Login Google OAuth', $isSet('GOOGLE_CLIENT_ID') && $isSet('GOOGLE_CLIENT_SECRET'), 'GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET'),
    $check('ZegoCloud Ruang Sesi', $isSet('ZEGOCLOUD_APP_ID') && $isSet('ZEGOCLOUD_SERVER_SECRET'), 'App ID dan Server Secret Token04'),
    $check('Kunci Enkripsi Jurnal', isEncryptionKeyConfigured(), 'APP_ENCRYPTION_KEY di .env (AES-256-CBC + HMAC)'),
];

jsonResponse(true, 'Endpoint panel admin aktif.', [
    'checks'   => $checks,
    'admin_id' => $admin['id'],
]);
