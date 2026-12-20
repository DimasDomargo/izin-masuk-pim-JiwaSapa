<?php
declare(strict_types=1);

/**
 * Login / daftar dengan Google (OAuth 2.0 authorization code).
 *   GET api/auth/google.php          -> redirect ke halaman persetujuan Google
 *   GET api/auth/google.php?code=... -> callback dari Google, lalu masuk ke sesi JiwaSapa
 * Endpoint ini menghasilkan redirect, bukan JSON. Semua kegagalan kembali ke beranda dengan ?auth_error=...
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/bootstrap.php';

function googleBackWithError(string $code): never
{
    header('Location: ' . env('APP_URL', 'http://localhost/jiwasapa') . '/public/index.php?auth_error=' . urlencode($code));
    exit;
}

function googleRedirectUri(): string
{
    $configured = trim(env('GOOGLE_REDIRECT_URI'));
    return $configured !== '' ? $configured : rtrim(env('APP_URL', 'http://localhost/jiwasapa'), '/') . '/api/auth/google.php';
}

/** HTTP JSON sederhana untuk berbicara dengan endpoint Google. */
function googleHttp(string $method, string $url, array $fields = [], ?string $bearer = null): array
{
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($bearer !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => $headers,
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = http_build_query($fields);
    }
    curl_setopt_array($ch, $opts);
    $raw  = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = json_decode((string) $raw, true);
    return ['status' => $code, 'data' => is_array($data) ? $data : []];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    googleBackWithError('metode_tidak_valid');
}

$clientId     = trim(env('GOOGLE_CLIENT_ID'));
$clientSecret = trim(env('GOOGLE_CLIENT_SECRET'));
if ($clientId === '' || $clientSecret === '') {
    googleBackWithError('google_belum_dikonfigurasi');
}

// ---- Langkah 1: kirim pengguna ke Google ----
if (!isset($_GET['code']) && !isset($_GET['error'])) {
    $state = bin2hex(random_bytes(16));
    $_SESSION['google_oauth_state'] = $state;
    $query = http_build_query([
        'client_id'     => $clientId,
        'redirect_uri'  => googleRedirectUri(),
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'state'         => $state,
        'prompt'        => 'select_account',
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    exit;
}

// ---- Langkah 2: callback dari Google ----
if (isset($_GET['error'])) {
    googleBackWithError('google_dibatalkan');
}

$expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
unset($_SESSION['google_oauth_state']);
$receivedState = (string) ($_GET['state'] ?? '');
if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState)) {
    googleBackWithError('google_state_tidak_valid');
}

$token = googleHttp('POST', 'https://oauth2.googleapis.com/token', [
    'code'          => (string) $_GET['code'],
    'client_id'     => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri'  => googleRedirectUri(),
    'grant_type'    => 'authorization_code',
]);
$accessToken = (string) ($token['data']['access_token'] ?? '');
if ($token['status'] !== 200 || $accessToken === '') {
    googleBackWithError('google_gagal_token');
}

$profile = googleHttp('GET', 'https://openidconnect.googleapis.com/v1/userinfo', [], $accessToken);
$email   = strtolower(trim((string) ($profile['data']['email'] ?? '')));
$verified = ($profile['data']['email_verified'] ?? false) === true || ($profile['data']['email_verified'] ?? '') === 'true';
if ($profile['status'] !== 200 || $email === '' || !$verified) {
    googleBackWithError('google_email_belum_terverifikasi');
}
$nama = trim((string) ($profile['data']['name'] ?? ''));

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT id, nama, email, password_hash, role, is_active FROM users WHERE LOWER(email) = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    if ((int) $user['is_active'] !== 1) {
        googleBackWithError('akun_nonaktif');
    }
} else {
    // Akun baru hanya untuk Gmail, sesuai kebijakan pendaftaran pasien
    if (!str_ends_with($email, '@gmail.com')) {
        googleBackWithError('google_gmail_saja');
    }
    $namaBaru = $nama !== '' ? $nama : explode('@', $email)[0];
    // Kata sandi acak: akun Google tidak memakai sandi, pengguna bisa memakai "Lupa password" bila perlu
    $hash = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT);
    $pdo->prepare("INSERT INTO users (nama, email, password_hash, role, is_active) VALUES (?, ?, ?, 'pasien', 1)")
        ->execute([$namaBaru, $email, $hash]);
    $stmt->execute([$email]);
    $user = $stmt->fetch();
}

session_regenerate_id(true);
$sessionUser = setAuthSession($user);

$tujuan = match ($sessionUser['role']) {
    'admin'    => 'public/admin.php',
    'psikolog' => 'public/jadwal.php',
    default    => 'public/index.php',
};
header('Location: ' . rtrim(env('APP_URL', 'http://localhost/jiwasapa'), '/') . '/' . $tujuan);
exit;
