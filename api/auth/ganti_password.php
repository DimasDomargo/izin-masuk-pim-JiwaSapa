<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user  = requireAuth();
$uid   = (int) $user['id'];
$input = getJsonInput();
$lama  = (string) ($input['password_lama'] ?? '');
$baru  = (string) ($input['password_baru'] ?? '');

if ($lama === '' || strlen($baru) < 8 || strlen($baru) > 72) {
    jsonResponse(false, 'Sandi lama wajib diisi dan sandi baru harus 8–72 karakter.', [], 400);
}

enforceRateLimit('auth_change_pw', 'u_' . $uid, 5, 900, false, 'Terlalu banyak percobaan ganti sandi yang gagal. Tunggu 15 menit.');

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($lama, (string) $row['password_hash'])) {
        recordRateLimitHit('auth_change_pw', 'u_' . $uid, 900);
        jsonResponse(false, 'Kata sandi lama tidak sesuai.', [], 400);
    }

    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($baru, PASSWORD_BCRYPT), $uid]);

    clearRateLimit('auth_change_pw', 'u_' . $uid);
    session_regenerate_id(true);
    jsonResponse(true, 'Kata sandi berhasil diperbarui.');
} catch (Throwable $e) {
    logBackendError('auth/ganti_password', $e);
    jsonResponse(false, 'Gagal memperbarui kata sandi.', [], 500);
}
