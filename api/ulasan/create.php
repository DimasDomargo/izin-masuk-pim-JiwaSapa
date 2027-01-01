<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user      = requireRole('pasien');
$input     = getJsonInput();
$bookingId = (int) ($input['booking_id'] ?? 0);
$rating    = (int) ($input['rating'] ?? 0);
$komentar  = trim((string) ($input['komentar'] ?? ''));

if ($bookingId <= 0 || $rating < 1 || $rating > 5 || mb_strlen($komentar) > 2000) {
    jsonResponse(false, 'Rating bintang (1–5) wajib dipilih dan komentar maksimal 2.000 karakter.', [], 400);
}

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT id, psikolog_id, status FROM booking WHERE id = ? AND pasien_id = ? LIMIT 1");
$stmt->execute([$bookingId, (int) $user['id']]);
$b = $stmt->fetch();

if (!$b || $b['status'] !== 'completed') {
    jsonResponse(false, 'Ulasan hanya dapat diberikan untuk sesi yang telah selesai.', [], 400);
}

try {
    $pdo->prepare('INSERT INTO ulasan (booking_id, pasien_id, psikolog_id, rating, komentar) VALUES (?, ?, ?, ?, ?)')
        ->execute([$bookingId, (int) $user['id'], (int) $b['psikolog_id'], $rating, $komentar !== '' ? $komentar : null]);
    jsonResponse(true, 'Terima kasih atas ulasanmu!', [], 201);
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        jsonResponse(false, 'Ulasan untuk sesi ini sudah pernah dikirim.', [], 409);
    }
    logBackendError('ulasan/create_pdo', $e);
    jsonResponse(false, 'Gagal menyimpan ulasan.', [], 500);
} catch (Throwable $e) {
    logBackendError('ulasan/create', $e);
    jsonResponse(false, 'Gagal menyimpan ulasan.', [], 500);
}
