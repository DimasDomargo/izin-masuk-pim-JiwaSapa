<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/bootstrap.php';

try {
    $pdo = getDB();
    ensureEnvAccounts($pdo);

    if (!empty($_SESSION['user']['id'])) {
        $stmt = $pdo->prepare('SELECT id, nama, email, role, is_active FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user']['id']]);
        $freshUser = $stmt->fetch();

        if ($freshUser && (int) $freshUser['is_active'] === 1) {
            $sessionUser = setAuthSession($freshUser);
            jsonResponse(true, 'Sesi aktif.', [
                'authenticated' => true,
                'user'          => $sessionUser,
            ]);
        }

        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    jsonResponse(true, 'Belum masuk.', [
        'authenticated' => false,
        'user'          => null,
    ]);
} catch (Throwable $e) {
    logBackendError('auth/session', $e);
    jsonResponse(false, 'Gagal memverifikasi sesi.', [
        'authenticated' => false,
        'user'          => null,
    ], 500);
}