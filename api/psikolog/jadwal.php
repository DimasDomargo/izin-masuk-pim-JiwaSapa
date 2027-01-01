<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$psikologId = (int) ($_GET['psikolog_id'] ?? 0);
if ($psikologId <= 0 && (($_SESSION['user']['role'] ?? '') === 'psikolog')) {
    $psikologId = (int) $_SESSION['user']['id'];
}
if ($psikologId <= 0) {
    jsonResponse(false, 'Parameter psikolog_id wajib diisi.', [], 400);
}

$pdo = getDB();
syncAgendaAndReminders($pdo);

$pStmt = $pdo->prepare("
    SELECT u.id AS psikolog_id, u.nama, pp.spesialisasi, pp.bio,
           pp.tarif_chat, pp.tarif_audio, pp.tarif_video, pp.tarif_tatap_muka,
           pp.izinkan_3_jam, pp.alamat_praktik, pp.is_profile_complete
    FROM users u
    JOIN profil_psikolog pp ON pp.psikolog_id = u.id
    WHERE u.id = ? AND u.role = 'psikolog' AND u.is_active = 1
    LIMIT 1
");
$pStmt->execute([$psikologId]);
$psikolog = $pStmt->fetch();
if (!$psikolog) {
    jsonResponse(false, 'Psikolog tidak ditemukan.', [], 404);
}
$psikolog['photo_url'] = resolvePsikologPhotoUrl((int) $psikolog['psikolog_id']);

ensure28DaySlots($pdo, $psikologId);

$start = date('Y-m-d');
$end   = date('Y-m-d', strtotime('+27 days'));

$sStmt = $pdo->prepare("
    SELECT js.id, js.tanggal, DATE_FORMAT(js.jam_mulai, '%H:%i') AS jam, js.status, js.booking_id,
           b.kode_booking, b.mode_layanan, b.durasi_jam, b.status AS booking_status,
           up.nama AS pasien_nama
    FROM jadwal_slot js
    LEFT JOIN booking b ON b.id = js.booking_id
    LEFT JOIN users up ON up.id = b.pasien_id
    WHERE js.psikolog_id = ? AND js.tanggal BETWEEN ? AND ?
    ORDER BY js.tanggal ASC, js.jam_mulai ASC
");
$sStmt->execute([$psikologId, $start, $end]);
$slots = $sStmt->fetchAll();

$isOwnerPsi = (($_SESSION['user']['role'] ?? '') === 'psikolog' && (int) $_SESSION['user']['id'] === $psikologId);
foreach ($slots as &$s) {
    $s['id'] = (int) $s['id'];
    $s['booking_id'] = $s['booking_id'] !== null ? (int) $s['booking_id'] : null;
    if (!$isOwnerPsi) {
        $s['pasien_nama'] = null;
        $s['kode_booking'] = null;
    }
}
unset($s);

// Hanya inisial yang dipublikasikan demi privasi pasien
$uStmt = $pdo->prepare('SELECT ul.rating, ul.komentar, UPPER(LEFT(u.nama, 1)) AS inisial FROM ulasan ul JOIN users u ON u.id = ul.pasien_id WHERE ul.psikolog_id = ? ORDER BY ul.id DESC LIMIT 5');
$uStmt->execute([$psikologId]);

jsonResponse(true, 'Matriks jadwal 28 hari berhasil dimuat.', [
    'server_now' => date('Y-m-d H:i:s'),
    'start_date' => $start,
    'psikolog'   => $psikolog,
    'slots'      => $slots,
    'ulasan'     => $uStmt->fetchAll(),
]);