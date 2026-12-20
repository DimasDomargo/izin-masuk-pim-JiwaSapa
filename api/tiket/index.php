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
        $cek = $pdo->prepare('SELECT t.user_id, t.subjek, u.nama, u.email FROM tiket_bantuan t JOIN users u ON u.id = t.user_id WHERE t.id = ? LIMIT 1');
        $cek->execute([$tiketId]);
        $tk = $cek->fetch();
        if (!$tk) jsonResponse(false, 'Tiket tidak ditemukan.', [], 404);

        $pdo->prepare("UPDATE tiket_bantuan SET balasan_admin = ?, status = 'answered' WHERE id = ?")->execute([$balasan, $tiketId]);
        pushNotif($pdo, (int) $tk['user_id'], 'Balasan Tiket Bantuan', "Admin membalas tiket \"{$tk['subjek']}\": {$balasan}", 'public/informasi.php');

        // Email ke pengguna; kegagalan SMTP tidak membatalkan balasan yang sudah tersimpan
        $html = '<h3>Balasan tiket bantuan JiwaSapa</h3><p>Halo ' . htmlspecialchars((string) $tk['nama'], ENT_QUOTES, 'UTF-8')
            . ', tiket Anda "<b>' . htmlspecialchars((string) $tk['subjek'], ENT_QUOTES, 'UTF-8') . '</b>" telah dibalas:</p><blockquote>'
            . nl2br(htmlspecialchars($balasan, ENT_QUOTES, 'UTF-8')) . '</blockquote>';
        $mail = sendJiwaMail((string) $tk['email'], (string) $tk['nama'], 'Balasan tiket bantuan JiwaSapa', $html);
        jsonResponse(true, 'Balasan tiket terkirim dan notifikasi lonceng pengguna telah diperbarui.' . ($mail['sent'] ? ' Email juga dikirim.' : ' Email belum terkirim: ' . $mail['error']));
    }

    $subjek = trim((string) ($input['subjek'] ?? ''));
    $pesan  = trim((string) ($input['pesan'] ?? ''));
    if ($subjek === '' || $pesan === '') {
        jsonResponse(false, 'Subjek dan pesan tiket wajib diisi.', [], 400);
    }
    $pdo->prepare("INSERT INTO tiket_bantuan (user_id, subjek, pesan, status) VALUES (?, ?, ?, 'open')")
        ->execute([(int) $user['id'], $subjek, $pesan]);
    $tiketBaruId = (int) $pdo->lastInsertId();

    // Beri tahu admin lewat email; Reply-To diarahkan ke pengguna agar admin bisa langsung membalas
    $adminEmail = trim(env('ADMIN_EMAIL'));
    if ($adminEmail !== '') {
        $html = '<h3>Tiket bantuan baru #' . $tiketBaruId . '</h3><p><b>Dari:</b> '
            . htmlspecialchars((string) $user['nama'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') . ')</p>'
            . '<p><b>Subjek:</b> ' . htmlspecialchars($subjek, ENT_QUOTES, 'UTF-8') . '</p><blockquote>'
            . nl2br(htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8')) . '</blockquote>';
        sendJiwaMail($adminEmail, 'Admin JiwaSapa', 'Tiket bantuan baru: ' . $subjek, $html, (string) $user['email'], (string) $user['nama']);
    }

    jsonResponse(true, 'Tiket bantuan berhasil dikirim.', ['id' => $tiketBaruId], 201);
}

jsonResponse(false, 'Metode tidak diizinkan.', [], 405);