<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$user      = requireRole(['pasien', 'psikolog']);
$bookingId = (int) ($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
    jsonResponse(false, 'Parameter booking_id tidak valid.', [], 400);
}

$pdo = getDB();
syncAgendaAndReminders($pdo);

$stmt = $pdo->prepare("
    SELECT b.*, up.nama AS pasien_nama, ups.nama AS psikolog_nama, pp.alamat_praktik
    FROM booking b
    JOIN users up ON up.id = b.pasien_id
    JOIN users ups ON ups.id = b.psikolog_id
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
    WHERE b.id = ? LIMIT 1
");
$stmt->execute([$bookingId]);
$b = $stmt->fetch();

if (!$b) {
    jsonResponse(false, 'Sesi tidak ditemukan.', [], 404);
}
if ((int) $b['pasien_id'] !== (int) $user['id'] && (int) $b['psikolog_id'] !== (int) $user['id']) {
    jsonResponse(false, 'Akses ruang sesi ditolak (bukan peserta sesi).', [], 403);
}
if ($b['status'] !== 'paid') {
    jsonResponse(false, 'Akses ruang sesi dicabut karena status pesanan: ' . $b['status'], [], 403);
}

$now     = time();
$startTs = strtotime($b['waktu_mulai']);
$endTs   = strtotime($b['waktu_selesai']);
$openTs  = ($b['mode_layanan'] === 'tatap_muka') ? ($startTs - 86400) : ($startTs - 600);

if ($now < $openTs || $now > $endTs) {
    jsonResponse(false, 'Ruang sesi belum dibuka atau waktu sesi sudah berakhir.', [
        'waktu_mulai'   => $b['waktu_mulai'],
        'waktu_selesai' => $b['waktu_selesai'],
    ], 403);
}

// Token04 dibuat di server agar ServerSecret tidak pernah sampai ke browser
$appId  = (int) env('ZEGOCLOUD_APP_ID', '0');
$secret = env('ZEGOCLOUD_SERVER_SECRET', '');
$token  = '';
if ($appId > 0 && strlen($secret) === 32 && !str_starts_with($secret, 'ubah_')) {
    $expire = min($endTs, $now + 3600 * 24);
    $iv     = bin2hex(random_bytes(8));
    $plain  = json_encode(['app_id' => $appId, 'user_id' => 'u_' . $user['id'], 'nonce' => random_int(-2147483648, 2147483647), 'ctime' => $now, 'expire' => $expire, 'payload' => '']);
    $enc    = openssl_encrypt($plain, 'aes-256-cbc', $secret, OPENSSL_RAW_DATA, $iv);
    $token  = '04' . base64_encode(pack('J', $expire) . pack('n', strlen($iv)) . $iv . pack('n', strlen($enc)) . $enc);
}
$canPublish = in_array($b['mode_layanan'], ['audio', 'video'], true);
$canCamera  = ($b['mode_layanan'] === 'video');

jsonResponse(true, 'Akses ruang sesi terverifikasi.', [
    'app_id'        => $appId,
    'token'         => $token,
    'room_id'       => 'jiwasapa_room_' . $b['kode_booking'],
    'user_id'       => 'u_' . $user['id'],
    'user_name'     => $user['nama'] . ' (' . ucfirst($user['role']) . ')',
    'mode_layanan'  => $b['mode_layanan'],
    'can_publish'   => $canPublish,
    'can_camera'    => $canCamera,
    'booking'       => $b,
]);