<?php
declare(strict_types=1);

/**
 * Notification URL Midtrans (server-to-server).
 * Tidak memuat response.php: endpoint ini tidak memakai token CSRF karena dipanggil oleh Midtrans,
 * keaslian permintaan dijamin oleh verifikasi signature_key (SHA-512).
 */
require_once __DIR__ . '/../../config/helpers.php';

header('Content-Type: application/json; charset=utf-8');

function webhookRespond(int $code, string $message): never
{
    http_response_code($code);
    echo json_encode(['success' => $code === 200, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    webhookRespond(405, 'Metode tidak diizinkan.');
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    webhookRespond(400, 'Payload tidak valid.');
}

$orderId     = trim((string) ($payload['order_id'] ?? ''));
$statusCode  = (string) ($payload['status_code'] ?? '');
$grossAmount = (string) ($payload['gross_amount'] ?? '');
$signature   = strtolower(trim((string) ($payload['signature_key'] ?? '')));
$txStatus    = (string) ($payload['transaction_status'] ?? '');
$fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');
$payType     = (string) ($payload['payment_type'] ?? 'MIDTRANS');

if ($orderId === '' || $signature === '') {
    webhookRespond(400, 'order_id atau signature_key kosong.');
}

$pdo  = getDB();
$stmt = $pdo->prepare("
    SELECT b.id, b.total_harga, pp.midtrans_server_key
    FROM pembayaran p
    JOIN booking b ON b.id = p.booking_id
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
    WHERE p.midtrans_order_id = ?
    LIMIT 1
");
$stmt->execute([$orderId]);
$row = $stmt->fetch();

if (!$row) {
    // Draf mungkin sudah dibersihkan (lebih dari 15 menit). Catat agar admin bisa menindaklanjuti.
    error_log("[JiwaSapa webhook] order_id tidak ditemukan: {$orderId} (status {$txStatus})");
    webhookRespond(200, 'Order tidak ditemukan; sudah kedaluwarsa atau tidak dikenal.');
}

$serverKey = trim((string) ($row['midtrans_server_key'] ?: env('MIDTRANS_SERVER_KEY')));
if ($serverKey === '') {
    webhookRespond(500, 'Server key Midtrans belum dikonfigurasi.');
}

// Verifikasi signature: SHA-512(order_id + status_code + gross_amount + server_key)
$expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
if (!hash_equals($expected, $signature)) {
    error_log("[JiwaSapa webhook] signature tidak valid untuk order {$orderId}");
    webhookRespond(403, 'Signature tidak valid.');
}

if (abs((float) $grossAmount - (float) $row['total_harga']) > 0.01) {
    error_log("[JiwaSapa webhook] nominal tidak sesuai untuk order {$orderId}");
    webhookRespond(400, 'Nominal tidak sesuai dengan total pesanan.');
}

$lunas = $txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept');
if ($lunas) {
    finalizeBookingPaid($pdo, (int) $row['id'], strtoupper($payType));
    webhookRespond(200, 'Pembayaran diproses.');
}

webhookRespond(200, 'Status diterima: ' . ($txStatus !== '' ? $txStatus : 'tidak diketahui') . '.');
