<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$user      = requireAuth();
$bookingId = (int) ($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
    jsonResponse(false, 'ID booking tidak valid.', [], 400);
}

$pdo = getDB();
syncAgendaAndReminders($pdo);

$stmt = $pdo->prepare("
    SELECT b.*, up.nama AS pasien_nama, up.email AS pasien_email,
           ups.nama AS psikolog_nama, pp.spesialisasi, pp.alamat_praktik,
           p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status, p.paid_at
    FROM booking b
    JOIN users up ON up.id = b.pasien_id
    JOIN users ups ON ups.id = b.psikolog_id
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
    LEFT JOIN pembayaran p ON p.booking_id = b.id
    WHERE b.id = ? LIMIT 1
");
$stmt->execute([$bookingId]);
$b = $stmt->fetch();

if (!$b) {
    jsonResponse(false, 'E-Ticket tidak ditemukan.', [], 404);
}
if ($user['role'] !== 'admin' && (int) $b['pasien_id'] !== (int) $user['id'] && (int) $b['psikolog_id'] !== (int) $user['id']) {
    jsonResponse(false, 'Akses ditolak.', [], 403);
}

jsonResponse(true, 'Detail E-Ticket dimuat.', ['booking' => $b]);