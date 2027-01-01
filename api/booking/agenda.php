<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

$user = requireRole(['pasien', 'psikolog']);
$pdo  = getDB();
syncAgendaAndReminders($pdo);

$pg  = getPaginationParams(100, 200);
$col = $user['role'] === 'psikolog' ? 'b.psikolog_id' : 'b.pasien_id';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM booking b WHERE {$col} = ?");
$countStmt->execute([(int) $user['id']]);
$total = (int) $countStmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT b.*, up.nama AS pasien_nama, up.email AS pasien_email,
           ups.nama AS psikolog_nama, pp.alamat_praktik,
           p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status,
           ul.id AS ulasan_id, ul.rating AS ulasan_rating
    FROM booking b
    JOIN users up ON up.id = b.pasien_id
    JOIN users ups ON ups.id = b.psikolog_id
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
    LEFT JOIN pembayaran p ON p.booking_id = b.id
    LEFT JOIN ulasan ul ON ul.booking_id = b.id
    WHERE {$col} = ?
    ORDER BY b.waktu_mulai DESC
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, (int) $user['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $pg['limit'], PDO::PARAM_INT);
$stmt->bindValue(3, $pg['offset'], PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

jsonResponse(true, 'Agenda berhasil dimuat.', [
    'server_now' => date('Y-m-d H:i:s'),
    'items'      => $items,
    'pagination' => [
        'total'  => $total,
        'limit'  => $pg['limit'],
        'offset' => $pg['offset'],
        'page'   => $pg['page'],
    ],
]);
