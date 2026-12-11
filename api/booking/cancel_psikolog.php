<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$psi       = requireRole('psikolog');
$bookingId = (int) (getJsonInput()['booking_id'] ?? 0);
$pdo       = getDB();
syncAgendaAndReminders($pdo);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM booking WHERE id = ? AND psikolog_id = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$bookingId, (int) $psi['id']]);
    $b = $stmt->fetch();

    if (!$b || $b['status'] !== 'paid') {
        $pdo->rollBack();
        jsonResponse(false, 'Hanya pesanan aktif (paid) milik Anda yang dapat dibatalkan.', [], 400);
    }
    if (strtotime($b['waktu_mulai']) <= time()) {
        $pdo->rollBack();
        jsonResponse(false, 'Sesi yang sudah dimulai atau selesai tidak dapat dibatalkan.', [], 400);
    }

    $pdo->prepare("UPDATE booking SET status = 'cancelled_refund', cancelled_at = NOW() WHERE id = ?")->execute([$bookingId]);
    $pdo->prepare("UPDATE pembayaran SET status = 'refunded_100' WHERE booking_id = ?")->execute([$bookingId]);
    $pdo->prepare("UPDATE jadwal_slot SET status = 'blocked', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);

    pushNotif($pdo, (int) $b['pasien_id'], 'Sesi Dibatalkan Psikolog (100% Refund)', "Psikolog berhalangan pada sesi {$b['kode_booking']}. Pengembalian dana penuh 100% tercatat untuk diproses Admin.", "public/eticket.php?booking_id={$bookingId}");
    $pdo->commit();

    jsonResponse(true, 'Sesi dibatalkan dengan status 100% refund dan slot dikunci.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Gagal membatalkan sesi.', [], 500);
}