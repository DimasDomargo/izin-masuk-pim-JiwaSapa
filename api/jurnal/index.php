<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/crypto.php';
require_once __DIR__ . '/../../config/response.php';

$user   = requireRole('pasien');
$userId = (int) $user['id'];
$pdo    = getDB();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $pg = getPaginationParams(60, 200);

        $cStmt = $pdo->prepare('SELECT COUNT(*) FROM catatan_harian WHERE pasien_id = ?');
        $cStmt->execute([$userId]);
        $total = (int) $cStmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT id, tanggal, mood_level, isi_terenkripsi, created_at FROM catatan_harian WHERE pasien_id = ? ORDER BY tanggal DESC, id DESC LIMIT ? OFFSET ?');
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $pg['limit'], PDO::PARAM_INT);
        $stmt->bindValue(3, $pg['offset'], PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        foreach ($stmt->fetchAll() as $r) {
            $plain   = decryptJournal((string) $r['isi_terenkripsi'], $userId);
            $decoded = json_decode($plain, true);
            if (is_array($decoded) && array_key_exists('catatan', $decoded)) {
                $pemicu  = is_array($decoded['pemicu'] ?? null) ? $decoded['pemicu'] : [];
                $catatan = (string) $decoded['catatan'];
            } else {
                $pemicu  = [];
                $catatan = $plain;
            }
            $items[] = [
                'id'             => (int) $r['id'],
                'tanggal'        => $r['tanggal'],
                'mood_level'     => (int) $r['mood_level'],
                'pemicu'         => $pemicu,
                'catatan'        => $catatan,
                'cipher_preview' => substr((string) $r['isi_terenkripsi'], 0, 48) . '...',
                'created_at'     => $r['created_at'],
            ];
        }
        jsonResponse(true, 'Jurnal mood berhasil dimuat.', [
            'items'      => $items,
            'pagination' => [
                'total'  => $total,
                'limit'  => $pg['limit'],
                'offset' => $pg['offset'],
                'page'   => $pg['page'],
            ],
        ]);
    }

    $input = getJsonInput();

    if ($method === 'POST') {
        $mood    = (int) ($input['mood_level'] ?? 3);
        $tanggal = trim((string) ($input['tanggal'] ?? date('Y-m-d')));
        $pemicu  = is_array($input['pemicu'] ?? null) ? array_slice(array_values($input['pemicu']), 0, 20) : [];
        $catatan = trim((string) ($input['catatan'] ?? ''));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            jsonResponse(false, 'Format tanggal tidak valid.', [], 400);
        }
        if ($mood < 1 || $mood > 5) {
            jsonResponse(false, 'Skala mood harus antara 1 sampai 5.', [], 400);
        }
        if (mb_strlen($catatan) > 10000) {
            jsonResponse(false, 'Catatan jurnal maksimal 10.000 karakter.', [], 400);
        }
        $payload = json_encode(['pemicu' => $pemicu, 'catatan' => $catatan], JSON_UNESCAPED_UNICODE);
        $cipher  = encryptJournal((string) $payload, $userId);

        $stmt = $pdo->prepare('INSERT INTO catatan_harian (pasien_id, tanggal, mood_level, isi_terenkripsi) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $tanggal, $mood, $cipher]);
        jsonResponse(true, 'Catatan jurnal berhasil disimpan dengan aman.', ['id' => (int) $pdo->lastInsertId()], 201);
    }

    if ($method === 'PUT') {
        $id      = (int) ($input['id'] ?? 0);
        $mood    = (int) ($input['mood_level'] ?? 3);
        $pemicu  = is_array($input['pemicu'] ?? null) ? array_slice(array_values($input['pemicu']), 0, 20) : [];
        $catatan = trim((string) ($input['catatan'] ?? ''));

        if ($id <= 0 || $mood < 1 || $mood > 5 || mb_strlen($catatan) > 10000) {
            jsonResponse(false, 'Data pembaruan jurnal tidak valid.', [], 400);
        }
        $cek = $pdo->prepare('SELECT id FROM catatan_harian WHERE id = ? AND pasien_id = ? LIMIT 1');
        $cek->execute([$id, $userId]);
        if (!$cek->fetch()) {
            jsonResponse(false, 'Catatan jurnal tidak ditemukan.', [], 404);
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
        $del = $pdo->prepare('DELETE FROM catatan_harian WHERE id = ? AND pasien_id = ?');
        $del->execute([$id, $userId]);
        if ($del->rowCount() === 0) {
            jsonResponse(false, 'Catatan jurnal tidak ditemukan.', [], 404);
        }
        jsonResponse(true, 'Catatan jurnal berhasil dihapus.');
    }
} catch (Throwable $e) {
    logBackendError('jurnal/index', $e);
    jsonResponse(false, 'Terjadi kesalahan saat memproses jurnal.', [], 500);
}

jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
