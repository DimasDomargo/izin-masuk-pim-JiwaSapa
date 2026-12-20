<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$user   = requireAuth();
$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if ($user['role'] === 'admin') {
        $rows = $pdo->query("
            SELECT t.*, u.nama AS user_nama, u.email AS user_email, u.role AS user_role, u.is_active AS user_active
            FROM tiket_bantuan t
            JOIN users u ON u.id = t.user_id
            ORDER BY FIELD(t.status, 'open', 'answered', 'closed'), t.created_at DESC
        ")->fetchAll();
    } else {
        $stmt = $pdo->prepare('SELECT * FROM tiket_bantuan WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([(int) $user['id']]);
        $rows = $stmt->fetchAll();
    }
    jsonResponse(true, 'Daftar tiket bantuan dimuat.', ['items' => $rows]);
}

if ($method === 'POST') {
    $input = getJsonInput();
    if ($user['role'] === 'admin' && !empty($input['tiket_id']) && ($input['aksi'] ?? '') === 'tutup') {
        $tiketId = (int) $input['tiket_id'];
        $cekTutup = $pdo->prepare('SELECT id FROM tiket_bantuan WHERE id = ? LIMIT 1');
        $cekTutup->execute([$tiketId]);
        if (!$cekTutup->fetch()) {
            jsonResponse(false, 'Tiket tidak ditemukan.', [], 404);
        }
        $pdo->prepare("UPDATE tiket_bantuan SET status = 'closed' WHERE id = ?")->execute([$tiketId]);
        jsonResponse(true, 'Tiket ditutup.');
    }

    if ($user['role'] === 'admin' && !empty($input['tiket_id'])) {
        $tiketId = (int) $input['tiket_id'];
        $balasan = trim((string) ($input['balasan_admin'] ?? ''));
        if ($balasan === '') {
            jsonResponse(false, 'Isi balasan admin wajib diisi.', [], 400);
        }
        $cek = $pdo->prepare('SELECT user_id, subjek FROM tiket_bantuan WHERE id = ? LIMIT 1');
        $cek->execute([$tiketId]);
        $tk = $cek->fetch();
        if (!$tk) jsonResponse(false, 'Tiket tidak ditemukan.', [], 404);

        $pdo->prepare("UPDATE tiket_bantuan SET balasan_admin = ?, status = 'answered' WHERE id = ?")->execute([$balasan, $tiketId]);
        pushNotif($pdo, (int) $tk['user_id'], 'Balasan Tiket Bantuan', "Admin membalas tiket \"{$tk['subjek']}\": {$balasan}", 'public/informasi.php');
        jsonResponse(true, 'Balasan tiket terkirim dan notifikasi lonceng pengguna telah diperbarui.');
    }

    $subjek = trim((string) ($input['subjek'] ?? ''));
    $pesan  = trim((string) ($input['pesan'] ?? ''));
    if ($subjek === '' || $pesan === '') {
        jsonResponse(false, 'Subjek dan pesan tiket wajib diisi.', [], 400);
    }
    $pdo->prepare("INSERT INTO tiket_bantuan (user_id, subjek, pesan, status) VALUES (?, ?, ?, 'open')")
        ->execute([(int) $user['id'], $subjek, $pesan]);

    jsonResponse(true, 'Tiket bantuan berhasil dikirim.', ['id' => (int) $pdo->lastInsertId()], 201);
}

jsonResponse(false, 'Metode tidak diizinkan.', [], 405);