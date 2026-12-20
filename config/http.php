<?php
declare(strict_types=1);

/**
 * Permintaan HTTP keluar (Google OAuth, Midtrans).
 * Memakai cURL bila extension-nya aktif; jika tidak, jatuh ke stream PHP (allow_url_fopen + openssl).
 * Selalu mengembalikan ['status' => int, 'body' => string, 'error' => ?string]; tidak melempar exception.
 */
function httpRequest(string $method, string $url, ?string $body = null, array $headers = [], int $timeout = 10): array
{
    $method = strtoupper($method);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw   = curl_exec($ch);
        $error = curl_error($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [
            'status' => $code,
            'body'   => $raw === false ? '' : (string) $raw,
            'error'  => $raw === false ? ($error !== '' ? $error : 'Permintaan HTTP gagal.') : null,
        ];
    }

    if (!ini_get('allow_url_fopen')) {
        return ['status' => 0, 'body' => '', 'error' => 'cURL dan allow_url_fopen sama-sama tidak aktif di PHP.'];
    }

    $httpOpts = [
        'method'        => $method,
        'header'        => implode("\r\n", $headers),
        'timeout'       => $timeout,
        'ignore_errors' => true, // agar badan respons error (4xx/5xx) tetap terbaca
    ];
    if ($body !== null) {
        $httpOpts['content'] = $body;
    }
    $raw = @file_get_contents($url, false, stream_context_create(['http' => $httpOpts]));

    $code = 0;
    foreach ($http_response_header ?? [] as $line) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
            $code = (int) $m[1];
        }
    }
    return [
        'status' => $code,
        'body'   => $raw === false ? '' : (string) $raw,
        'error'  => $raw === false ? 'Tidak dapat terhubung ke ' . parse_url($url, PHP_URL_HOST) : null,
    ];
}
