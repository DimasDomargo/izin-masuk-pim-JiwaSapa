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

try {
    $pdo = getDB();
    ensureEnvAccounts($pdo);

    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, role, is_active FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        jsonResponse(false, 'Email atau kata sandi salah.', [], 401);
    }

    if ((int) $user['is_active'] !== 1) {
        jsonResponse(false, 'Akun dinonaktifkan atau telah dianonimkan.', [], 403);
    }

    session_regenerate_id(true);
    $sessionUser = setAuthSession($user);

    jsonResponse(true, 'Berhasil masuk ke JiwaSapa.', ['user' => $sessionUser]);
} catch (Throwable $e) {
    jsonResponse(false, 'Terjadi kesalahan saat memproses login.', [], 500);
}