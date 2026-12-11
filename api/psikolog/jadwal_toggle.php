<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$psi   = requireRole('psikolog');
$psiId = (int) $psi['id'];
$input = getJsonInput();
$pdo   = getDB();
ensure28DaySlots($pdo, $psiId);

$action = (string) ($input['action'] ?? 'toggle');

if ($action === 'copy_week1') {
    $today = new DateTimeImmutable('today');
    $w1End = $today->modify('+6 days');
    $stmt  = $pdo->prepare("SELECT tanggal, jam_mulai, status FROM jadwal_slot WHERE psikolog_id = ? AND tanggal BETWEEN ? AND ?");
    $stmt->execute([$psiId, $today->format('Y-m-d'), $w1End->format('Y-m-d')]);
    $pattern = [];
    foreach ($stmt->fetchAll() as $r) {
        $dow = (new DateTimeImmutable($r['tanggal']))->format('w');
        $pattern[$dow][$r['jam_mulai']] = ($r['status'] === 'blocked') ? 'blocked' : 'available';
    }
    $upd = $pdo->prepare("UPDATE jadwal_slot SET status = ? WHERE psikolog_id = ? AND tanggal = ? AND jam_mulai = ? AND status != 'booked'");
    for ($d = 7; $d < 28; $d++) {
        $dt  = $today->modify("+{$d} days");
        $dow = $dt->format('w');
        if (!isset($pattern[$dow])) continue;
        foreach ($pattern[$dow] as $jam => $st) {
            $upd->execute([$st, $psiId, $dt->format('Y-m-d'), $jam]);
        }
    }
    jsonResponse(true, 'Pola Minggu 1 berhasil disalin ke Minggu 2–4 (slot booked tetap aman).');
}

$tanggal = trim((string) ($input['tanggal'] ?? ''));
$jam     = trim((string) ($input['jam'] ?? ''));
if (strlen($jam) === 5) $jam .= ':00';

$stmt = $pdo->prepare('SELECT id, status FROM jadwal_slot WHERE psikolog_id = ? AND tanggal = ? AND jam_mulai = ? LIMIT 1');
$stmt->execute([$psiId, $tanggal, $jam]);
$slot = $stmt->fetch();

if (!$slot) {
    jsonResponse(false, 'Slot jadwal tidak ditemukan.', [], 404);
}
if ($slot['status'] === 'booked') {
    jsonResponse(false, 'Slot sudah dipesan pasien. Gunakan pembatalan sesi jika berhalangan.', [], 409);
}

$nextStatus = ($slot['status'] === 'available') ? 'blocked' : 'available';
$pdo->prepare('UPDATE jadwal_slot SET status = ? WHERE id = ?')->execute([$nextStatus, (int) $slot['id']]);

jsonResponse(true, $nextStatus === 'blocked' ? 'Slot ditutup.' : 'Slot dibuka kembali.', ['status' => $nextStatus]);