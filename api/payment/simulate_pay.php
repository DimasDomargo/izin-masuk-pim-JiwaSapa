<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

if (strtolower(env('MIDTRANS_SIMULATION_MODE', 'true')) !== 'true') {
    jsonResponse(false, 'Pembayaran simulasi dinonaktifkan saat mode Midtrans Online aktif.', [], 403);
}

$user      = requireRole('pasien');
$input     = getJsonInput();
$bookingId = (int) ($input['booking_id'] ?? 0);
$metode    = mb_substr(trim((string) ($input['metode_pembayaran'] ?? 'QRIS (Simulasi Lokal)')), 0, 50);
if ($metode === '') {
    $metode = 'QRIS (Simulasi Lokal)';
}

$pdo = getDB();
cleanupExpiredDrafts($pdo);

$cek = $pdo->prepare("SELECT id FROM booking WHERE id = ? AND pasien_id = ? AND status = 'pending' LIMIT 1");
$cek->execute([$bookingId, (int) $user['id']]);
if (!$cek->fetch()) {
    jsonResponse(false, 'Draf pesanan pending tidak ditemukan atau sudah kedaluwarsa (15 menit).', [], 404);
}

$res = finalizeBookingPaid($pdo, $bookingId, $metode);
if (!$res['ok']) {
    jsonResponse(false, $res['message'], [], 500);
}

jsonResponse(true, 'Pembayaran lunas (simulasi lokal). E-Ticket telah terbit.', ['booking_id' => $bookingId]);