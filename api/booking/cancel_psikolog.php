<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$psi       = requireRole('psikolog');
$bookingId = (int) (getJsonInput()['booking_id'] ?? 0);
if ($bookingId <= 0) {
    jsonResponse(false, 'Parameter booking_id tidak valid.', [], 400);
}

$pdo = getDB();
syncAgendaAndReminders($pdo);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT b.*, up.nama AS pasien_nama, up.email AS pasien_email
        FROM booking b
        JOIN users up ON up.id = b.pasien_id
        WHERE b.id = ? AND b.psikolog_id = ?
        LIMIT 1 FOR UPDATE
    ");
    $stmt->execute([$bookingId, (int) $psi['id']]);
    $b = $stmt->fetch();

    if (!$b || $b['status'] !== 'paid') {
        $pdo->rollBack();
        jsonResponse(false, 'Hanya pesanan aktif (paid) milik Anda yang dapat dibatalkan.', [], 400);
    }
    if (strtotime((string) $b['waktu_mulai']) <= time()) {
        $pdo->rollBack();
        jsonResponse(false, 'Sesi yang sudah dimulai atau selesai tidak dapat dibatalkan.', [], 400);
    }

    $pdo->prepare("UPDATE booking SET status = 'cancelled_refund', cancelled_at = NOW() WHERE id = ?")->execute([$bookingId]);
    $pdo->prepare("UPDATE pembayaran SET status = 'refunded_100' WHERE booking_id = ?")->execute([$bookingId]);
    $pdo->prepare("UPDATE jadwal_slot SET status = 'blocked', booking_id = NULL WHERE booking_id = ?")->execute([$bookingId]);

    pushNotif(
        $pdo,
        (int) $b['pasien_id'],
        'Sesi Dibatalkan Psikolog (100% Refund)',
        "Psikolog {$psi['nama']} berhalangan pada sesi {$b['kode_booking']}. Pengembalian dana penuh 100% telah tercatat resmi.",
        "public/eticket.php?booking_id={$bookingId}"
    );
    $pdo->commit();

    // Kirim email HTML resmi pemberitahuan pembatalan & jaminan refund 100% ke Gmail pasien
    $appBase  = rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/');
    $jamMulai = substr((string) $b['jam_mulai'], 0, 5);
    $durasi   = (int) $b['durasi_jam'];
    $jamAkhir = sprintf('%02d:00', ((int) substr($jamMulai, 0, 2)) + $durasi);
    $totalFmt = 'Rp ' . number_format((int) $b['total_harga'], 0, ',', '.');

    $mailHtml = buildJiwaMailLayout([
        'kicker'          => 'Pemberitahuan Pembatalan & Refund 100%',
        'title'           => 'JiwaSapa · ' . (string) $b['kode_booking'],
        'badge_text'      => 'DIBATALKAN PSIKOLOG · REFUND 100%',
        'badge_tone'      => 'warm',
        'greeting'        => 'Halo, ' . (string) $b['pasien_nama'] . ',',
        'intro'           => 'Mohon maaf, psikolog ' . (string) $psi['nama'] . ' berhalangan hadir pada jadwal sesi Anda. Sesuai jaminan layanan JiwaSapa, dana Anda dikembalikan penuh 100%.',
        'rows'            => [
            ['Kode Booking', (string) $b['kode_booking']],
            ['Psikolog', (string) $psi['nama']],
            ['Metode Layanan', jiwaModeLabel((string) $b['mode_layanan'])],
            ['Jadwal Semula', "{$b['tanggal_sesi']} · {$jamMulai}–{$jamAkhir} WIB ({$durasi} jam)"],
            ['Nominal Refund 100%', $totalFmt, 'highlight' => true],
        ],
        'callout'         => 'Status refund 100% Anda sudah tercatat otomatis di sistem audit Administrator JiwaSapa. Anda juga dapat memesan jadwal baru bersama psikolog lain di katalog.',
        'cta_label'       => 'Lihat Bukti Status Refund (E-Ticket)',
        'cta_url'         => "{$appBase}/public/eticket.php?booking_id={$bookingId}",
        'secondary_label' => 'Pilih Jadwal Psikolog Lain',
        'secondary_url'   => "{$appBase}/public/katalog.php",
    ]);
    sendJiwaMail((string) $b['pasien_email'], (string) $b['pasien_nama'], "Pembatalan & Refund 100% Sesi {$b['kode_booking']}", $mailHtml);

    jsonResponse(true, 'Sesi dibatalkan dengan status 100% refund, slot dikunci, dan email pemberitahuan telah dikirim ke pasien.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    logBackendError('booking/cancel_psikolog', $e);
    jsonResponse(false, 'Gagal membatalkan sesi.', [], 500);
}
