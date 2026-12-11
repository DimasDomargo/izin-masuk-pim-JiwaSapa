<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/../auth/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Metode HTTP tidak diizinkan.', [], 405);
}

try {
    $pdo = getDB();
    ensureDefaultArticles($pdo);

    $stmt = $pdo->query("
        SELECT
            id,
            judul,
            ringkasan,
            sumber_url,
            gambar_url,
            published_at,
            kategori,
            isi
        FROM artikel_cache
        ORDER BY published_at DESC
        LIMIT 6
    ");

    $artikel = $stmt->fetchAll();

    foreach ($artikel as &$item) {
        $item['id'] = (int) $item['id'];
    }
    unset($item);

    jsonResponse(true, 'Daftar artikel berhasil dimuat.', [
        'artikel' => $artikel,
    ]);
} catch (Throwable $e) {
    jsonResponse(false, 'Terjadi kesalahan server.', [], 500);
}