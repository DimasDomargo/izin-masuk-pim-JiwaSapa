<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/crypto.php';
require_once __DIR__ . '/../../config/response.php';

$user   = requireRole('pasien');
$userId = (int) $user['id'];
$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT id, tanggal, mood_level, isi_terenkripsi, created_at FROM catatan_harian WHERE pasien_id = ? ORDER BY tanggal DESC, id DESC LIMIT 60');
    $stmt->execute([$userId]);
    $items = [];
    foreach ($stmt->fetchAll() as $r) {
        $plain = decryptJournal($r['isi_terenkripsi'], $userId);
        $decoded = json_decode($plain, true);
        if (is_array($decoded) && array_key_exists('catatan', $decoded)) {
            $pemicu  = is_array($decoded['pemicu'] ?? null) ? $decoded['pemicu'] : [];
            $catatan = (string) $decoded['catatan'];
        } else {
            $pemicu  = [];
            $catatan = $plain;
        }
        $items[] = [
            'id'              => (int) $r['id'],
            'tanggal'         => $r['tanggal'],
            'mood_level'      => (int) $r['mood_level'],
            'pemicu'          => $pemicu,
            'catatan'         => $catatan,
            'cipher_preview'  => substr($r['isi_terenkripsi'], 0, 48) . '...',
            'created_at'      => $r['created_at'],
        ];
    }
    jsonResponse(true, 'Jurnal mood berhasil dimuat.', ['items' => $items]);
}

$input = getJsonInput();

if ($method === 'POST') {
    $mood    = (int) ($input['mood_level'] ?? 3);
    $tanggal = trim((string) ($input['tanggal'] ?? date('Y-m-d')));
    $pemicu  = is_array($input['pemicu'] ?? null) ? array_values($input['pemicu']) : [];
    $catatan = trim((string) ($input['catatan'] ?? ''));

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        jsonResponse(false, 'Format tanggal tidak valid.', [], 400);
    }
    if ($mood < 1 || $mood > 5) {
        jsonResponse(false, 'Skala mood harus antara 1 sampai 5.', [], 400);
    }
    $payload = json_encode(['pemicu' => $pemicu, 'catatan' => $catatan], JSON_UNESCAPED_UNICODE);
    $cipher  = encryptJournal((string) $payload, $userId);

    $stmt = $pdo->prepare('INSERT INTO catatan_harian (pasien_id, tanggal, mood_level, isi_terenkripsi) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $tanggal, $mood, $cipher]);
    jsonResponse(true, 'Jurnal mood berhasil disimpan & dienkripsi AES-256-CBC.', ['id' => (int) $pdo->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $id      = (int) ($input['id'] ?? 0);
    $mood    = (int) ($input['mood_level'] ?? 3);
    $pemicu  = is_array($input['pemicu'] ?? null) ? array_values($input['pemicu']) : [];
    $catatan = trim((string) ($input['catatan'] ?? ''));

    if ($id <= 0 || $mood < 1 || $mood > 5) {
        jsonResponse(false, 'Data pembaruan jurnal tidak valid.', [], 400);
    }
    $payload = json_encode(['pemicu' => $pemicu, 'catatan' => $catatan], JSON_UNESCAPED_UNICODE);
    $cipher  = encryptJournal((string) $payload, $userId);

    $stmt = $pdo->prepare('UPDATE catatan_harian SET mood_level = ?, isi_terenkripsi = ? WHERE id = ? AND pasien_id = ?');
    $stmt->execute([$mood, $cipher, $id, $userId]);
    jsonResponse(true, 'Catatan jurnal berhasil diperbarui.');
}

if ($method === 'DELETE') {
    $id = (int) ($input['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) {
        jsonResponse(false, 'ID jurnal tidak valid.', [], 400);
    }
    $pdo->prepare('DELETE FROM catatan_harian WHERE id = ? AND pasien_id = ?')->execute([$id, $userId]);
    jsonResponse(true, 'Catatan jurnal berhasil dihapus.');
}

jsonResponse(false, 'Metode tidak diizinkan.', [], 405);