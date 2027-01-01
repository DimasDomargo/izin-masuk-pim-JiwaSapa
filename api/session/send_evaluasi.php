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

if ($bookingId <= 0 || $ringkasan === '' || mb_strlen($ringkasan) > 8000) {
    jsonResponse(false, 'Isi catatan evaluasi wajib diisi (maks. 8.000 karakter).', [], 400);
}

enforceRateLimit('session_evaluasi', 'u_' . $psi['id'], 10, 900, true, 'Terlalu banyak pengiriman email evaluasi dalam waktu singkat.');

try {
    $pdo = getDB();
    syncAgendaAndReminders($pdo);

    $stmt = $pdo->prepare("
        SELECT b.id, b.kode_booking, b.status, b.evaluasi_terkirim, b.pasien_id,
               up.nama AS pasien_nama, up.email AS pasien_email
        FROM booking b
        JOIN users up ON up.id = b.pasien_id
        WHERE b.id = ? AND b.psikolog_id = ? LIMIT 1
    ");
    $stmt->execute([$bookingId, (int) $psi['id']]);
    $b = $stmt->fetch();

    if (!$b || $b['status'] !== 'completed') {
        jsonResponse(false, 'Evaluasi hanya dapat dikirim setelah waktu sesi selesai.', [], 400);
    }
    if ((int) ($b['evaluasi_terkirim'] ?? 0) === 1) {
        jsonResponse(false, 'Evaluasi untuk sesi ini sudah pernah dikirim ke Gmail pasien.', [], 409);
    }

    // Non-fasyankes: Teks evaluasi TIDAK disimpan ke database, langsung dikirim ke Gmail pasien dengan Reply-To psikolog
    $appBase = rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/');
    $html = buildJiwaMailLayout([
        'kicker'     => 'Refleksi & Evaluasi Pasca-Sesi',
        'title'      => 'JiwaSapa · ' . (string) $b['kode_booking'],
        'badge_text' => 'RAHASIA & TIDAK DISIMPAN DI SERVER',
        'badge_tone' => 'warm',
        'greeting'   => 'Halo, ' . (string) $b['pasien_nama'] . '!',
        'intro'      => 'Berikut ringkasan refleksi dan saran langkah lanjutan pasca-sesi dari ' . (string) $psi['nama'] . ':',
        'callout'    => $ringkasan,
        'cta_label'  => 'Buka Jurnal & Jadwal Saya',
        'cta_url'    => $appBase . '/public/jadwal.php',
        'footer'     => 'Demi privasi non-fasyankes, isi catatan evaluasi ini hanya dikirim ke Gmail Anda dan tidak disimpan di database JiwaSapa. Anda dapat membalas email ini langsung ke psikolog Anda.',
    ]);
    $mailRes = sendJiwaMail((string) $b['pasien_email'], (string) $b['pasien_nama'], "Evaluasi Sesi JiwaSapa {$b['kode_booking']}", $html, (string) $psi['email'], (string) $psi['nama']);

    if (!$mailRes['sent']) {
        jsonResponse(false, 'Email evaluasi gagal terkirim. Salin catatan Anda lalu coba lagi.', [], 503);
    }
    $pdo->prepare('UPDATE booking SET evaluasi_terkirim = 1 WHERE id = ?')->execute([$bookingId]);
    pushNotif($pdo, (int) $b['pasien_id'], 'Evaluasi Pasca-Sesi Dikirim', "Psikolog {$psi['nama']} telah mengirimkan ringkasan evaluasi sesi {$b['kode_booking']} ke alamat Gmail Anda.", 'public/jadwal.php');

    jsonResponse(true, 'Evaluasi berhasil dikirim ke Gmail pasien (tanpa disimpan ke database).');
} catch (Throwable $e) {
    logBackendError('session/send_evaluasi', $e);
    jsonResponse(false, 'Gagal memproses pengiriman evaluasi.', [], 500);
}
