<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$input    = getJsonInput();
$email    = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

if ($email === '' || $password === '') {
    jsonResponse(false, 'Email dan kata sandi wajib diisi.', [], 400);
}

$ip      = clientIp();
$acctKey = $ip . '|' . $email;

// Cek kuota gagal login tanpa langsung mencatat hit sebelum verifikasi sandi
enforceRateLimit('auth_login_ip', $ip, 12, 900, false, 'Terlalu banyak percobaan login gagal dari jaringan ini. Tunggu beberapa menit.');
enforceRateLimit('auth_login_acct', $acctKey, 5, 900, false, 'Terlalu banyak percobaan login gagal untuk email ini. Tunggu 15 menit.');

try {
    $pdo = getDB();
    ensureEnvAccounts($pdo);

    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, role, is_active FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        recordRateLimitHit('auth_login_ip', $ip, 900);
        recordRateLimitHit('auth_login_acct', $acctKey, 900);
        jsonResponse(false, 'Email atau kata sandi salah.', [], 401);
    }

    if ((int) $user['is_active'] !== 1) {
        jsonResponse(false, 'Akun dinonaktifkan atau telah dianonimkan.', [], 403);
    }

    clearRateLimit('auth_login_acct', $acctKey);
    session_regenerate_id(true);
    $sessionUser = setAuthSession($user);

    jsonResponse(true, 'Berhasil masuk ke JiwaSapa.', ['user' => $sessionUser]);
} catch (Throwable $e) {
    logBackendError('auth/login', $e);
    jsonResponse(false, 'Terjadi kesalahan saat memproses login.', [], 500);
}
