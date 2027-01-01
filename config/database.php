<?php
declare(strict_types=1);

require_once __DIR__ . '/timezone.php';

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '3306');
    $name = env('DB_NAME', 'jiwasapa');
    $user = env('DB_USER', 'root');
    $pass = env('DB_PASS', '');

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        try {
            $pdo = new PDO($dsn, $user, $pass, $opts);
        } catch (PDOException $firstErr) {
            // Kompatibilitas dual-mode lokal (Docker + XAMPP): bila .env menyimpan DB_PASS untuk Docker
            // sementara MySQL XAMPP lokal (root@127.0.0.1) memakai sandi kosong/XAMPP_DB_PASS.
            $isLocalRoot = in_array($host, ['127.0.0.1', 'localhost'], true) && $user === 'root' && $pass !== '';
            if ($isLocalRoot && (int) ($firstErr->errorInfo[1] ?? 0) === 1045) {
                $pdo = new PDO($dsn, $user, env('XAMPP_DB_PASS', ''), $opts);
            } else {
                throw $firstErr;
            }
        }
        $pdo->exec("SET time_zone = '+07:00'");
        return $pdo;
    } catch (PDOException $e) {
        error_log('[JiwaSapa DB] Koneksi gagal: ' . $e->getMessage());
        if (str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/')) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Koneksi database gagal. Periksa konfigurasi .env dan pastikan layanan MySQL aktif.',
                'data'    => [],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        throw $e;
    }
}
