<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';

$user   = requireAuth();
$userId = (int) $user['id'];
$pdo    = getDB();
$pg     = getPaginationParams(20, 100);

$unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND is_read = 0');
$unreadStmt->execute([$userId]);
$unreadCount = (int) $unreadStmt->fetchColumn();

$stmt = $pdo->prepare('SELECT id, judul, pesan, tautan, is_read, created_at FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?');
$stmt->bindValue(1, $userId, PDO::PARAM_INT);
$stmt->bindValue(2, $pg['limit'], PDO::PARAM_INT);
$stmt->bindValue(3, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

foreach ($items as &$item) {
    $item['id']      = (int) $item['id'];
    $item['is_read'] = (int) $item['is_read'];
}
unset($item);

jsonResponse(true, 'Daftar notifikasi berhasil dimuat.', [
    'items'        => $items,
    'unread_count' => $unreadCount,
    'pagination'   => [
        'limit'  => $pg['limit'],
        'offset' => $pg['offset'],
        'page'   => $pg['page'],
    ],
]);
