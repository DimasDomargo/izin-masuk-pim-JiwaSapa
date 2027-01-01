<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user      = requireRole('pasien');
$input     = getJsonInput();
$bookingId = (int) ($input['booking_id'] ?? 0);
$tanggal   = trim((string) ($input['tanggal_sesi'] ?? ''));
$jamStr    = trim((string) ($input['jam_mulai'] ?? ''));
if (strlen($jamStr) === 5) {
    $jamStr .= ':00';
}

if ($bookingId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !preg_match('/^\d{2}:00:00$/', $jamStr)) {
    jsonResponse(false, 'Format tanggal atau jam tidak valid.', [], 400);
}

$pdo = getDB();
syncAgendaAndReminders($pdo);

try {
    $pdo->beginTransaction();

    // Kunci baris booking untuk mencegah double-submit reschedule
    $stmt = $pdo->prepare('SELECT * FROM booking WHERE id = ? AND pasien_id = ? LIMIT 1 FOR UPDATE');
    $stmt->execute([$bookingId, (int) $user['id']]);
    $b = $stmt->fetch();

    if (!$b || $b['status'] !== 'paid') {
        $pdo->rollBack();
        jsonResponse(false, 'Hanya pesanan berstatus lunas (paid) milik Anda yang dapat dijadwal ulang.', [], 400);
    }
    if ((int) $b['is_rescheduled'] === 1) {
        $pdo->rollBack();
        jsonResponse(false, 'Kuota reschedule hanya berlaku maksimal 1 kali per pesanan.', [], 400);
    }
    if (strtotime($b['waktu_mulai']) - time() < 1800) {
        $pdo->rollBack();
        jsonResponse(false, 'Reschedule hanya diperbolehkan maksimal 30 menit sebelum sesi lama dimulai.', [], 400);
    }

    $durasi = (int) $b['durasi_jam'];
    $jamInt = (int) substr($jamStr, 0, 2);
    if ($jamInt < 7 || ($jamInt + $durasi) > 21) {
        $pdo->rollBack();
        jsonResponse(false, 'Jadwal baru melewati batas operasional 21:00 WIB.', [], 400);
    }

    $newStartTs = strtotime("{$tanggal} {$jamStr}");
    $maxDateTs  = strtotime(date('Y-m-d', strtotime('+27 days')) . ' 23:59:59');
    if ($newStartTs === false || $newStartTs < (time() + 1800)) {
        $pdo->rollBack();
        jsonResponse(false, 'Jadwal baru wajib minimal 30 menit dari sekarang (WIB).', [], 400);
    }
    if ($newStartTs > $maxDateTs) {
        $pdo->rollBack();
        jsonResponse(false, 'Tanggal tujuan di luar rentang kalender 28 hari.', [], 400);
    }

    $newStart = date('Y-m-d H:i:s', $newStartTs);
    $newEnd   = date('Y-m-d H:i:s', $newStartTs + ($durasi * 3600));

    $clash = $pdo->prepare("
        SELECT id FROM booking
        WHERE pasien_id = ? AND id != ? AND status IN ('pending', 'paid')
          AND waktu_mulai < ? AND waktu_selesai > ?
        LIMIT 1
    ");
    $clash->execute([(int) $user['id'], $bookingId, $newEnd, $newStart]);
    if ($clash->fetch()) {
        $pdo->rollBack();
        jsonResponse(false, 'Jadwal baru bertabrakan dengan sesi Anda yang lain.', [], 409);
    }

    $jamList = [];
    for ($i = 0; $i < $durasi; $i++) {
        $jamList[] = sprintf('%02d:00:00', $jamInt + $i);
    }

    ensure28DaySlots($pdo, (int) $b['psikolog_id']);

    // Hindari `jam_mulai IN (?, ?)` karena bug optimizer MySQL 8.0 pada native prepared statements kolom TIME
    $jamCond = implode(' OR ', array_fill(0, count($jamList), 'jam_mulai = ?'));
    $lock = $pdo->prepare("SELECT id, status, booking_id FROM jadwal_slot WHERE psikolog_id = ? AND tanggal = ? AND ({$jamCond}) FOR UPDATE");
    $lock->execute(array_merge([(int) $b['psikolog_id'], $tanggal], $jamList));
    $newSlots = $lock->fetchAll();

    if (count($newSlots) !== $durasi) {
        $pdo->rollBack();
        jsonResponse(false, 'Slot tujuan belum tersedia di kalender psikolog.', [], 409);
    }
    foreach ($newSlots as $sl) {
        if ($sl['status'] !== 'available' && (int) $sl['booking_id'] !== $bookingId) {
            $pdo->rollBack();
            jsonResponse(false, 'Slot tujuan sudah tidak tersedia.', [], 409);
        }
    }

    $pdo->prepare("UPDATE jadwal_slot SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);
    $updSlot = $pdo->prepare("UPDATE jadwal_slot SET status = 'booked', booking_id = ? WHERE id = ?");
    foreach ($newSlots as $sl) {
        $updSlot->execute([$bookingId, (int) $sl['id']]);
    }

    $pdo->prepare("
        UPDATE booking
        SET tanggal_sesi = ?, jam_mulai = ?, waktu_mulai = ?, waktu_selesai = ?,
            is_rescheduled = 1, rescheduled_at = NOW(), reminder_h24_sent = 0, reminder_h1_sent = 0
        WHERE id = ?
    ")->execute([$tanggal, $jamStr, $newStart, $newEnd, $bookingId]);

    $msg = "Jadwal {$b['kode_booking']} dipindahkan ke {$tanggal} {$jamStr} WIB ({$durasi} jam).";
    pushNotif($pdo, (int) $b['pasien_id'], 'Reschedule Berhasil', $msg, "public/eticket.php?booking_id={$bookingId}");
    pushNotif($pdo, (int) $b['psikolog_id'], 'Pasien Menjadwal Ulang Sesi', $msg, "public/eticket.php?booking_id={$bookingId}");

    $pdo->commit();
    jsonResponse(true, 'Reschedule berhasil disimpan.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logBackendError('booking/reschedule', $e);
    jsonResponse(false, 'Gagal memproses reschedule.', [], 500);
}