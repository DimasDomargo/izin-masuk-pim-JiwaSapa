<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';

function setAuthSession(array $userRow): array
{
    $normalized = [
        'id'    => (int) $userRow['id'],
        'nama'  => (string) $userRow['nama'],
        'email' => strtolower((string) $userRow['email']),
        'role'  => (string) $userRow['role'],
    ];
    $_SESSION['user_id'] = $normalized['id'];
    $_SESSION['role']    = $normalized['role'];
    $_SESSION['user']    = $normalized;
    return $normalized;
}

function ensureEnvAccounts(?PDO $pdo = null): void
{
    $pdo = $pdo ?? getDB();

    // Pastikan composite index performa otomatis terpasang 1x per siklus hidup server/container
    $idxMarker = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'jiwasapa_idx_v2_' . md5(env('DB_HOST') . ':' . env('DB_PORT') . ':' . env('DB_NAME')) . '.ok';
    if (!is_file($idxMarker)) {
        try {
            require_once __DIR__ . '/../../scripts/apply_indexes.php';
            ensurePerformanceIndexes($pdo);
            @file_put_contents($idxMarker, (string) time());
        } catch (Throwable $e) {
            error_log('[JiwaSapa ERROR] [bootstrap/indexes] ' . $e->getMessage());
        }
    }

    $adminEmail = strtolower(trim(env('ADMIN_EMAIL')));
    $adminPass  = env('ADMIN_PASSWORD');
    $adminNama  = trim(env('ADMIN_NAMA', 'Admin JiwaSapa'));

    if ($adminEmail !== '' && $adminPass !== '') {
        $cek = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
        $cek->execute([$adminEmail]);
        if (!$cek->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'admin', 1)");
            $stmt->execute([$adminNama, $adminEmail, password_hash($adminPass, PASSWORD_BCRYPT)]);
        }
    }
}
