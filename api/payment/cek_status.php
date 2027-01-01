<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$user      = requireRole('pasien');
$bookingId = (int) ($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
    jsonResponse(false, 'ID booking tidak valid.', [], 400);
}
$pdo = getDB();

$stmt = $pdo->prepare("
    SELECT b.id, b.status, p.midtrans_order_id, pp.midtrans_server_key
    FROM booking b
    JOIN pembayaran p ON p.booking_id = b.id
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
    WHERE b.id = ? AND b.pasien_id = ? LIMIT 1
");
$stmt->execute([$bookingId, (int) $user['id']]);
$row = $stmt->fetch();
if (!$row) {
    jsonResponse(false, 'Transaksi tidak ditemukan.', [], 404);
}
if ($row['status'] === 'paid') {
    jsonResponse(true, 'Pembayaran sudah berstatus lunas.', ['status' => 'paid']);
}

$serverKey = trim((string) env('MIDTRANS_SERVER_KEY'));
if ($serverKey === '' || str_contains($serverKey, 'xxxx')) {
    jsonResponse(false, 'MIDTRANS_SERVER_KEY belum dikonfigurasi.', [], 500);
}

$res = httpRequest('GET', midtransApiBase() . '/v2/' . urlencode((string) $row['midtrans_order_id']) . '/status', null, [
    'Accept: application/json',
    'Authorization: Basic ' . base64_encode($serverKey . ':'),
]);
if ($res['error'] !== null && $res['body'] === '') {
    jsonResponse(false, 'Gagal menghubungi Midtrans: ' . $res['error'], [], 502);
}
$data = json_decode($res['body'], true);

$txStatus    = (string) ($data['transaction_status'] ?? '');
$fraudStatus = (string) ($data['fraud_status'] ?? 'accept');
$lunas       = $txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept');

if ($lunas) {
    $metode = strtoupper((string) ($data['payment_type'] ?? 'Midtrans Sandbox'));
    finalizeBookingPaid($pdo, $bookingId, $metode);
    jsonResponse(true, 'Pembayaran terverifikasi lunas oleh Midtrans.', ['status' => 'paid']);
}

jsonResponse(false, 'Status pembayaran Midtrans saat ini: ' . ($txStatus ?: 'pending'), ['status' => $txStatus ?: 'pending'], 202);
