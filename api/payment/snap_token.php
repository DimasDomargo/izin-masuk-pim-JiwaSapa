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
cleanupExpiredDrafts($pdo);

$stmt = $pdo->prepare("
    SELECT b.*, p.midtrans_order_id, pp.midtrans_server_key, pp.midtrans_client_key, u.nama AS pasien_nama, u.email AS pasien_email
    FROM booking b
    JOIN pembayaran p ON p.booking_id = b.id
    JOIN users u ON u.id = b.pasien_id
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
    WHERE b.id = ? AND b.pasien_id = ? AND b.status = 'pending'
    LIMIT 1
");
$stmt->execute([$bookingId, (int) $user['id']]);
$row = $stmt->fetch();
if (!$row) {
    jsonResponse(false, 'Draf pesanan pending tidak ditemukan atau sudah kedaluwarsa (15 menit).', [], 404);
}

$simMode = strtolower(env('MIDTRANS_SIMULATION_MODE', 'true')) === 'true';
if ($simMode) {
    jsonResponse(true, 'Mode simulasi lokal aktif.', [
        'simulation_mode'   => true,
        'booking_id'        => $bookingId,
        'midtrans_order_id' => $row['midtrans_order_id'],
        'total_harga'       => (int) $row['total_harga'],
    ]);
}

$serverKey = trim((string) ($row['midtrans_server_key'] ?: env('MIDTRANS_SERVER_KEY')));
$clientKey = trim((string) ($row['midtrans_client_key'] ?: env('MIDTRANS_CLIENT_KEY')));
if ($serverKey === '' || str_contains($serverKey, 'xxxx')) {
    jsonResponse(false, 'MIDTRANS_SERVER_KEY belum dikonfigurasi. Aktifkan MIDTRANS_SIMULATION_MODE=true di Portal Admin untuk mode lokal.', [], 500);
}

$payload = [
    'transaction_details' => [
        'order_id'     => $row['midtrans_order_id'],
        'gross_amount' => (int) $row['total_harga'],
    ],
    'customer_details' => [
        'first_name' => $row['pasien_nama'],
        'email'      => $row['pasien_email'],
    ],
];

$ch = curl_init(midtransSnapBase() . '/snap/v1/transactions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Basic ' . base64_encode($serverKey . ':'),
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
]);
$resRaw  = curl_exec($ch);
$curlErr = curl_error($ch);
$code    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resRaw === false) {
    jsonResponse(false, 'Gagal terhubung ke Midtrans Sandbox: ' . $curlErr, [], 502);
}

$decoded = json_decode($resRaw, true);
if ($code >= 200 && $code < 300 && !empty($decoded['token'])) {
    jsonResponse(true, 'Snap Token Midtrans Sandbox siap.', [
        'simulation_mode'   => false,
        'snap_token'        => $decoded['token'],
        'client_key'        => $clientKey,
        'snap_js_url'       => midtransSnapBase() . '/snap/snap.js',
        'midtrans_order_id' => $row['midtrans_order_id'],
    ]);
}

jsonResponse(false, 'Gagal meminta Snap Token Midtrans Sandbox. Coba aktifkan mode simulasi di Portal Admin.', [], 502);