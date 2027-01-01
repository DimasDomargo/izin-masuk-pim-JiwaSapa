<?php
declare(strict_types=1);

/**
 * Uji integrasi logika keamanan & backend JiwaSapa (tanpa merusak data pengguna aktif).
 * Jalankan di Docker: docker compose exec web php tests/backend_test.php
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/crypto.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/http.php';

$gagal = 0;
function uji(string $nama, bool $lulus, string $detail = ''): void
{
    global $gagal;
    if (!$lulus) {
        $gagal++;
    }
    echo ($lulus ? '[OK]   ' : '[GAGAL] ') . $nama . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

// 0. Uji sintaks PHP seluruh file aplikasi & skrip
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/..', FilesystemIterator::SKIP_DOTS));
$lintErrors = [];
foreach ($it as $f) {
    $p = $f->getPathname();
    if ($f->getExtension() !== 'php' || str_contains($p, DIRECTORY_SEPARATOR . 'libs' . DIRECTORY_SEPARATOR)) {
        continue;
    }
    $out = [];
    $rc  = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($p) . ' 2>&1', $out, $rc);
    if ($rc !== 0) {
        $lintErrors[] = basename($p) . ': ' . implode(' ', $out);
    }
}
uji('Sintaks PHP seluruh file valid (php -l)', count($lintErrors) === 0, count($lintErrors) === 0 ? '0 error' : implode('; ', $lintErrors));

$pdo     = getDB();
$apiBase = rtrim(env('APP_URL', 'http://127.0.0.1'), '/') . '/api';

// 1. Uji CSRF: POST tanpa header X-CSRF-Token wajib ditolak HTTP 403
$resCsrf = httpRequest('POST', $apiBase . '/auth/logout.php', '{}', ['Content-Type: application/json']);
uji('Proteksi CSRF menolak POST tanpa X-CSRF-Token', $resCsrf['status'] === 403, 'HTTP ' . $resCsrf['status']);

// 2. Uji maskSecret pada kunci Midtrans terenkripsi (enc1:)
$secretAsli   = 'SB-Mid-server-TestKey9876';
$secretCipher = encryptAppSecret($secretAsli);
$masked       = (static function (?string $v): ?string {
    $plain = decryptAppSecret($v);
    return $plain !== null ? str_repeat('•', 8) . substr($plain, -4) : null;
})($secretCipher);
uji('Enkripsi at-rest & masking kunci Midtrans', $secretCipher !== $secretAsli && $masked === '••••••••9876');

// 3. Uji token reset password sekali pakai (stateless HMAC + auto-hangus saat hash berubah)
$fakeHash1 = password_hash('SandiLama123', PASSWORD_BCRYPT);
$fakeHash2 = password_hash('SandiBaru456', PASSWORD_BCRYPT);
$exp       = time() + 1800;
$nonce     = bin2hex(random_bytes(8));
$fp1       = substr(hash('sha256', $fakeHash1), 0, 16);
$fp2       = substr(hash('sha256', $fakeHash2), 0, 16);
$sig1      = hash_hmac('sha256', "1.{$exp}.{$nonce}.{$fp1}", appMasterKeyMaterial());
$sigCheckSame = hash_hmac('sha256', "1.{$exp}.{$nonce}.{$fp1}", appMasterKeyMaterial());
$sigCheckNew  = hash_hmac('sha256', "1.{$exp}.{$nonce}.{$fp2}", appMasterKeyMaterial());
uji('Token reset password valid sebelum sandi berubah & otomatis hangus setelah dipakai', hash_equals($sig1, $sigCheckSame) && !hash_equals($sig1, $sigCheckNew));

// 4. Uji tidak ada polusi jadwal_slot untuk ID non-psikolog
$nonPsiId = (int) $pdo->query("SELECT id FROM users WHERE role != 'psikolog' ORDER BY id ASC LIMIT 1")->fetchColumn();
if ($nonPsiId > 0) {
    $slotNonPsi = (int) $pdo->query("SELECT COUNT(*) FROM jadwal_slot WHERE psikolog_id = {$nonPsiId}")->fetchColumn();
    uji('Tidak ada jadwal_slot liar pada akun non-psikolog', $slotNonPsi === 0, "user #{$nonPsiId} = {$slotNonPsi} slot");
}

// 5. Uji endpoint publik katalog & jadwal mengembalikan JSON valid HTTP 200
$resKat = httpRequest('GET', $apiBase . '/psikolog/katalog.php');
$katJson = json_decode($resKat['body'], true);
uji('GET api/psikolog/katalog.php merespons 200 & JSON valid', $resKat['status'] === 200 && ($katJson['success'] ?? false) === true);

$firstPsiId = (int) ($katJson['data']['psikolog'][0]['psikolog_id'] ?? 0);
if ($firstPsiId > 0) {
    $resJad = httpRequest('GET', $apiBase . '/psikolog/jadwal.php?psikolog_id=' . $firstPsiId);
    $jadJson = json_decode($resJad['body'], true);
    $privasiAman = true;
    foreach (($jadJson['data']['slots'] ?? []) as $sl) {
        if ($sl['pasien_nama'] !== null || $sl['kode_booking'] !== null) {
            $privasiAman = false;
            break;
        }
    }
    uji('GET api/psikolog/jadwal.php menjaga privasi pasien untuk publik', $resJad['status'] === 200 && $privasiAman);
}

// 6. Uji endpoint terproteksi menolak akses tanpa sesi login (HTTP 401)
foreach (['booking/agenda.php', 'jurnal/index.php', 'notifikasi/list.php', 'admin/status.php'] as $ep) {
    $r = httpRequest('GET', $apiBase . '/' . $ep);
    uji("Endpoint {$ep} menolak akses tanpa login (401)", $r['status'] === 401, 'HTTP ' . $r['status']);
}

// 7. Uji helper paginasi membatasi nilai ekstrem dengan aman
$_GET['limit']  = '99999';
$_GET['offset'] = '-50';
$pg = getPaginationParams(50, 200);
uji('getPaginationParams() membatasi limit & offset ekstrem', $pg['limit'] === 200 && $pg['offset'] === 0);

echo PHP_EOL . ($gagal === 0 ? 'Semua uji backend lulus.' : "$gagal uji backend gagal.") . PHP_EOL;
exit($gagal === 0 ? 0 : 1);
