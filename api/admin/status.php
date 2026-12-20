<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

$admin = requireRole('admin');
$tz     = getDB()->query('SELECT @@session.time_zone')->fetchColumn();
$isSet  = static fn(string $k): bool => env($k) !== '' && !preg_match('/xxxx|ubah_|ganti_|app_password|email_sistem|123456789/', env($k));
$check  = static fn(string $nama, bool $ok, string $info): array => compact('nama', 'ok', 'info');
// Samakan dengan config/mailer.php yang juga mendukung libs/PHPMailer/src/
$checks = [
    $check('Web server & API', true, 'PHP ' . PHP_VERSION),
    $check('Database MySQL', $tz === '+07:00', 'Zona waktu sesi ' . $tz),
    $check('Email (SMTP)', $isSet('SMTP_USERNAME') && $isSet('SMTP_PASSWORD'), 'Kredensial SMTP di .env (klien SMTP native aktif)'),
    $check('Login Google', $isSet('GOOGLE_CLIENT_ID') && $isSet('GOOGLE_CLIENT_SECRET'), 'GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET'),
    $check('ZegoCloud', $isSet('ZEGOCLOUD_APP_ID') && $isSet('ZEGOCLOUD_SERVER_SECRET'), 'App ID dan Server Secret'),
    $check('Kunci enkripsi jurnal', $isSet('APP_ENCRYPTION_KEY'), 'APP_ENCRYPTION_KEY di .env'),
];

jsonResponse(true, 'Endpoint panel admin aktif.', [
    'checks'   => $checks,
    'admin_id' => $admin['id'],
]);