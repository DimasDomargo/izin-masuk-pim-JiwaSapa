<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

requireRole('admin');
$pdo = getDB();
syncAgendaAndReminders($pdo);

$pg = getPaginationParams(100, 200);

$txStmt = $pdo->prepare("
    SELECT b.id, b.kode_booking, b.mode_layanan, b.tanggal_sesi, b.jam_mulai, b.durasi_jam,
           b.total_harga, b.status AS booking_status, b.created_at,
           up.nama AS pasien_nama, ups.nama AS psikolog_nama,
           p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status, p.paid_at
    FROM booking b
    JOIN users up ON up.id = b.pasien_id
    JOIN users ups ON ups.id = b.psikolog_id
    LEFT JOIN pembayaran p ON p.booking_id = b.id
    ORDER BY b.created_at DESC
    LIMIT ? OFFSET ?
");
$txStmt->bindValue(1, $pg['limit'], PDO::PARAM_INT);
$txStmt->bindValue(2, $pg['offset'], PDO::PARAM_INT);
$txStmt->execute();
$tx = $txStmt->fetchAll();

$users = $pdo->query("
    SELECT u.id, u.nama, u.email, u.role, u.is_active, u.created_at,
           pp.spesialisasi, pp.is_profile_complete
    FROM users u
    LEFT JOIN profil_psikolog pp ON pp.psikolog_id = u.id
    ORDER BY u.id ASC
")->fetchAll();

// Metrik dihitung langsung dari seluruh tabel (bukan hanya potongan LIMIT 100)
$agg = $pdo->query("
    SELECT
        COUNT(b.id) AS total_tx,
        COALESCE(SUM(CASE WHEN p.status IN ('paid', 'forfeited') THEN b.total_harga ELSE 0 END), 0) AS total_paid,
        COALESCE(SUM(CASE WHEN p.status = 'refunded_100' THEN 1 ELSE 0 END), 0) AS total_refund100
    FROM booking b
    LEFT JOIN pembayaran p ON p.booking_id = b.id
")->fetch();

$metrics = [
    'total_users'     => count($users),
    'total_psikolog'  => count(array_filter($users, static fn($u): bool => $u['role'] === 'psikolog' && (int) $u['is_active'] === 1)),
    'total_paid'      => (int) ($agg['total_paid'] ?? 0),
    'total_refund100' => (int) ($agg['total_refund100'] ?? 0),
    'simulation_mode' => strtolower(env('MIDTRANS_SIMULATION_MODE', 'true')) === 'true',
];

jsonResponse(true, 'Data admin berhasil dimuat.', [
    'metrics'    => $metrics,
    'transaksi'  => $tx,
    'users'      => $users,
    'pagination' => [
        'total'  => (int) ($agg['total_tx'] ?? count($tx)),
        'limit'  => $pg['limit'],
        'offset' => $pg['offset'],
        'page'   => $pg['page'],
    ],
]);
