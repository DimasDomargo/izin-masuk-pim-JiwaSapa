<?php
declare(strict_types=1);

require_once __DIR__ . '/env.php';

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Jakarta'));

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start([
        'cookie_path'     => '/',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/**
 * Token CSRF per sesi. Dikirim ke klien lewat JIWASAPA_CONFIG dan wajib
 * dikembalikan di header X-CSRF-Token pada setiap permintaan tulis ke api/.
 */
function csrfToken(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}