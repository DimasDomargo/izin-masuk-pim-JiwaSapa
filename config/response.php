<?php
declare(strict_types=1);

require_once __DIR__ . '/timezone.php';
require_once __DIR__ . '/security.php';

function jsonResponse(bool $success, string $message, array $data = [], int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function destroyInactiveSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Memastikan sesi login valid sekaligus masih berstatus aktif di tabel users
 * (di-cache per request agar kueri cek status akun hanya jalan maksimal 1 kali).
 */
function requireAuth(): array
{
    if (empty($_SESSION['user']['id'])) {
        jsonResponse(false, 'Silakan masuk terlebih dahulu.', [], 401);
    }

    static $verifiedUser = null;
    if (is_array($verifiedUser)) {
        return $verifiedUser;
    }

    if (function_exists('getDB')) {
        try {
            $stmt = getDB()->prepare('SELECT id, nama, email, role, is_active FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([(int) $_SESSION['user']['id']]);
            $fresh = $stmt->fetch();
            if (!$fresh || (int) $fresh['is_active'] !== 1) {
                destroyInactiveSession();
                jsonResponse(false, 'Sesi berakhir karena akun tidak aktif atau telah dianonimkan.', [], 401);
            }
            $verifiedUser = [
                'id'    => (int) $fresh['id'],
                'nama'  => (string) $fresh['nama'],
                'email' => strtolower((string) $fresh['email']),
                'role'  => (string) $fresh['role'],
            ];
            $_SESSION['user_id'] = $verifiedUser['id'];
            $_SESSION['role']    = $verifiedUser['role'];
            $_SESSION['user']    = $verifiedUser;
            return $verifiedUser;
        } catch (Throwable $e) {
            logBackendError('requireAuth', $e);
        }
    }

    return $_SESSION['user'];
}

function requireRole(string|array $roles): array
{
    $user = requireAuth();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'] ?? '', $allowed, true)) {
        jsonResponse(false, 'Anda tidak memiliki hak akses ke sumber daya ini.', [], 403);
    }
    return $user;
}

/**
 * Menyamarkan kunci rahasia sebelum dikirim ke browser: hanya hingga 4 karakter terakhir yang terlihat.
 */
function maskSecret(?string $value): ?string
{
    $plain = function_exists('decryptAppSecret') ? decryptAppSecret($value) : $value;
    $v = trim((string) $plain);
    if ($v === '') {
        return null;
    }
    if (strlen($v) <= 6) {
        return str_repeat('•', 8);
    }
    return str_repeat('•', 8) . substr($v, -4);
}

/**
 * Validasi CSRF untuk semua metode selain GET/HEAD/OPTIONS.
 * Dijalankan otomatis saat file ini dimuat oleh setiap endpoint api/.
 */
function enforceCsrf(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $expected = csrfToken();
    $sent     = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($expected === '' || $sent === '' || !hash_equals($expected, $sent)) {
        jsonResponse(false, 'Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.', [], 403);
    }
}

enforceCsrf();
