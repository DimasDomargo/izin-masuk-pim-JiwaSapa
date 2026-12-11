<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/response.php';
require_once __DIR__ . '/../../config/mailer.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$psi       = requireRole('psikolog');
$input     = getJsonInput();
$bookingId = (int) ($input['booking_id'] ?? 0);
$ringkasan = trim((string) ($input['ringkasan'] ?? ''));

if ($bookingId <= 0 || $ringkasan === '') {
    jsonResponse(false, 'Isi catatan evaluasi wajib diisi.', [], 400);
}

$pdo  = getDB();
$stmt = $pdo->prepare("
    SELECT b.id, b.kode_booking, b.status, b.pasien_id, up.nama AS pasien_nama, up.email AS pasien_email
    FROM booking b
    JOIN users up ON up.id = b.pasien_id
    WHERE b.id = ? AND b.psikolog_id = ? LIMIT 1
");
$stmt->execute([$bookingId, (int) $psi['id']]);
$b = $stmt->fetch();

if (!$b || !in_array($b['status'], ['paid', 'completed'], true)) {
    jsonResponse(false, 'Sesi tidak valid untuk pengiriman evaluasi.', [], 400);
}

// Non-fasyankes: Teks evaluasi TIDAK disimpan ke database, langsung dikirim ke Gmail pasien dengan Reply-To psikolog
$html = "<h3>Evaluasi Pasca-Sesi {$b['kode_booking']}</h3><p>Halo {$b['pasien_nama']}, berikut refleksi dan saran tindak lanjut dari {$psi['nama']}:</p><blockquote>" . nl2br(htmlspecialchars($ringkasan, ENT_QUOTES, 'UTF-8')) . "</blockquote><p><small>Email ini bersifat rahasia dan tidak disimpan di server JiwaSapa.</small></p>";
$mailRes = sendJiwaMail($b['pasien_email'], $b['pasien_nama'], "Evaluasi Sesi JiwaSapa {$b['kode_booking']}", $html, $psi['email'], $psi['nama']);

if (!$mailRes['sent']) {
    jsonResponse(false, 'Email evaluasi gagal terkirim. Salin catatan Anda lalu coba lagi.', [], 503);
}
$pdo->prepare('UPDATE booking SET evaluasi_terkirim = 1 WHERE id = ?')->execute([$bookingId]);
pushNotif($pdo, (int) $b['pasien_id'], 'Evaluasi Pasca-Sesi Dikirim', "Psikolog {$psi['nama']} telah mengirimkan ringkasan evaluasi sesi {$b['kode_booking']} ke alamat Gmail Anda.", 'public/jadwal.php');

$msg = $mailRes['sent']
    ? 'Evaluasi berhasil dikirim ke Gmail pasien (tanpa disimpan ke database).'
    : 'Status evaluasi ditandai terkirim (SMTP mode offline: ' . $mailRes['error'] . ').';
jsonResponse(true, $msg);