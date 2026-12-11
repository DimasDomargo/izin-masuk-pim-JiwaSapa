<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}
requireRole('admin');

$input  = getJsonInput();
$userId = (int) ($input['user_id'] ?? 0);
$pass   = (string) ($input['password_baru'] ?? '');

if ($userId <= 0 || strlen($pass) < 8) {
    jsonResponse(false, 'ID pengguna wajib valid dan kata sandi baru minimal 8 karakter.', [], 400);
}

$pdo = getDB();
$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
    ->execute([password_hash($pass, PASSWORD_BCRYPT), $userId]);

jsonResponse(true, 'Kata sandi pengguna berhasil direset secara manual.');