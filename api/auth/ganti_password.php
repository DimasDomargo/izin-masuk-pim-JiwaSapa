<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user  = requireAuth();
$input = getJsonInput();
$lama  = (string) ($input['password_lama'] ?? '');
$baru  = (string) ($input['password_baru'] ?? '');

if ($lama === '' || strlen($baru) < 8) {
    jsonResponse(false, 'Sandi lama wajib diisi dan sandi baru minimal 8 karakter.', [], 400);
}

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
$stmt->execute([(int) $user['id']]);
$row = $stmt->fetch();

if (!$row || !password_verify($lama, $row['password_hash'])) {
    jsonResponse(false, 'Kata sandi lama tidak sesuai.', [], 400);
}

$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
    ->execute([password_hash($baru, PASSWORD_BCRYPT), (int) $user['id']]);

jsonResponse(true, 'Kata sandi berhasil diperbarui.');