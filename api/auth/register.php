<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$input    = getJsonInput();
$nama     = trim((string) ($input['nama'] ?? ''));
$email    = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');
$setuju   = !empty($input['setuju_kebijakan']);

if ($nama === '' || mb_strlen($nama) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, '@gmail.com') || strlen($password) < 8 || strlen($password) > 72) {
    jsonResponse(false, 'Pastikan nama (maks. 120 karakter), alamat @gmail.com aktif valid, dan kata sandi 8–72 karakter.', [], 400);
}
if (!$setuju) {
    jsonResponse(false, 'Anda wajib menyetujui Kebijakan Privasi & Ketentuan Layanan.', [], 400);
}

enforceRateLimit('auth_register_ip', clientIp(), 5, 900, true, 'Terlalu banyak pendaftaran akun dari jaringan ini. Coba lagi dalam 15 menit.');

try {
    $pdo = getDB();
    $cek = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
    $cek->execute([$email]);
    if ($cek->fetch()) {
        jsonResponse(false, 'Alamat Gmail sudah terdaftar.', [], 409);
    }

    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'pasien', 1)");
    $stmt->execute([$nama, $email, password_hash($password, PASSWORD_BCRYPT)]);
    $newId = (int) $pdo->lastInsertId();

    session_regenerate_id(true);
    $sessionUser = setAuthSession([
        'id'    => $newId,
        'nama'  => $nama,
        'email' => $email,
        'role'  => 'pasien',
    ]);

    jsonResponse(true, 'Pendaftaran pasien berhasil.', ['user' => $sessionUser], 201);
} catch (PDOException $e) {
    if ((string) $e->getCode() === '23000') {
        jsonResponse(false, 'Alamat Gmail sudah terdaftar.', [], 409);
    }
    logBackendError('auth/register_pdo', $e);
    jsonResponse(false, 'Terjadi kesalahan saat mendaftarkan akun.', [], 500);
} catch (Throwable $e) {
    logBackendError('auth/register', $e);
    jsonResponse(false, 'Terjadi kesalahan server.', [], 500);
}
