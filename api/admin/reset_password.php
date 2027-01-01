<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}
$admin = requireRole('admin');

$input  = getJsonInput();
$userId = (int) ($input['user_id'] ?? 0);
$pass   = (string) ($input['password_baru'] ?? '');

if ($userId <= 0 || strlen($pass) < 8 || strlen($pass) > 72) {
    jsonResponse(false, 'ID pengguna wajib valid dan kata sandi baru 8–72 karakter.', [], 400);
}

try {
    $pdo  = getDB();
    $cek  = $pdo->prepare('SELECT id, role, is_active FROM users WHERE id = ? LIMIT 1');
    $cek->execute([$userId]);
    $target = $cek->fetch();
    if (!$target) {
        jsonResponse(false, 'Pengguna tidak ditemukan.', [], 404);
    }
    if ((int) $target['is_active'] !== 1) {
        jsonResponse(false, 'Tidak dapat mereset kata sandi akun yang sudah dinonaktifkan/dianonimkan.', [], 400);
    }

    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($pass, PASSWORD_BCRYPT), $userId]);

    logAdminAudit('manual_reset_password', (int) $admin['id'], [
        'target_user_id' => $userId,
        'target_role'    => $target['role'],
    ]);
    jsonResponse(true, 'Kata sandi pengguna berhasil direset secara manual.');
} catch (Throwable $e) {
    logBackendError('admin/reset_password', $e);
    jsonResponse(false, 'Gagal mereset kata sandi pengguna.', [], 500);
}
