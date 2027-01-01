<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/../../config/pdf_ticket.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user      = requireAuth();
$bookingId = (int) ($_GET['booking_id'] ?? 0);
if ($bookingId <= 0) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Parameter booking_id wajib diisi.';
    exit;
}

$pdo = getDB();
syncAgendaAndReminders($pdo);

$stmt = $pdo->prepare("
    SELECT b.*,
           up.nama AS pasien_nama, up.email AS pasien_email,
           ups.nama AS psikolog_nama,
           pp.spesialisasi, pp.alamat_praktik,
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
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'E-Ticket tidak ditemukan.';
    exit;
}

$uid = (int) $user['id'];
if ($user['role'] !== 'admin' && (int) $b['pasien_id'] !== $uid && (int) $b['psikolog_id'] !== $uid) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Akses ditolak ke E-Ticket pengguna lain.';
    exit;
}

$pdfBytes = buildEticketPdfBinary($b);
$safeCode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($b['kode_booking'] ?? 'JiwaSapa')) ?: 'JiwaSapa';
$filename = "E-Ticket-{$safeCode}.pdf";
$inline   = isset($_GET['preview']) && $_GET['preview'] === '1';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
header('Cache-Control: private, no-cache, must-revalidate');
echo $pdfBytes;
exit;
