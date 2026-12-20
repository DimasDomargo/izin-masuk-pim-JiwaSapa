<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/http.php';

/** Basis URL Snap (halaman pembayaran & snap.js). Sandbox kecuali MIDTRANS_IS_PRODUCTION=true. */
function midtransSnapBase(): string
{
    return strtolower(env('MIDTRANS_IS_PRODUCTION', 'false')) === 'true'
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com';
}

/** Basis URL Core API (cek status transaksi). */
function midtransApiBase(): string
{
    return strtolower(env('MIDTRANS_IS_PRODUCTION', 'false')) === 'true'
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com';
}

function pushNotif(PDO $pdo, int $userId, string $judul, string $pesan, ?string $tautan = null): void
{
    $cleanLink = $tautan !== null ? ltrim($tautan, '/') : null;
    $stmt = $pdo->prepare('INSERT INTO notifikasi (user_id, judul, pesan, tautan) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $judul, $pesan, $cleanLink]);
}

function ensure28DaySlots(PDO $pdo, int $psikologId): void
{
    $today = new DateTimeImmutable('today');
    $end   = $today->modify('+27 days');

    $cek = $pdo->prepare('SELECT COUNT(*) FROM jadwal_slot WHERE psikolog_id = ? AND tanggal BETWEEN ? AND ?');
    $cek->execute([$psikologId, $today->format('Y-m-d'), $end->format('Y-m-d')]);
    if ((int) $cek->fetchColumn() >= 28 * 14) {
        return;
    }

    $stmt = $pdo->prepare("INSERT IGNORE INTO jadwal_slot (psikolog_id, tanggal, jam_mulai, status) VALUES (?, ?, ?, 'available')");
    for ($d = 0; $d < 28; $d++) {
        $tgl = $today->modify("+{$d} days")->format('Y-m-d');
        for ($h = 7; $h <= 20; $h++) {
            $jam = sprintf('%02d:00:00', $h);
            $stmt->execute([$psikologId, $tgl, $jam]);
        }
    }
}

function cleanupExpiredDrafts(PDO $pdo): void
{
    $stmt = $pdo->query("SELECT id FROM booking WHERE status = 'pending' AND created_at < (NOW() - INTERVAL 15 MINUTE)");
    $expiredIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!$expiredIds) {
        return;
    }
    foreach ($expiredIds as $bid) {
        $bid = (int) $bid;
        try {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE jadwal_slot SET status = 'available', booking_id = NULL WHERE booking_id = ?")->execute([$bid]);
            $pdo->prepare("DELETE FROM pembayaran WHERE booking_id = ? AND status = 'pending'")->execute([$bid]);
            $pdo->prepare("DELETE FROM booking WHERE id = ? AND status = 'pending'")->execute([$bid]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }
    }
}

function syncAgendaAndReminders(PDO $pdo): void
{
    cleanupExpiredDrafts($pdo);

    // 1. Auto-completed (atomik: hanya kirim notif jika baris benar-benar berubah dari paid -> completed)
    $doneStmt = $pdo->query("SELECT id, kode_booking, pasien_id, psikolog_id FROM booking WHERE status = 'paid' AND waktu_selesai <= NOW()");
    $updDone  = $pdo->prepare("UPDATE booking SET status = 'completed' WHERE id = ? AND status = 'paid'");
    foreach ($doneStmt->fetchAll() as $row) {
        $updDone->execute([(int) $row['id']]);
        if ($updDone->rowCount() === 1) {
            pushNotif($pdo, (int) $row['pasien_id'], 'Sesi Selesai — Beri Ulasan', "Sesi {$row['kode_booking']} telah selesai. Bagikan ulasanmu di halaman Jadwal.", 'public/jadwal.php');
            pushNotif($pdo, (int) $row['psikolog_id'], 'Sesi Selesai — Kirim Evaluasi', "Sesi {$row['kode_booking']} selesai. Anda dapat mengirim evaluasi pasca-sesi ke Gmail pasien.", 'public/jadwal.php');
        }
    }

    // 2. Lazy-Cron Pengingat H-24 & H-1 jam (atomik terhadap race condition)
    $remStmt = $pdo->query("
        SELECT b.id, b.kode_booking, b.pasien_id, b.psikolog_id, b.waktu_mulai, b.mode_layanan,
               b.reminder_h24_sent, b.reminder_h1_sent,
               up.nama AS pasien_nama, up.email AS pasien_email,
               ups.nama AS psikolog_nama, ups.email AS psikolog_email
        FROM booking b
        JOIN users up ON up.id = b.pasien_id
        JOIN users ups ON ups.id = b.psikolog_id
        WHERE b.status = 'paid' AND b.waktu_mulai > NOW()
          AND (b.reminder_h24_sent = 0 OR b.reminder_h1_sent = 0)
    ");
    $updH24 = $pdo->prepare('UPDATE booking SET reminder_h24_sent = 1 WHERE id = ? AND reminder_h24_sent = 0');
    $updH1  = $pdo->prepare('UPDATE booking SET reminder_h1_sent = 1 WHERE id = ? AND reminder_h1_sent = 0');

    $now = time();
    foreach ($remStmt->fetchAll() as $b) {
        $diffSec = strtotime($b['waktu_mulai']) - $now;
        $bid = (int) $b['id'];

        if ((int) $b['reminder_h24_sent'] === 0 && $diffSec <= 86400 && $diffSec > 3600) {
            $updH24->execute([$bid]);
            if ($updH24->rowCount() === 1) {
                $msg = "Pengingat H-24 jam: Sesi {$b['kode_booking']} ({$b['mode_layanan']}) dijadwalkan pada {$b['waktu_mulai']} WIB.";
                pushNotif($pdo, (int) $b['pasien_id'], 'Pengingat Sesi H-24 Jam', $msg, "public/eticket.php?booking_id={$bid}");
                pushNotif($pdo, (int) $b['psikolog_id'], 'Pengingat Sesi H-24 Jam', $msg, "public/eticket.php?booking_id={$bid}");
                sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "Pengingat H-24 Sesi {$b['kode_booking']}", "<p>{$msg}</p>");
                sendJiwaMail($b['psikolog_email'], $b['psikolog_nama'], "Pengingat H-24 Sesi {$b['kode_booking']}", "<p>{$msg}</p>");
            }
        }

        if ((int) $b['reminder_h1_sent'] === 0 && $diffSec <= 3600 && $diffSec > 0) {
            $updH1->execute([$bid]);
            if ($updH1->rowCount() === 1) {
                $msg = "Pengingat H-1 jam: Sesi {$b['kode_booking']} ({$b['mode_layanan']}) segera dimulai pada {$b['waktu_mulai']} WIB.";
                pushNotif($pdo, (int) $b['pasien_id'], 'Pengingat Sesi H-1 Jam', $msg, "public/ruang_sesi.php?booking_id={$bid}");
                pushNotif($pdo, (int) $b['psikolog_id'], 'Pengingat Sesi H-1 Jam', $msg, "public/ruang_sesi.php?booking_id={$bid}");
                sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "Pengingat H-1 Sesi {$b['kode_booking']}", "<p>{$msg}</p>");
                sendJiwaMail($b['psikolog_email'], $b['psikolog_nama'], "Pengingat H-1 Sesi {$b['kode_booking']}", "<p>{$msg}</p>");
            }
        }
    }
}

function finalizeBookingPaid(PDO $pdo, int $bookingId, string $metode): array
{
    $stmt = $pdo->prepare("
        SELECT b.*, up.nama AS pasien_nama, up.email AS pasien_email,
               ups.nama AS psikolog_nama, ups.email AS psikolog_email,
               p.midtrans_order_id
        FROM booking b
        JOIN users up ON up.id = b.pasien_id
        JOIN users ups ON ups.id = b.psikolog_id
        JOIN pembayaran p ON p.booking_id = b.id
        WHERE b.id = ? LIMIT 1
    ");
    $stmt->execute([$bookingId]);
    $b = $stmt->fetch();
    if (!$b) {
        return ['ok' => false, 'message' => 'Pesanan tidak ditemukan.'];
    }
    if ($b['status'] === 'paid') {
        return ['ok' => true, 'booking' => $b];
    }

    $pdo->beginTransaction();
    try {
        $updB = $pdo->prepare("UPDATE booking SET status = 'paid' WHERE id = ? AND status = 'pending'");
        $updB->execute([$bookingId]);
        if ($updB->rowCount() === 0) {
            $pdo->rollBack();
            return ['ok' => true, 'booking' => $b];
        }

        $pdo->prepare("UPDATE pembayaran SET status = 'paid', metode_pembayaran = ?, paid_at = NOW() WHERE booking_id = ?")
            ->execute([$metode, $bookingId]);
        $pdo->prepare("UPDATE jadwal_slot SET status = 'booked', booking_id = ? WHERE booking_id = ?")
            ->execute([$bookingId, $bookingId]);

        $link = "public/eticket.php?booking_id={$bookingId}";
        pushNotif($pdo, (int) $b['pasien_id'], 'Pembayaran Lunas — E-Ticket Terbit', "E-Ticket {$b['kode_booking']} ({$b['mode_layanan']}, {$b['tanggal_sesi']} {$b['jam_mulai']} WIB) telah aktif.", $link);
        pushNotif($pdo, (int) $b['psikolog_id'], 'Pesanan Sesi Baru Lunas', "Pasien {$b['pasien_nama']} memesan sesi {$b['kode_booking']} pada {$b['tanggal_sesi']} {$b['jam_mulai']} WIB.", $link);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Gagal mengesahkan transaksi.'];
    }

    $body = "<h3>E-Ticket & Invoice {$b['kode_booking']}</h3><p>Status: <b>LUNAS</b> ({$metode})<br>Jadwal: {$b['tanggal_sesi']} {$b['jam_mulai']} WIB ({$b['durasi_jam']} jam)<br>Total: Rp " . number_format((int) $b['total_harga'], 0, ',', '.') . "</p>";
    sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "E-Ticket JiwaSapa {$b['kode_booking']}", $body);
    sendJiwaMail($b['psikolog_email'], $b['psikolog_nama'], "Jadwal Baru JiwaSapa {$b['kode_booking']}", $body);
    return ['ok' => true, 'booking' => $b];
}