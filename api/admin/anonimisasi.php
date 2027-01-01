<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}
$admin = requireRole('admin');

$userId = (int) (getJsonInput()['user_id'] ?? 0);
if ($userId <= 0) {
    jsonResponse(false, 'ID pengguna tidak valid.', [], 400);
}

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT id, role, is_active FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$u = $stmt->fetch();

if (!$u || $u['role'] !== 'pasien') {
    jsonResponse(false, 'Anonimisasi hanya berlaku untuk akun pasien.', [], 400);
}

$cek = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE pasien_id = ? AND status IN ('pending', 'paid')");
$cek->execute([$userId]);
if ((int) $cek->fetchColumn() > 0) {
    jsonResponse(false, 'Tidak dapat menganonimkan akun: pasien masih memiliki sesi aktif atau menunggu pembayaran.', [], 409);
}

try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM catatan_harian WHERE pasien_id = ?')->execute([$userId]);
    $pdo->prepare('DELETE FROM notifikasi WHERE user_id = ?')->execute([$userId]);
    $pdo->prepare('UPDATE users SET nama = ?, email = ?, password_hash = ?, is_active = 0 WHERE id = ?')
        ->execute(["Pengguna Anonim #{$userId}", "anonim_{$userId}@deleted.local", password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT), $userId]);
    $pdo->commit();
    logAdminAudit('user_anonymize', (int) $admin['id'], ['target_user_id' => $userId]);
    jsonResponse(true, "Akun pasien #{$userId} berhasil dianonimkan secara atomik.");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logBackendError('admin/anonimisasi', $e);
    jsonResponse(false, 'Gagal menganonimkan akun.', [], 500);
}
