<?php
declare(strict_types=1);

require_once __DIR__ . '/timezone.php';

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

function requireAuth(): array
{
    if (empty($_SESSION['user']['id'])) {
        jsonResponse(false, 'Silakan masuk terlebih dahulu.', [], 401);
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
 * Menyamarkan kunci rahasia sebelum dikirim ke browser: hanya 4 karakter terakhir yang terlihat.
 */
function maskSecret(?string $value): ?string
{
    $v = trim((string) $value);
    if ($v === '') {
        return null;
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