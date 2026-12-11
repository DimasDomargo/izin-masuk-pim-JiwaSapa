<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/../../config/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$input = getJsonInput();
$email = strtolower(trim((string) ($input['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Masukkan alamat email yang valid.', [], 400);
}

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT id, nama, email, is_active FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$u = $stmt->fetch();

if (!$u || (int) $u['is_active'] !== 1) {
    jsonResponse(false, 'Email tidak ditemukan atau akun tidak aktif.', [], 404);
}

$tempPass = 'JS-' . strtoupper(bin2hex(random_bytes(4)));
$namaAman = htmlspecialchars($u['nama'], ENT_QUOTES, 'UTF-8');
$mailRes  = sendJiwaMail(
    $u['email'],
    $u['nama'],
    'Kata Sandi Sementara JiwaSapa',
    "<p>Halo {$namaAman},</p><p>Kata sandi sementara Anda adalah: <b>{$tempPass}</b></p><p>Segera ganti kata sandi melalui menu Pengaturan Profil setelah masuk.</p>"
);

if (!$mailRes['sent']) {
    jsonResponse(false, 'Pengiriman email gagal (mode offline/SMTP belum aktif). Silakan hubungi Admin untuk Reset Password Manual.', [], 503);
}

$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
    ->execute([password_hash($tempPass, PASSWORD_BCRYPT), (int) $u['id']]);

jsonResponse(true, 'Kata sandi sementara telah dikirim ke alamat Gmail Anda.');