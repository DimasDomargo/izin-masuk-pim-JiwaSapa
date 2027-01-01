<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/crypto.php';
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
            logBackendError('cleanupExpiredDrafts', $e);
        }
    }
}

function jiwaModeLabel(string $mode): string
{
    return [
        'chat'       => 'Konseling Chat Privat',
        'audio'      => 'Voice Call + Chat',
        'video'      => 'Video Call + Chat',
        'tatap_muka' => 'Tatap Muka',
    ][$mode] ?? ucfirst($mode);
}

/**
 * Resolusi URL foto profil psikolog tanpa ubah skema database:
 * 1. Foto kustom hasil upload di assets/uploads/psikolog/psi_{id}.{jpg|jpeg|png|webp}
 * 2. Foto default bawaan di assets/img/psikolog/psi_{id}.jpg
 * 3. String kosong (frontend otomatis fallback ke avatar inisial)
 */
function resolvePsikologPhotoUrl(int $psikologId): string
{
    if ($psikologId <= 0) {
        return '';
    }
    $root = dirname(__DIR__);
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/public/index.php'));
    $basePath  = (string) preg_replace('#/(public|api(/[^/]+)*)$#', '', $scriptDir);
    $appUrl    = ($basePath === '' || $basePath === '/' || $basePath === '.') ? '' : rtrim($basePath, '/');

    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $rel  = "assets/uploads/psikolog/psi_{$psikologId}.{$ext}";
        $full = $root . '/' . $rel;
        if (is_file($full)) {
            return "{$appUrl}/{$rel}?v=" . (@filemtime($full) ?: '1');
        }
    }
    $defRel  = "assets/img/psikolog/psi_{$psikologId}.jpg";
    $defFull = $root . '/' . $defRel;
    if (is_file($defFull)) {
        return "{$appUrl}/{$defRel}?v=" . (@filemtime($defFull) ?: '1');
    }
    return '';
}

function hasCustomPsikologPhoto(int $psikologId): bool
{
    if ($psikologId <= 0) {
        return false;
    }
    $root = dirname(__DIR__);
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        if (is_file($root . "/assets/uploads/psikolog/psi_{$psikologId}.{$ext}")) {
            return true;
        }
    }
    return false;
}

/**
 * Komponen kartu HTML Email seragam JiwaSapa (kompatibel Gmail Desktop & Mobile).
 *
 * @param array{
 *   kicker:string,
 *   title:string,
 *   badge_text?:string,
 *   badge_tone?:string,
 *   greeting?:string,
 *   intro?:string,
 *   rows?:array<int,array{0:string,1:string,highlight?:bool}>,
 *   callout?:string,
 *   cta_label?:string,
 *   cta_url?:string,
 *   secondary_label?:string,
 *   secondary_url?:string,
 *   footer?:string
 * } $opts
 */
function buildJiwaMailLayout(array $opts): string
{
    $esc = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

    $tones = [
        'teal'  => ['bg' => '#e6f6f4', 'ink' => '#0f585f'],
        'amber' => ['bg' => '#fdf5e2', 'ink' => '#8a5c14'],
        'warm'  => ['bg' => '#fbeae4', 'ink' => '#a84c2f'],
    ];
    $tone = $tones[$opts['badge_tone'] ?? 'teal'] ?? $tones['teal'];

    $html  = "<div style='font-family:Segoe UI,Roboto,Arial,sans-serif;background:#eff6f6;padding:26px 12px;color:#1d2a33;line-height:1.55'>";
    $html .= "<div style='max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #d3e8ea;border-radius:16px;overflow:hidden;box-shadow:0 8px 24px rgba(21,92,99,0.08)'>";

    // Header Brand
    $html .= "<div style='background:#155c63;color:#ffffff;padding:20px 24px;border-bottom:4px solid #d97757'>"
           . "<div style='font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#bfe7ea;font-weight:700'>" . $esc((string) ($opts['kicker'] ?? 'JiwaSapa')) . "</div>"
           . "<div style='font-size:20px;font-weight:800;margin-top:4px;letter-spacing:-.01em'>" . $esc((string) ($opts['title'] ?? 'Notifikasi JiwaSapa')) . "</div>"
           . "</div>";

    $html .= "<div style='padding:22px 24px'>";

    if (!empty($opts['badge_text'])) {
        $html .= "<div style='margin-bottom:14px'><span style='display:inline-block;background:{$tone['bg']};color:{$tone['ink']};font-size:11.5px;font-weight:700;padding:5px 12px;border-radius:99px;letter-spacing:.03em'>"
               . $esc((string) $opts['badge_text'])
               . "</span></div>";
    }

    if (!empty($opts['greeting'])) {
        $html .= "<p style='margin:0 0 6px;font-size:15px;font-weight:700;color:#1d2a33'>" . $esc((string) $opts['greeting']) . "</p>";
    }
    if (!empty($opts['intro'])) {
        $html .= "<p style='margin:0 0 16px;font-size:14px;color:#4f606b'>" . $esc((string) $opts['intro']) . "</p>";
    }

    if (!empty($opts['rows']) && is_array($opts['rows'])) {
        $html .= "<div style='background:#f7fbfb;border:1px solid #dceced;border-radius:12px;padding:6px 16px;margin:14px 0'>";
        $html .= "<table style='width:100%;border-collapse:collapse;font-size:13.5px'>";
        $lastIdx = count($opts['rows']) - 1;
        foreach (array_values($opts['rows']) as $idx => $r) {
            $border = $idx < $lastIdx ? 'border-bottom:1px solid #e5f0f1;' : '';
            $isHi   = !empty($r['highlight']);
            $lblCss = $isHi ? 'font-weight:700;color:#1d2a33;font-size:14.5px;padding:11px 0 7px;' : 'color:#5b6b77;padding:9px 0;';
            $valCss = $isHi ? 'font-weight:800;color:#155c63;font-size:15.5px;padding:11px 0 7px;' : 'font-weight:600;color:#1d2a33;padding:9px 0;';
            $html  .= "<tr>"
                    . "<td style='{$lblCss}{$border}vertical-align:top;padding-right:10px'>" . $esc((string) $r[0]) . "</td>"
                    . "<td style='{$valCss}{$border}text-align:right;vertical-align:top'>" . $esc((string) $r[1]) . "</td>"
                    . "</tr>";
        }
        $html .= "</table></div>";
    }

    if (!empty($opts['callout'])) {
        $html .= "<div style='background:#fdf8f4;border-left:4px solid #d97757;border-radius:8px;padding:12px 14px;margin:16px 0;font-size:13.5px;color:#33434d'>"
               . nl2br($esc((string) $opts['callout']))
               . "</div>";
    }

    if (!empty($opts['cta_label']) && !empty($opts['cta_url'])) {
        $ctaUrl = $esc((string) $opts['cta_url']);
        $html  .= "<div style='text-align:center;margin:20px 0 10px'>"
                . "<a href='{$ctaUrl}' style='display:inline-block;background:#1f7a83;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:10px;font-weight:700;font-size:14px'>"
                . $esc((string) $opts['cta_label'])
                . "</a>";
        if (!empty($opts['secondary_label']) && !empty($opts['secondary_url'])) {
            $secUrl = $esc((string) $opts['secondary_url']);
            $html  .= "<div style='margin-top:10px'><a href='{$secUrl}' style='color:#155c63;font-size:13px;font-weight:600;text-decoration:underline'>"
                    . $esc((string) $opts['secondary_label'])
                    . "</a></div>";
        }
        $html .= "</div>";
    }

    $footerTxt = (string) ($opts['footer'] ?? 'JiwaSapa adalah platform konseling psikologi non-fasyankes (tanpa rekam medis klinis). Zona waktu Asia/Jakarta (WIB).');
    $html .= "<hr style='border:0;border-top:1px solid #e6f0f1;margin:18px 0 12px'>"
           . "<p style='font-size:11.5px;color:#6b7c87;text-align:center;margin:0'>" . $esc($footerTxt) . "</p>";
    $html .= "</div></div></div>";

    return $html;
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
        SELECT b.id, b.kode_booking, b.pasien_id, b.psikolog_id,
               b.tanggal_sesi, b.jam_mulai, b.durasi_jam, b.waktu_mulai, b.mode_layanan,
               b.reminder_h24_sent, b.reminder_h1_sent,
               up.nama AS pasien_nama, up.email AS pasien_email,
               ups.nama AS psikolog_nama, ups.email AS psikolog_email,
               pp.alamat_praktik
        FROM booking b
        JOIN users up ON up.id = b.pasien_id
        JOIN users ups ON ups.id = b.psikolog_id
        LEFT JOIN profil_psikolog pp ON pp.psikolog_id = b.psikolog_id
        WHERE b.status = 'paid' AND b.waktu_mulai > NOW()
          AND (b.reminder_h24_sent = 0 OR b.reminder_h1_sent = 0)
    ");
    $updH24 = $pdo->prepare('UPDATE booking SET reminder_h24_sent = 1 WHERE id = ? AND reminder_h24_sent = 0');
    $updH1  = $pdo->prepare('UPDATE booking SET reminder_h1_sent = 1 WHERE id = ? AND reminder_h1_sent = 0');

    $appBase = rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/');
    $now     = time();
    foreach ($remStmt->fetchAll() as $b) {
        $diffSec   = strtotime((string) $b['waktu_mulai']) - $now;
        $bid       = (int) $b['id'];
        $jamMulai  = substr((string) $b['jam_mulai'], 0, 5);
        $durasi    = (int) ($b['durasi_jam'] ?? 1);
        $jamAkhir  = sprintf('%02d:00', ((int) substr($jamMulai, 0, 2)) + $durasi);
        $jadwalLbl = "{$b['tanggal_sesi']} · {$jamMulai}–{$jamAkhir} WIB ({$durasi} jam)";
        $modeLbl   = jiwaModeLabel((string) $b['mode_layanan']);
        $ruangInfo = $b['mode_layanan'] === 'tatap_muka'
            ? ('Lokasi praktik: ' . ((string) ($b['alamat_praktik'] ?: 'Koordinasi via ruang chat lokasi')))
            : 'Ruang Ephemeral ZegoCloud dibuka 10 menit sebelum jadwal dimulai (tanpa rekaman).';

        $rowsCommon = [
            ['Kode Sesi', (string) $b['kode_booking']],
            ['Psikolog', (string) $b['psikolog_nama']],
            ['Pasien', (string) $b['pasien_nama']],
            ['Metode Layanan', $modeLbl],
            ['Jadwal Sesi', $jadwalLbl],
        ];

        if ((int) $b['reminder_h24_sent'] === 0 && $diffSec <= 86400 && $diffSec > 3600) {
            $updH24->execute([$bid]);
            if ($updH24->rowCount() === 1) {
                $msg = "Pengingat H-24 jam: Sesi {$b['kode_booking']} ({$modeLbl}) dijadwalkan pada {$jadwalLbl}.";
                pushNotif($pdo, (int) $b['pasien_id'], 'Pengingat Sesi H-24 Jam', $msg, "public/eticket.php?booking_id={$bid}");
                pushNotif($pdo, (int) $b['psikolog_id'], 'Pengingat Sesi H-24 Jam', $msg, "public/eticket.php?booking_id={$bid}");

                $ticketUrl = "{$appBase}/public/eticket.php?booking_id={$bid}";
                $jadwalUrl = "{$appBase}/public/jadwal.php";

                $mailPasien = buildJiwaMailLayout([
                    'kicker'          => 'Pengingat Jadwal Konseling',
                    'title'           => "JiwaSapa · {$b['kode_booking']}",
                    'badge_text'      => 'PENGINGAT H-24 JAM',
                    'badge_tone'      => 'teal',
                    'greeting'        => "Halo, {$b['pasien_nama']}!",
                    'intro'           => 'Sesi konseling Anda dijadwalkan berlangsung dalam kurang dari 24 jam. Pastikan perangkat dan waktu Anda sudah siap dengan tenang.',
                    'rows'            => $rowsCommon,
                    'callout'         => "{$ruangInfo}\nPerlu mengubah waktu? Reschedule gratis (maks. 1x) tersedia hingga 30 menit sebelum sesi dimulai.",
                    'cta_label'       => 'Lihat E-Ticket & Persiapan Sesi',
                    'cta_url'         => $ticketUrl,
                    'secondary_label' => 'Kelola Jadwal Saya',
                    'secondary_url'   => $jadwalUrl,
                ]);
                $mailPsikolog = buildJiwaMailLayout([
                    'kicker'     => 'Pengingat Agenda Praktik',
                    'title'      => "JiwaSapa · {$b['kode_booking']}",
                    'badge_text' => 'AGENDA H-24 JAM',
                    'badge_tone' => 'teal',
                    'greeting'   => "Halo, {$b['psikolog_nama']}!",
                    'intro'      => 'Berikut pengingat jadwal sesi konseling yang akan berlangsung dalam 24 jam ke depan.',
                    'rows'       => $rowsCommon,
                    'callout'    => $ruangInfo,
                    'cta_label'  => 'Buka Detail E-Ticket & Agenda',
                    'cta_url'    => $ticketUrl,
                ]);

                sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "Pengingat H-24 Sesi {$b['kode_booking']}", $mailPasien);
                sendJiwaMail($b['psikolog_email'], $b['psikolog_nama'], "Pengingat H-24 Sesi {$b['kode_booking']}", $mailPsikolog);
            }
        }

        if ((int) $b['reminder_h1_sent'] === 0 && $diffSec <= 3600 && $diffSec > 0) {
            $updH1->execute([$bid]);
            if ($updH1->rowCount() === 1) {
                $msg = "Pengingat H-1 jam: Sesi {$b['kode_booking']} ({$modeLbl}) segera dimulai pada {$jadwalLbl}.";
                pushNotif($pdo, (int) $b['pasien_id'], 'Pengingat Sesi H-1 Jam', $msg, "public/ruang_sesi.php?booking_id={$bid}");
                pushNotif($pdo, (int) $b['psikolog_id'], 'Pengingat Sesi H-1 Jam', $msg, "public/ruang_sesi.php?booking_id={$bid}");

                $roomUrl   = "{$appBase}/public/ruang_sesi.php?booking_id={$bid}";
                $ticketUrl = "{$appBase}/public/eticket.php?booking_id={$bid}";

                $mailPasien = buildJiwaMailLayout([
                    'kicker'          => 'Sesi Segera Dimulai',
                    'title'           => "JiwaSapa · {$b['kode_booking']}",
                    'badge_text'      => 'SEGERA DIMULAI · H-1 JAM',
                    'badge_tone'      => 'amber',
                    'greeting'        => "Halo, {$b['pasien_nama']}!",
                    'intro'           => 'Sesi konseling Anda akan dimulai dalam kurang dari 1 jam. Tarik napas perlahan dan siapkan ruang yang nyaman untuk bercerita.',
                    'rows'            => $rowsCommon,
                    'callout'         => $ruangInfo,
                    'cta_label'       => $b['mode_layanan'] === 'tatap_muka' ? 'Buka Chat Koordinasi Lokasi' : 'Masuk Ruang Sesi JiwaSapa',
                    'cta_url'         => $roomUrl,
                    'secondary_label' => 'Lihat E-Ticket Resmi',
                    'secondary_url'   => $ticketUrl,
                ]);
                $mailPsikolog = buildJiwaMailLayout([
                    'kicker'          => 'Sesi Praktik Segera Dimulai',
                    'title'           => "JiwaSapa · {$b['kode_booking']}",
                    'badge_text'      => 'SEGERA DIMULAI · H-1 JAM',
                    'badge_tone'      => 'amber',
                    'greeting'        => "Halo, {$b['psikolog_nama']}!",
                    'intro'           => 'Sesi konseling bersama pasien Anda akan dimulai dalam kurang dari 1 jam.',
                    'rows'            => $rowsCommon,
                    'callout'         => $ruangInfo,
                    'cta_label'       => $b['mode_layanan'] === 'tatap_muka' ? 'Buka Chat Koordinasi Lokasi' : 'Masuk Ruang Sesi JiwaSapa',
                    'cta_url'         => $roomUrl,
                    'secondary_label' => 'Lihat E-Ticket',
                    'secondary_url'   => $ticketUrl,
                ]);

                sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "Pengingat H-1 Sesi {$b['kode_booking']}", $mailPasien);
                sendJiwaMail($b['psikolog_email'], $b['psikolog_nama'], "Pengingat H-1 Sesi {$b['kode_booking']}", $mailPsikolog);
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
        logBackendError('finalizeBookingPaid', $e);
        return ['ok' => false, 'message' => 'Gagal mengesahkan transaksi.'];
    }

    $appBase  = rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/');
    $jamMulai = substr((string) $b['jam_mulai'], 0, 5);
    $durasi   = (int) $b['durasi_jam'];
    $jamAkhir = sprintf('%02d:00', ((int) substr($jamMulai, 0, 2)) + $durasi);
    $modeLbl  = jiwaModeLabel((string) $b['mode_layanan']);
    $totalFmt = 'Rp ' . number_format((int) $b['total_harga'], 0, ',', '.');

    $rowsInvoice = [
        ['Order / Invoice ID', (string) ($b['midtrans_order_id'] ?? '-')],
        ['Pasien', (string) $b['pasien_nama']],
        ['Psikolog', (string) $b['psikolog_nama']],
        ['Metode Layanan', $modeLbl],
        ['Jadwal Sesi', "{$b['tanggal_sesi']} · {$jamMulai}–{$jamAkhir} WIB ({$durasi} jam)"],
        ['Total Pembayaran', $totalFmt, 'highlight' => true],
    ];
    $ticketUrl = "{$appBase}/public/eticket.php?booking_id={$bookingId}";
    $pdfUrl    = "{$appBase}/api/booking/eticket_pdf.php?booking_id={$bookingId}";

    $bodyPasien = buildJiwaMailLayout([
        'kicker'          => 'E-Ticket & Invoice Resmi',
        'title'           => "JiwaSapa · {$b['kode_booking']}",
        'badge_text'      => 'LUNAS · ' . strtoupper($metode),
        'badge_tone'      => 'teal',
        'greeting'        => "Terima kasih, {$b['pasien_nama']}!",
        'intro'           => 'Pembayaran Anda telah dikonfirmasi dan jadwal sesi konseling Anda sudah aktif.',
        'rows'            => $rowsInvoice,
        'cta_label'       => 'Buka E-Ticket & Unduh PDF',
        'cta_url'         => $ticketUrl,
        'secondary_label' => 'Unduh Langsung Dokumen PDF E-Ticket',
        'secondary_url'   => $pdfUrl,
        'footer'          => 'Simpan email ini sebagai bukti pembayaran resmi Anda. JiwaSapa adalah platform konseling non-fasyankes.',
    ]);
    $bodyPsikolog = buildJiwaMailLayout([
        'kicker'     => 'Pesanan Jadwal Baru Terkonfirmasi',
        'title'      => "JiwaSapa · {$b['kode_booking']}",
        'badge_text' => 'LUNAS · ' . strtoupper($metode),
        'badge_tone' => 'teal',
        'greeting'   => "Halo, {$b['psikolog_nama']}!",
        'intro'      => "Pasien {$b['pasien_nama']} telah melunasi sesi konseling baru pada jadwal praktik Anda.",
        'rows'       => $rowsInvoice,
        'cta_label'  => 'Lihat Detail Sesi & Agenda',
        'cta_url'    => $ticketUrl,
    ]);

    sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "E-Ticket & Invoice JiwaSapa {$b['kode_booking']}", $bodyPasien);
    sendJiwaMail($b['psikolog_email'], $b['psikolog_nama'], "Jadwal Baru JiwaSapa {$b['kode_booking']}", $bodyPsikolog);
    return ['ok' => true, 'booking' => $b];
}