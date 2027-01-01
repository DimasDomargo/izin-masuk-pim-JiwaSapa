<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/crypto.php';
require_once __DIR__ . '/../../config/mailer.php';
require_once __DIR__ . '/../../config/helpers.php';

/**
 * Membuat token reset password sekali-pakai tanpa tabel tambahan (stateless HMAC-SHA256).
 * Tanda tangan mengikat (user_id, expires_at, nonce, fingerprint password_hash saat ini),
 * sehingga begitu password berubah satu kali saja, token otomatis hangus.
 */
function buildPasswordResetToken(int $userId, string $currentHash, int $ttlSec = 1800): string
{
    $exp   = time() + $ttlSec;
    $nonce = bin2hex(random_bytes(8));
    $fp    = substr(hash('sha256', $currentHash), 0, 16);
    $data  = "{$userId}.{$exp}.{$nonce}";
    $sig   = hash_hmac('sha256', "{$data}.{$fp}", appMasterKeyMaterial());
    return base64_encode("{$data}.{$sig}");
}

/**
 * Memverifikasi token reset password terhadap fingerprint password_hash terkini di database.
 * @return array{id:int,nama:string,email:string}|null
 */
function verifyPasswordResetToken(PDO $pdo, string $rawToken): ?array
{
    $decoded = base64_decode($rawToken, true);
    if ($decoded === false) {
        return null;
    }
    $parts = explode('.', $decoded);
    if (count($parts) !== 4) {
        return null;
    }
    [$uidStr, $expStr, $nonce, $sig] = $parts;
    if (!ctype_digit($uidStr) || !ctype_digit($expStr) || !preg_match('/^[a-f0-9]{16}$/', $nonce)) {
        return null;
    }

    $uid = (int) $uidStr;
    $exp = (int) $expStr;
    if ($uid <= 0 || $exp < time()) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $u = $stmt->fetch();
    if (!$u || (int) $u['is_active'] !== 1) {
        return null;
    }

    $fp       = substr(hash('sha256', (string) $u['password_hash']), 0, 16);
    $expected = hash_hmac('sha256', "{$uid}.{$exp}.{$nonce}.{$fp}", appMasterKeyMaterial());
    if (!hash_equals($expected, $sig)) {
        return null;
    }

    return [
        'id'    => (int) $u['id'],
        'nama'  => (string) $u['nama'],
        'email' => (string) $u['email'],
    ];
}

function renderResetHtmlPage(string $title, string $bodyHtml, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $appHome = htmlspecialchars(rtrim(env('APP_URL', 'http://localhost/jiwasapa'), '/') . '/public/index.php', ENT_QUOTES, 'UTF-8');
    $tSafe   = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>{$tSafe} — JiwaSapa</title>"
        . "<style>body{font-family:system-ui,-apple-system,sans-serif;background:#f5f7f6;color:#182224;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:1rem}"
        . ".box{background:#fff;border:1px solid #dce5e5;border-radius:14px;max-width:440px;width:100%;padding:1.6rem 1.7rem;box-shadow:0 8px 24px rgba(15,40,45,.06)}"
        . "h1{font-size:1.2rem;margin:0 0 .6rem;color:#124e54}p{font-size:.93rem;line-height:1.55;color:#394a4d;margin:.5rem 0}"
        . "code{display:block;font-size:1.15rem;font-weight:700;letter-spacing:.05em;background:#eef7f7;color:#0f585f;padding:.7rem .9rem;border-radius:8px;text-align:center;margin:.9rem 0;border:1px solid #cde4e5}"
        . "a.btn{display:inline-block;margin-top:.8rem;background:#1f7a83;color:#fff;text-decoration:none;padding:.6rem 1.1rem;border-radius:8px;font-weight:600;font-size:.9rem}</style></head>"
        . "<body><div class='box'><h1>{$tSafe}</h1>{$bodyHtml}<a class='btn' href='{$appHome}'>Kembali ke Beranda JiwaSapa</a></div></body></html>";
    exit;
}

// ---- Langkah 2 (GET ?token=...): pemilik inbox mengklik tautan konfirmasi ----
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['token'])) {
    require_once __DIR__ . '/../../config/security.php';
    enforceRateLimit('auth_reset_confirm_ip', clientIp(), 10, 900);
    try {
        $pdo  = getDB();
        $user = verifyPasswordResetToken($pdo, trim((string) $_GET['token']));
        if (!$user) {
            renderResetHtmlPage(
                'Tautan Tidak Berlaku',
                '<p>Tautan pemulihan kata sandi ini sudah pernah digunakan, tidak valid, atau telah melewati batas waktu 30 menit.</p><p>Silakan ajukan permintaan lupa password baru dari halaman masuk.</p>',
                400
            );
        }

        $tempPass = 'JS-' . strtoupper(bin2hex(random_bytes(4)));
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($tempPass, PASSWORD_BCRYPT), $user['id']]);

        $namaSafe = htmlspecialchars($user['nama'], ENT_QUOTES, 'UTF-8');
        $passSafe = htmlspecialchars($tempPass, ENT_QUOTES, 'UTF-8');
        renderResetHtmlPage(
            'Kata Sandi Sementara Aktif',
            "<p>Halo <strong>{$namaSafe}</strong>, permintaan reset Anda telah dikonfirmasi. Gunakan kata sandi sementara berikut untuk masuk:</p>"
            . "<code>{$passSafe}</code>"
            . "<p>Demi keamanan, segera ubah kata sandi ini melalui menu <strong>Profil</strong> setelah masuk. Tautan ini otomatis hangus dan tidak dapat dipakai ulang.</p>"
        );
    } catch (Throwable $e) {
        logBackendError('auth/lupa_password_get', $e);
        renderResetHtmlPage('Terjadi Kesalahan', '<p>Gagal memproses konfirmasi pemulihan kata sandi. Silakan coba kembali.</p>', 500);
    }
}

// ---- Langkah 1 (POST dari modal_auth.php): kirim tautan konfirmasi tanpa langsung menimpa password ----
require_once __DIR__ . '/../../config/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode tidak diizinkan.', [], 405);
}

$input = getJsonInput();
$email = strtolower(trim((string) ($input['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Masukkan alamat email yang valid.', [], 400);
}

enforceRateLimit('auth_forgot_ip', clientIp(), 5, 900, true, 'Terlalu banyak permintaan reset kata sandi. Tunggu 15 menit lalu coba lagi.');
enforceRateLimit('auth_forgot_email', $email, 2, 300, true, 'Permintaan pemulihan untuk email ini baru saja dikirim. Periksa inbox/spam atau tunggu 5 menit.');

$smtpUser = trim(env('SMTP_USERNAME'));
$smtpPass = trim(env('SMTP_PASSWORD'));
if ($smtpUser === '' || $smtpPass === '' || str_contains($smtpUser, 'email_sistem@') || str_contains($smtpPass, 'app_password')) {
    jsonResponse(false, 'Pengiriman email gagal (mode offline/SMTP belum aktif). Silakan hubungi Admin untuk Reset Password Manual.', [], 503);
}

$pesanSeragam = 'Jika alamat Gmail tersebut terdaftar dan aktif, tautan konfirmasi pemulihan kata sandi (berlaku 30 menit) telah dikirim.';

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare('SELECT id, nama, email, password_hash, is_active FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();

    if (!$u || (int) $u['is_active'] !== 1) {
        // Respons tetap 200 seragam agar pihak luar tidak dapat menebak daftar email terdaftar
        jsonResponse(true, $pesanSeragam);
    }

    $token    = buildPasswordResetToken((int) $u['id'], (string) $u['password_hash'], 1800);
    $resetUrl = rtrim(env('APP_URL', 'https://jiwasapa.my.id'), '/') . '/api/auth/lupa_password.php?token=' . urlencode($token);

    $mailHtml = buildJiwaMailLayout([
        'kicker'     => 'Keamanan Akun JiwaSapa',
        'title'      => 'Konfirmasi Pemulihan Kata Sandi',
        'badge_text' => 'TAUTAN SEKALI PAKAI · 30 MENIT',
        'badge_tone' => 'amber',
        'greeting'   => 'Halo, ' . (string) $u['nama'] . '!',
        'intro'      => 'Kami menerima permintaan pemulihan kata sandi untuk akun JiwaSapa Anda. Kata sandi lama Anda belum berubah sampai Anda menekan tombol konfirmasi di bawah ini.',
        'callout'    => 'Tautan ini hanya berlaku selama 30 menit dan otomatis hangus setelah digunakan satu kali. Jika Anda tidak merasa meminta reset kata sandi, abaikan email ini.',
        'cta_label'  => 'Konfirmasi & Terbitkan Sandi Baru',
        'cta_url'    => $resetUrl,
    ]);

    $mailRes = sendJiwaMail(
        (string) $u['email'],
        (string) $u['nama'],
        'Konfirmasi Pemulihan Kata Sandi JiwaSapa',
        $mailHtml
    );

    if (!$mailRes['sent']) {
        jsonResponse(false, 'Pengiriman email gagal (mode offline/SMTP belum aktif). Silakan hubungi Admin untuk Reset Password Manual.', [], 503);
    }

    jsonResponse(true, $pesanSeragam);
} catch (Throwable $e) {
    logBackendError('auth/lupa_password_post', $e);
    jsonResponse(false, 'Terjadi kesalahan saat memproses permintaan pemulihan kata sandi.', [], 500);
}
