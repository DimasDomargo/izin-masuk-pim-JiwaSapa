<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user      = requireRole('pasien');
$bookingId = (int) (getJsonInput()['booking_id'] ?? 0);
$pdo       = getDB();

$cek = $pdo->prepare("SELECT id FROM booking WHERE id = ? AND pasien_id = ? AND status = 'pending' LIMIT 1");
$cek->execute([$bookingId, (int) $user['id']]);
if (!$cek->fetch()) {
    jsonResponse(true, 'Tidak ada draf pending untuk dibatalkan.');
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE jadwal_slot SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);
    $pdo->prepare("DELETE FROM pembayaran WHERE booking_id = ? AND status = 'pending'")->execute([$bookingId]);
    $pdo->prepare("DELETE FROM booking WHERE id = ? AND status = 'pending'")->execute([$bookingId]);
    $pdo->commit();
    jsonResponse(true, 'Draf pesanan dibatalkan dan slot dikembalikan.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logBackendError('payment/cancel_draft', $e);
    jsonResponse(false, 'Gagal membatalkan draf.', [], 500);
}