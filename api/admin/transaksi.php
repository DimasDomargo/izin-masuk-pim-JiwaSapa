<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

requireRole('admin');
$pdo = getDB();
syncAgendaAndReminders($pdo);

$tx = $pdo->query("
    SELECT b.id, b.kode_booking, b.mode_layanan, b.tanggal_sesi, b.jam_mulai, b.durasi_jam,
           b.total_harga, b.status AS booking_status, b.created_at,
           up.nama AS pasien_nama, ups.nama AS psikolog_nama,
           p.midtrans_order_id, p.metode_pembayaran, p.status AS payment_status, p.paid_at
    FROM booking b
    JOIN users up ON up.id = b.pasien_id
    JOIN users ups ON ups.id = b.psikolog_id
    LEFT JOIN pembayaran p ON p.booking_id = b.id
    ORDER BY b.created_at DESC
    LIMIT 100
")->fetchAll();

$users = $pdo->query("SELECT id, nama, email, role, is_active, created_at FROM users ORDER BY id DESC")->fetchAll();

$metrics = [
    'total_users'     => count($users),
    'total_psikolog'  => count(array_filter($users, fn($u) => $u['role'] === 'psikolog' && (int) $u['is_active'] === 1)),
    'total_paid'      => array_sum(array_map(fn($r) => in_array($r['payment_status'], ['paid', 'forfeited'], true) ? (int) $r['total_harga'] : 0, $tx)),
    'total_refund100' => count(array_filter($tx, fn($r) => $r['payment_status'] === 'refunded_100')),
    'simulation_mode' => strtolower(env('MIDTRANS_SIMULATION_MODE', 'true')) === 'true',
];

jsonResponse(true, 'Data admin berhasil dimuat.', [
    'metrics'   => $metrics,
    'transaksi' => $tx,
    'users'     => $users,
]);