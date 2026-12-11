<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

requireRole('admin');

$input    = getJsonInput();
$nama     = trim((string) ($input['nama'] ?? ''));
$email    = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    jsonResponse(false, 'Nama, email valid, dan kata sandi awal minimal 8 karakter wajib diisi.', [], 400);
}

try {
    $pdo = getDB();
    $cek = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1');
    $cek->execute([$email]);
    if ($cek->fetch()) {
        jsonResponse(false, 'Email sudah terdaftar di sistem.', [], 409);
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'psikolog', 1)");
    $stmt->execute([$nama, $email, password_hash($password, PASSWORD_BCRYPT)]);
    $psikologId = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO profil_psikolog (psikolog_id) VALUES (?)')->execute([$psikologId]);
    $pdo->commit();

    ensure28DaySlots($pdo, $psikologId);

    jsonResponse(true, 'Akun psikolog berhasil dibuat. Minta psikolog melengkapi profil & tarif agar tampil di katalog.', [
        'psikolog_id' => $psikologId,
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Gagal membuat akun psikolog.', [], 500);
}