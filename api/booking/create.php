<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$user   = requireRole('pasien');
$userId = (int) $user['id'];
$input  = getJsonInput();

$psiId   = (int) ($input['psikolog_id'] ?? 0);
$mode    = (string) ($input['mode_layanan'] ?? '');
$tanggal = trim((string) ($input['tanggal_sesi'] ?? ''));
$jamStr  = trim((string) ($input['jam_mulai'] ?? ''));
$durasi  = (int) ($input['durasi_jam'] ?? 1);

if (!in_array($mode, ['chat', 'audio', 'video', 'tatap_muka'], true) || !in_array($durasi, [1, 2, 3], true)) {
    jsonResponse(false, 'Mode layanan atau durasi tidak valid.', [], 400);
}
if (strlen($jamStr) === 5) $jamStr .= ':00';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !preg_match('/^\d{2}:00:00$/', $jamStr)) {
    jsonResponse(false, 'Format tanggal atau jam tidak valid.', [], 400);
}
$jamInt = (int) substr($jamStr, 0, 2);
if ($jamInt < 7 || ($jamInt + $durasi) > 21) {
    jsonResponse(false, 'Sesi tidak boleh melewati batas operasional 21:00 WIB.', [], 400);
}

$waktuMulaiTs = strtotime("{$tanggal} {$jamStr}");
if ($waktuMulaiTs === false || $waktuMulaiTs < (time() + 1800)) {
    jsonResponse(false, 'Pemesanan wajib minimal 30 menit sebelum sesi dimulai (WIB).', [], 400);
}
$maxDate = strtotime(date('Y-m-d', strtotime('+27 days')) . ' 23:59:59');
if ($waktuMulaiTs > $maxDate) {
    jsonResponse(false, 'Tanggal di luar rentang kalender 28 hari.', [], 400);
}

$pdo = getDB();
cleanupExpiredDrafts($pdo);

$pStmt = $pdo->prepare("
    SELECT pp.*
    FROM profil_psikolog pp
    JOIN users u ON u.id = pp.psikolog_id
    WHERE pp.psikolog_id = ?
      AND pp.is_profile_complete = 1
      AND u.role = 'psikolog'
      AND u.is_active = 1
    LIMIT 1
");
$pStmt->execute([$psiId]);
$prof = $pStmt->fetch();
if (!$prof) {
    jsonResponse(false, 'Profil psikolog belum lengkap, tidak aktif, atau tidak ditemukan.', [], 404);
}
ensure28DaySlots($pdo, $psiId);
if ($durasi === 3 && (int) $prof['izinkan_3_jam'] !== 1) {
    jsonResponse(false, 'Psikolog ini hanya membuka durasi 1–2 jam.', [], 400);
}

$tarifMap = [
    'chat'       => (int) $prof['tarif_chat'],
    'audio'      => (int) $prof['tarif_audio'],
    'video'      => (int) $prof['tarif_video'],
    'tatap_muka' => (int) $prof['tarif_tatap_muka'],
];
$tarifPerJam = $tarifMap[$mode];
if ($tarifPerJam <= 0) {
    jsonResponse(false, 'Mode layanan tersebut tidak aktif pada psikolog ini.', [], 400);
}

$waktuMulai   = date('Y-m-d H:i:s', $waktuMulaiTs);
$waktuSelesai = date('Y-m-d H:i:s', $waktuMulaiTs + ($durasi * 3600));
$totalHarga   = $tarifPerJam * $durasi;

// Validasi anti-tabrakan jadwal pasien sendiri
$clash = $pdo->prepare("
    SELECT id FROM booking
    WHERE pasien_id = ? AND status IN ('pending', 'paid')
      AND waktu_mulai < ? AND waktu_selesai > ?
    LIMIT 1
");
$clash->execute([$userId, $waktuSelesai, $waktuMulai]);
if ($clash->fetch()) {
    jsonResponse(false, 'Anda sudah memiliki pesanan aktif yang bertabrakan pada rentang jam tersebut.', [], 409);
}

$jamList = [];
for ($i = 0; $i < $durasi; $i++) {
    $jamList[] = sprintf('%02d:00:00', $jamInt + $i);
}

try {
    $pdo->beginTransaction();

    // Hindari `jam_mulai IN (?, ?)` karena bug optimizer MySQL 8.0 pada native prepared statements kolom TIME
    $jamCond = implode(' OR ', array_fill(0, count($jamList), 'jam_mulai = ?'));
    $lock = $pdo->prepare("SELECT id, status FROM jadwal_slot WHERE psikolog_id = ? AND tanggal = ? AND ({$jamCond}) FOR UPDATE");
    $lock->execute(array_merge([$psiId, $tanggal], $jamList));
    $lockedSlots = $lock->fetchAll();

    if (count($lockedSlots) !== $durasi) {
        $pdo->rollBack();
        jsonResponse(false, 'Slot jadwal tidak lengkap.', [], 409);
    }
    foreach ($lockedSlots as $sl) {
        if ($sl['status'] !== 'available') {
            $pdo->rollBack();
            jsonResponse(false, 'Salah satu slot berurutan sudah tidak tersedia.', [], 409);
        }
    }

    $kodeBooking = 'JS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $orderId     = 'ORD-' . time() . '-' . random_int(100, 999);

    $bStmt = $pdo->prepare("
        INSERT INTO booking (kode_booking, pasien_id, psikolog_id, mode_layanan, tanggal_sesi, jam_mulai, durasi_jam, waktu_mulai, waktu_selesai, total_harga, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    $bStmt->execute([$kodeBooking, $userId, $psiId, $mode, $tanggal, $jamStr, $durasi, $waktuMulai, $waktuSelesai, $totalHarga]);
    $bookingId = (int) $pdo->lastInsertId();

    $updSlot = $pdo->prepare("UPDATE jadwal_slot SET status = 'booked', booking_id = ? WHERE id = ?");
    foreach ($lockedSlots as $sl) {
        $updSlot->execute([$bookingId, (int) $sl['id']]);
    }

    $pdo->prepare("INSERT INTO pembayaran (booking_id, midtrans_order_id, jumlah, status) VALUES (?, ?, ?, 'pending')")
        ->execute([$bookingId, $orderId, $totalHarga]);

    $pdo->commit();

    jsonResponse(true, 'Draf pesanan dibuat dan slot dikunci selama 15 menit.', [
        'booking_id'        => $bookingId,
        'kode_booking'      => $kodeBooking,
        'midtrans_order_id' => $orderId,
        'total_harga'       => $totalHarga,
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logBackendError('booking/create', $e);
    jsonResponse(false, 'Gagal membuat draf pesanan.', [], 500);
}