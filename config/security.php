<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

/**
 * Mengambil IP klien dari REMOTE_ADDR (sudah dinormalisasi oleh mod_remoteip Apache
 * bila melewati container Cloudflare Tunnel internal).
 */
function clientIp(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
    return $ip !== '' ? $ip : '0.0.0.0';
}

/**
 * Mencatat galat backend ke log server tanpa membocorkan detail internal ke klien HTTP.
 */
function logBackendError(string $context, Throwable $e): void
{
    error_log(sprintf(
        '[JiwaSapa ERROR] [%s] %s: %s in %s:%d',
        $context,
        get_class($e),
        $e->getMessage(),
        basename($e->getFile()),
        $e->getLine()
    ));
}

/**
 * Mencatat jejak audit tindakan sensitif Admin ke log server.
 */
function logAdminAudit(string $action, int $adminId, array $meta = []): void
{
    $jsonMeta = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    error_log(sprintf(
        '[JiwaSapa AUDIT] action=%s admin_id=%d ip=%s meta=%s',
        $action,
        $adminId,
        clientIp(),
        $jsonMeta !== false ? $jsonMeta : '{}'
    ));
}

function rateLimitFilePath(string $scope, string $identifier): string
{
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'jiwasapa_ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $hash = hash('sha256', $scope . '|' . strtolower(trim($identifier)));
    return $dir . DIRECTORY_SEPARATOR . $hash . '.json';
}

/**
 * Memeriksa apakah kuota percobaan dalam jendela waktu ($windowSec) sudah habis.
 * Jika $recordHit = true, percobaan saat ini langsung dicatat.
 * Mengembalikan sisa waktu tunggu (detik) bila terblokir, atau 0 bila diizinkan.
 */
function checkRateLimitWindow(string $scope, string $identifier, int $maxAttempts, int $windowSec, bool $recordHit = true): int
{
    $path = rateLimitFilePath($scope, $identifier);
    $fp   = @fopen($path, 'c+');
    if ($fp === false) {
        return 0;
    }

    $retryAfter = 0;
    try {
        if (!flock($fp, LOCK_EX)) {
            return 0;
        }
        $now = time();
        $raw = stream_get_contents($fp);
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        $hits = is_array($decoded) ? array_values(array_filter(
            $decoded,
            static fn($ts): bool => is_int($ts) && ($now - $ts) < $windowSec
        )) : [];

        if (count($hits) >= $maxAttempts) {
            $oldest = (int) min($hits);
            $retryAfter = max(1, $windowSec - ($now - $oldest));
        } elseif ($recordHit) {
            $hits[] = $now;
        }

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, (string) json_encode($hits));
        fflush($fp);
        flock($fp, LOCK_UN);
    } finally {
        fclose($fp);
    }

    return $retryAfter;
}

function recordRateLimitHit(string $scope, string $identifier, int $windowSec): void
{
    checkRateLimitWindow($scope, $identifier, PHP_INT_MAX, $windowSec, true);
}

function clearRateLimit(string $scope, string $identifier): void
{
    $path = rateLimitFilePath($scope, $identifier);
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Menghentikan request dengan HTTP 429 bila batas percobaan terlampaui.
 */
function enforceRateLimit(string $scope, string $identifier, int $maxAttempts, int $windowSec, bool $recordHit = true, string $customMessage = ''): void
{
    $retryAfter = checkRateLimitWindow($scope, $identifier, $maxAttempts, $windowSec, $recordHit);
    if ($retryAfter <= 0) {
        return;
    }
    header('Retry-After: ' . $retryAfter);
    $msg = $customMessage !== ''
        ? $customMessage
        : "Terlalu banyak percobaan. Silakan tunggu {$retryAfter} detik lalu coba kembali.";
    if (function_exists('jsonResponse')) {
        jsonResponse(false, $msg, ['retry_after' => $retryAfter], 429);
    }
    http_response_code(429);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $msg, 'data' => ['retry_after' => $retryAfter]], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Helper parameter paginasi opsional (?limit=...&offset=... atau ?page=...).
 * @return array{limit:int, offset:int, page:int}
 */
function getPaginationParams(int $defaultLimit = 50, int $maxLimit = 200): array
{
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : $defaultLimit;
    $limit = max(1, min($maxLimit, $limit));

    if (isset($_GET['offset'])) {
        $offset = max(0, (int) $_GET['offset']);
        $page   = (int) floor($offset / $limit) + 1;
    } else {
        $page   = max(1, (int) ($_GET['page'] ?? 1));
        $offset = ($page - 1) * $limit;
    }

    return [
        'limit'  => $limit,
        'offset' => $offset,
        'page'   => $page,
    ];
}
