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