<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user      = requireRole('pasien');
$bookingId = (int) (getJsonInput()['booking_id'] ?? 0);
$pdo       = getDB();
syncAgendaAndReminders($pdo);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM booking WHERE id = ? AND pasien_id = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$bookingId, (int) $user['id']]);
    $b = $stmt->fetch();

    if (!$b || $b['status'] !== 'paid') {
        $pdo->rollBack();
        jsonResponse(false, 'Hanya pesanan aktif (paid) milik Anda yang dapat dibatalkan.', [], 400);
    }
    if (strtotime($b['waktu_mulai']) <= time()) {
        $pdo->rollBack();
        jsonResponse(false, 'Sesi yang sudah dimulai atau selesai tidak dapat dibatalkan.', [], 400);
    }

    $pdo->prepare("UPDATE booking SET status = 'cancelled_no_refund', cancelled_at = NOW() WHERE id = ?")->execute([$bookingId]);
    $pdo->prepare("UPDATE pembayaran SET status = 'forfeited' WHERE booking_id = ?")->execute([$bookingId]);
    $pdo->prepare("UPDATE jadwal_slot SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);

    pushNotif($pdo, (int) $b['pasien_id'], 'Sesi Dibatalkan (0% Refund)', "Pesanan {$b['kode_booking']} telah dibatalkan tanpa pengembalian dana.", "public/eticket.php?booking_id={$bookingId}");
    pushNotif($pdo, (int) $b['psikolog_id'], 'Pasien Membatalkan Sesi', "Pesanan {$b['kode_booking']} dibatalkan oleh pasien. Slot kembali tersedia.", 'public/jadwal.php');
    $pdo->commit();

    jsonResponse(true, 'Sesi dibatalkan (0% refund) dan slot telah dibuka kembali.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logBackendError('booking/cancel_pasien', $e);
    jsonResponse(false, 'Gagal membatalkan sesi.', [], 500);
}